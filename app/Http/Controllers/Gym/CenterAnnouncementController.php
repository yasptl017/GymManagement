<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gym\SaveCenterAnnouncementRequest;
use App\Models\CenterAnnouncement;
use App\Support\BranchContext;
use App\Support\FitnessCenterOptions;
use App\Support\NotificationAudience;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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
            'action' => ['required', Rule::in(['delete', 'activate', 'deactivate', 'notify'])],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);
        $query = CenterAnnouncement::query()->where('kind', $kind)
            ->whereIn('branch_id', $context->branches()->pluck('id'))->whereKey($data['ids']);
        if ($data['action'] === 'notify') {
            return redirect()->route('gym.fitness-center.announcements.index', $kind)->with('status', $this->notify($query->get(), $context, $request));
        }
        $count = $data['action'] === 'delete' ? $query->delete() : $query->update(['is_active' => $data['action'] === 'activate']);
        $verb = ['delete' => 'deleted', 'activate' => 'activated', 'deactivate' => 'deactivated'][$data['action']];

        return redirect()->route('gym.fitness-center.announcements.index', $kind)->with('status', $count.' '.($count === 1 ? 'item' : 'items').' '.$verb.'.');
    }

    /**
     * Send Notification: push each active customer announcement to the members of its branch in the app.
     *
     * @param  EloquentCollection<int, CenterAnnouncement>  $announcements
     */
    private function notify(EloquentCollection $announcements, BranchContext $context, Request $request): string
    {
        $gym = $context->gymOrFail();
        $sent = 0;
        $people = 0;
        DB::transaction(function () use ($announcements, $gym, $request, &$sent, &$people): void {
            foreach ($announcements->where('is_active', true)->where('audience', 'customer') as $announcement) {
                $recipientIds = NotificationAudience::query('members', null, collect([$announcement->branch_id]))->pluck('id');
                if ($recipientIds->isEmpty()) {
                    continue;
                }
                $notification = $gym->appNotifications()->make(['user_group' => 'members', 'title' => Str::limit($announcement->title, 100, ''), 'body' => Str::limit($announcement->description ?: $announcement->title, 160, '')]);
                $notification->branch_id = $announcement->branch_id;
                $notification->created_by = $request->user()->id;
                $notification->recipient_count = $recipientIds->count();
                $notification->save();
                $recipientIds->chunk(500)->each(fn ($ids) => $notification->recipients()->attach($ids->all()));
                $sent++;
                $people += $recipientIds->count();
            }
        });

        $skipped = $announcements->count() - $sent;

        return $sent.' '.Str::plural('notification', $sent).' sent to '.$people.' '.Str::plural('member', $people).'.'
            .($skipped > 0 ? ' Inactive, trainer-only or empty-branch items were skipped.' : '');
    }

    private function authorizeItem(CenterAnnouncement $announcement, string $kind, BranchContext $context): void
    {
        abort_unless($announcement->kind === $kind && $context->branches()->contains('id', $announcement->branch_id), 404);
    }
}
