<?php

namespace App\Http\Controllers\Gym;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Gym\SaveClientTransformationRequest;
use App\Models\ClientTransformation;
use App\Models\User;
use App\Support\BranchContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ClientTransformationController extends Controller
{
    private const IMAGE_DISK = 'local';

    public function index(Request $request, BranchContext $context): View
    {
        $filters = $request->validate(['trainer' => ['nullable', 'integer'], 'edit' => ['nullable', 'integer']]);
        $trainerId = (int) ($filters['trainer'] ?? 0);
        $editing = ! empty($filters['edit']) ? $this->scoped($context)->findOrFail($filters['edit']) : null;

        return view('gym.transformations.index', [
            'transformations' => $this->scoped($context)->with(['trainer.trainerProfile', 'branch'])
                ->when($trainerId, fn (Builder $query) => $query->where('trainer_id', $trainerId))
                ->latest('id')->paginate(15)->appends($request->only('trainer')),
            'trainers' => User::query()->where('gym_id', $context->gymOrFail()->id)->where('role', UserRole::Trainer)
                ->whereHas('trainerProfile', fn (Builder $query) => $query->whereIn('branch_id', $context->inScope()->pluck('id')))
                ->with('trainerProfile')->orderBy('name')->get(),
            'branches' => $context->inScope(),
            'selectedBranch' => $context->selected(),
            'trainerId' => $trainerId,
            'editing' => $editing,
        ]);
    }

    public function store(SaveClientTransformationRequest $request, BranchContext $context): RedirectResponse
    {
        $transformation = new ClientTransformation;
        $transformation->gym_id = $context->gymOrFail()->id;
        $this->save($request, $transformation);

        return to_route('gym.transformations.index')->with('status', 'Client transformation added.');
    }

    public function update(SaveClientTransformationRequest $request, ClientTransformation $transformation): RedirectResponse
    {
        $this->save($request, $transformation);

        return to_route('gym.transformations.index')->with('status', 'Client transformation updated.');
    }

    public function destroy(Request $request, BranchContext $context): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['required', 'integer', 'distinct', Rule::exists('client_transformations', 'id')
                ->where('gym_id', $context->gymOrFail()->id)->whereIn('branch_id', $context->inScope()->pluck('id')->all())],
        ]);
        $records = $this->scoped($context)->whereIn('id', $data['ids'])->get();

        DB::transaction(fn () => $this->scoped($context)->whereIn('id', $records->modelKeys())->delete());
        Storage::disk(self::IMAGE_DISK)->delete($records->pluck('image_path')->filter()->all());

        return to_route('gym.transformations.index')->with('status', 'Selected transformations deleted.');
    }

    public function image(ClientTransformation $transformation, BranchContext $context): StreamedResponse
    {
        $this->scoped($context)->findOrFail($transformation->id);
        $path = $transformation->image_path;
        abort_unless($path && Storage::disk(self::IMAGE_DISK)->exists($path), 404);

        return Storage::disk(self::IMAGE_DISK)->response($path, headers: ['Cache-Control' => 'private, no-store']);
    }

    private function save(SaveClientTransformationRequest $request, ClientTransformation $transformation): void
    {
        $oldImage = $transformation->image_path;
        $newImage = $request->file('image')?->store('client-transformations', self::IMAGE_DISK);
        $transformation->fill($request->safe()->except(['image', 'remove_image']));
        $transformation->image_path = $newImage ?: ($request->boolean('remove_image') ? null : $oldImage);

        try {
            $transformation->save();
        } catch (Throwable $exception) {
            if ($newImage) {
                Storage::disk(self::IMAGE_DISK)->delete($newImage);
            }

            throw $exception;
        }

        if ($oldImage && $oldImage !== $transformation->image_path) {
            Storage::disk(self::IMAGE_DISK)->delete($oldImage);
        }
    }

    /** @return Builder<ClientTransformation> */
    private function scoped(BranchContext $context): Builder
    {
        return ClientTransformation::query()->where('gym_id', $context->gymOrFail()->id)
            ->whereIn('branch_id', $context->inScope()->pluck('id'));
    }
}
