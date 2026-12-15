<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gym\SendNotificationRequest;
use App\Models\AppNotification;
use App\Support\BranchContext;
use App\Support\NotificationAudience;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class NotificationController extends Controller
{
    /**
     * Show the Send Notification form and the notifications sent so far.
     */
    public function create(BranchContext $branchContext): View
    {
        $notifications = $branchContext->gymOrFail()
            ->appNotifications()
            ->with(['branch:id,name', 'sender:id,name'])
            ->latest()
            ->latest('id')
            ->paginate(15);

        return view('gym.notifications.create', [
            'notifications' => $notifications,
            'selectedBranch' => $branchContext->selected(),
        ]);
    }

    /**
     * Send a notification to everyone in the chosen group at the selected branches.
     */
    public function store(SendNotificationRequest $request, BranchContext $branchContext): RedirectResponse
    {
        $gym = $branchContext->gymOrFail();
        $recipientIds = NotificationAudience::query(
            $request->validated('user_group'),
            $request->validated('fitness_category'),
            $branchContext->inScope()->pluck('id'),
        )->pluck('id');

        if ($recipientIds->isEmpty()) {
            throw ValidationException::withMessages(['user_group' => 'No one in this group matches. Choose another group or category.']);
        }

        $notification = DB::transaction(function () use ($request, $branchContext, $gym, $recipientIds): AppNotification {
            $notification = $gym->appNotifications()->make($request->validated());
            $notification->branch_id = $branchContext->selected()?->id;
            $notification->created_by = $request->user()->id;
            $notification->recipient_count = $recipientIds->count();
            $notification->save();

            $recipientIds->chunk(500)->each(fn ($ids) => $notification->recipients()->attach($ids->all()));

            return $notification;
        });

        return redirect()->route('gym.notifications.create')
            ->with('status', "Notification sent to {$notification->recipient_count} ".str('customer')->plural($notification->recipient_count).'.');
    }
}
