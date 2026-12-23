<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gym\SaveCenterAnnouncementRequest;
use App\Models\CenterAnnouncement;
use App\Support\BranchContext;
use App\Support\FitnessCenterOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CenterAnnouncementController extends Controller
{
    public function index(Request $request, string $kind, BranchContext $context): View
    {
        abort_unless(isset(FitnessCenterOptions::ANNOUNCEMENTS[$kind]), 404);
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:200'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
            'edit' => ['nullable', 'integer'],
        ]);
        $query = CenterAnnouncement::query()->whereIn('branch_id', $context->inScope()->pluck('id'))->where('kind', $kind);
        $editing = $request->filled('edit') ? (clone $query)->findOrFail($request->integer('edit')) : null;
        $items = $query->with('branch')
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where('title', 'like', '%'.$search.'%'))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('is_active', $status === 'active'))
            ->latest()->paginate(20)->withQueryString();

        return view('gym.fitness-center.announcements', [
            'kind' => $kind, 'title' => FitnessCenterOptions::ANNOUNCEMENTS[$kind], 'items' => $items,
            'editing' => $editing, 'branches' => $context->branches(), 'selectedBranch' => $context->selected(),
        ]);
    }

    public function store(SaveCenterAnnouncementRequest $request, string $kind, BranchContext $context): RedirectResponse
    {
        abort_unless(isset(FitnessCenterOptions::ANNOUNCEMENTS[$kind]), 404);
        $item = new CenterAnnouncement($request->safe()->except('branch_id'));
        $item->branch()->associate($context->gymOrFail()->branches()->findOrFail($request->integer('branch_id')));
        $item->kind = $kind;
        $item->save();

        return redirect()->route('gym.fitness-center.announcements.index', $kind)->with('status', 'Saved successfully.');
    }

    public function update(SaveCenterAnnouncementRequest $request, string $kind, CenterAnnouncement $announcement, BranchContext $context): RedirectResponse
    {
        $this->authorizeItem($announcement, $kind, $context);
        $announcement->fill($request->safe()->except('branch_id'));
        $announcement->branch()->associate($context->gymOrFail()->branches()->findOrFail($request->integer('branch_id')));
        $announcement->save();

        return redirect()->route('gym.fitness-center.announcements.index', $kind)->with('status', 'Saved successfully.');
    }

    public function destroy(string $kind, CenterAnnouncement $announcement, BranchContext $context): RedirectResponse
    {
        $this->authorizeItem($announcement, $kind, $context);
        $announcement->delete();

        return redirect()->route('gym.fitness-center.announcements.index', $kind)->with('status', 'Deleted successfully.');
    }

    /**
     * Delete, activate or deactivate the selected announcements of one kind.
     */
    public function bulk(Request $request, string $kind, BranchContext $context): RedirectResponse
    {
        abort_unless(isset(FitnessCenterOptions::ANNOUNCEMENTS[$kind]), 404);
        $data = $request->validate([
            'action' => ['required', Rule::in(['delete', 'activate', 'deactivate'])],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);
        $query = CenterAnnouncement::query()->where('kind', $kind)
            ->whereIn('branch_id', $context->branches()->pluck('id'))->whereKey($data['ids']);
        $count = $data['action'] === 'delete' ? $query->delete() : $query->update(['is_active' => $data['action'] === 'activate']);
        $verb = ['delete' => 'deleted', 'activate' => 'activated', 'deactivate' => 'deactivated'][$data['action']];

        return redirect()->route('gym.fitness-center.announcements.index', $kind)->with('status', $count.' '.($count === 1 ? 'item' : 'items').' '.$verb.'.');
    }

    private function authorizeItem(CenterAnnouncement $announcement, string $kind, BranchContext $context): void
    {
        abort_unless($announcement->kind === $kind && $context->branches()->contains('id', $announcement->branch_id), 404);
    }
}
