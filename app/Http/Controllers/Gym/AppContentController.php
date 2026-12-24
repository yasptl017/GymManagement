<?php
namespace App\Http\Controllers\Gym;
use App\Http\Controllers\Controller;
use App\Http\Requests\Gym\SaveAppContentRequest;
use App\Models\AppContent;
use App\Support\AppSettingOptions;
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
class AppContentController extends Controller
{
    /** @return Builder<AppContent> */
    private function query(string $kind, BranchContext $context): Builder
    {
        abort_unless(isset(AppSettingOptions::KINDS[$kind]), 404);
        $context->gymOrFail();
        return AppContent::query()->where('kind', $kind)->whereIn('branch_id', $context->inScope()->pluck('id'));
    }
    private function authorizeContent(string $kind, AppContent $content, BranchContext $context): void
    {
        abort_unless(isset(AppSettingOptions::KINDS[$kind]) && $content->kind === $kind && $context->branches()->contains('id', $content->branch_id), 404);
    }
    public function index(Request $request, string $kind, BranchContext $context): View
    {
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:150'], 'category' => ['nullable', Rule::in(array_keys(AppSettingOptions::CATEGORIES))]]);
        $items = $this->query($kind, $context)->with('branch')
            ->when($filters['search'] ?? null, fn (Builder $query, string $search): Builder => $query->where(fn (Builder $searchQuery): Builder => $searchQuery->where('name', 'like', '%'.$search.'%')->orWhere('data->custom_name', 'like', '%'.$search.'%')))
            ->when($filters['category'] ?? null, fn (Builder $query, string $category): Builder => $query->whereJsonContains('data->categories', $category))
            ->orderBy('ordering')->orderBy('id')->paginate(20)->withQueryString();
        return view('gym.app-settings.index', ['kind' => $kind, 'items' => $items, 'definition' => AppSettingOptions::KINDS[$kind], 'selectedBranch' => $context->selected()]);
    }
    public function create(string $kind, BranchContext $context): View
    {
        $this->query($kind, $context);
        return view('gym.app-settings.form', ['kind' => $kind, 'content' => new AppContent(['is_active' => true, 'ordering' => 0]), 'definition' => AppSettingOptions::KINDS[$kind], 'branches' => $context->branches(), 'selectedBranch' => $context->selected()]);
    }
    public function edit(string $kind, AppContent $content, BranchContext $context): View
    {
        $this->authorizeContent($kind, $content, $context);
        return view('gym.app-settings.form', ['kind' => $kind, 'content' => $content, 'definition' => AppSettingOptions::KINDS[$kind], 'branches' => $context->branches(), 'selectedBranch' => $content->branch]);
    }
    public function store(SaveAppContentRequest $request, string $kind, BranchContext $context): RedirectResponse
    {
        $content = new AppContent;
        $content->kind = $kind;
        return $this->save($request, $kind, $content, $context);
    }
    public function update(SaveAppContentRequest $request, string $kind, AppContent $content, BranchContext $context): RedirectResponse
    {
        $this->authorizeContent($kind, $content, $context);
        return $this->save($request, $kind, $content, $context);
    }
    private function save(SaveAppContentRequest $request, string $kind, AppContent $content, BranchContext $context): RedirectResponse
    {
        $branch = $context->branches()->firstWhere('id', $request->integer('branch_id'));
        abort_unless($branch, 404);
        $oldImage = $content->image_path;
        $newImage = null;
        try {
            if ($request->hasFile('image')) {
                $newImage = $request->file('image')->store('app-content/'.$branch->id, 'local');
                abort_unless($newImage, 500, 'Image could not be saved.');
                $content->image_path = $newImage;
            }
            $content->branch()->associate($branch);
            $content->name = $request->validated('name') ?: 'Gallery Image';
            $content->is_active = $kind === 'gallery' ? true : $request->boolean('is_active');
            $content->ordering = $request->integer('ordering');
            $data = $request->safe()->except(['branch_id', 'name', 'image', 'is_active', 'ordering']);
            if ($kind === 'banners') {
                $data['is_external_link'] = $request->boolean('is_external_link');
                $data['categories'] = $request->validated('categories', []);
            }
            $content->data = $data;
            $content->save();
        } catch (Throwable $exception) {
            if ($newImage) {
                Storage::disk('local')->delete($newImage);
            }
            throw $exception;
        }
        if ($newImage && $oldImage) {
            Storage::disk('local')->delete($oldImage);
        }
        return redirect()->route('gym.app-settings.content.index', $kind)->with('status', AppSettingOptions::KINDS[$kind][0].' saved.');
    }
    public function destroy(string $kind, AppContent $content, BranchContext $context): RedirectResponse
    {
        $this->authorizeContent($kind, $content, $context);
        $image = $content->image_path;
        $content->delete();
        if ($image) {
            Storage::disk('local')->delete($image);
        }
        return redirect()->route('gym.app-settings.content.index', $kind)->with('status', 'Item deleted.');
    }
    public function bulk(Request $request, string $kind, BranchContext $context): RedirectResponse
    {
        $data = $request->validate(['ids' => ['required', 'array', 'min:1', 'max:100'], 'ids.*' => ['required', 'integer', 'distinct'], 'action' => ['required', Rule::in($kind === 'gallery' ? ['delete'] : ['delete', 'activate', 'deactivate'])]]);
        $images = [];
        DB::transaction(function () use ($data, $kind, $context, &$images): void {
            $items = $this->query($kind, $context)->whereKey($data['ids'])->lockForUpdate()->get();
            abort_unless($items->count() === count($data['ids']), 404);
            foreach ($items as $item) {
                if ($data['action'] === 'delete') {
                    if ($item->image_path) {
                        $images[] = $item->image_path;
                    }
                    $item->delete();
                } else {
                    $item->update(['is_active' => $data['action'] === 'activate']);
                }
            }
        });
        Storage::disk('local')->delete($images);
        return back()->with('status', 'Selected items updated.');
    }
    public function image(string $kind, AppContent $content, BranchContext $context): StreamedResponse
    {
        $this->authorizeContent($kind, $content, $context);
        abort_unless($content->image_path && Storage::disk('local')->exists($content->image_path), 404);
        return Storage::disk('local')->response($content->image_path, null, ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }
}
