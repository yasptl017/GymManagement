<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveExerciseRequest;
use App\Models\CatalogItem;
use App\Support\CatalogOptions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The super admin's general exercise list, which every gym sees under Exercise List.
 */
class ExerciseController extends Controller
{
    /** @return Builder<CatalogItem> */
    private function query(): Builder
    {
        return CatalogItem::query()->ofKind('exercises')->whereNull('branch_id');
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:200'],
            'body_part' => ['nullable', Rule::in(array_keys(CatalogOptions::BODY_PARTS))],
            'edit' => ['nullable', 'integer'],
        ]);

        return view('admin.exercises', [
            'exercises' => $this->query()
                ->when($filters['search'] ?? null, fn (Builder $query, string $search): Builder => $query->where('name', 'like', "%{$search}%"))
                ->when($filters['body_part'] ?? null, fn (Builder $query, string $part): Builder => $query->where('data->body_part', $part))
                ->orderBy('id')->paginate(25)->withQueryString(),
            'editing' => $request->filled('edit') ? $this->query()->findOrFail($request->integer('edit')) : null,
            'filters' => $filters,
        ]);
    }

    public function store(SaveExerciseRequest $request): RedirectResponse
    {
        $exercise = new CatalogItem;
        $exercise->kind = 'exercises';
        $exercise->created_by = $request->user()->id;
        $this->save($request, $exercise);

        return redirect()->route('admin.exercises.index')->with('status', 'Exercise added.');
    }

    public function update(SaveExerciseRequest $request, CatalogItem $exercise): RedirectResponse
    {
        $this->ensureGeneral($exercise);
        $this->save($request, $exercise);

        return redirect()->route('admin.exercises.index')->with('status', 'Exercise saved.');
    }

    private function save(SaveExerciseRequest $request, CatalogItem $exercise): void
    {
        $oldImage = $exercise->image_path;
        if ($request->hasFile('image')) {
            $exercise->image_path = $request->file('image')->store('catalog/general', 'local') ?: abort(500, 'Image could not be saved.');
        }
        $exercise->fill(['name' => $request->validated('name'), 'is_active' => $request->boolean('is_active'), 'data' => $request->safe()->only(['exercise_type', 'body_part', 'video_url', 'instructions'])]);
        $exercise->save();
        if ($oldImage && $oldImage !== $exercise->image_path) {
            Storage::disk('local')->delete($oldImage);
        }
    }

    public function destroy(CatalogItem $exercise): RedirectResponse
    {
        $this->ensureGeneral($exercise);
        $exercise->delete();
        if ($exercise->image_path) {
            Storage::disk('local')->delete($exercise->image_path);
        }

        return redirect()->route('admin.exercises.index')->with('status', 'Exercise deleted.');
    }

    public function image(CatalogItem $exercise): StreamedResponse
    {
        $this->ensureGeneral($exercise);
        abort_unless($exercise->image_path && Storage::disk('local')->exists($exercise->image_path), 404);

        return Storage::disk('local')->response($exercise->image_path, null, ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }

    private function ensureGeneral(CatalogItem $exercise): void
    {
        abort_unless($exercise->kind === 'exercises' && $exercise->branch_id === null, 404);
    }
}
