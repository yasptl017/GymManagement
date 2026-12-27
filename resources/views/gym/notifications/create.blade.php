@php
    use App\Http\Requests\Gym\SendNotificationRequest;
    use App\Support\NotificationAudience;
@endphp

<x-layouts.admin title="Send Notification" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('gym.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <span>Notifications</span>
                <x-admin.icon name="chevron-right" class="size-3" />
                <span class="text-slate-700">Send Notification</span>
            </nav>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Send Notification</h1>
            <p class="mt-1 text-sm text-slate-500">
                Send a message to a group of customers at {{ $selectedBranch ? 'the '.$selectedBranch->name.' branch' : 'all your branches' }}.
            </p>
        </div>
    </x-slot:header>

    <form method="POST" action="{{ route('gym.notifications.store') }}" autocomplete="off" novalidate>
        @csrf
        <x-form.section title="Send Notification" description="Notifications appear in the members' app." icon="bell">
            <x-form.select name="user_group" label="Select Group Of User" :options="NotificationAudience::GROUPS" :placeholder="null" required />
            <x-form.select name="fitness_category" label="Select Fitness Category" :options="\App\Support\MembershipPlanOptions::offered()" placeholder="All Categories" />
            <x-form.input name="title" label="Message Title" maxlength="100" placeholder="e.g. Gym closed on Sunday" required class="sm:col-span-2 xl:col-span-3" />
            <div class="flex flex-col gap-1 sm:col-span-2 xl:col-span-3">
                <x-form.textarea name="body" label="Message Body" rows="4" maxlength="{{ SendNotificationRequest::MAX_BODY_LENGTH }}" placeholder="e.g. The gym will stay closed this Sunday for maintenance." required />
                <p class="self-end text-xs text-slate-500 tabular-nums" data-char-count="body" aria-live="polite"></p>
            </div>
            <div class="flex justify-end sm:col-span-2 xl:col-span-3">
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">
                    <x-admin.icon name="bell" class="size-4" /> Send Notification
                </button>
            </div>
        </x-form.section>
    </form>

    <section class="rounded-xl border border-slate-200 bg-white">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-base font-semibold text-slate-900">Sent Notifications</h2>
        </div>

        @if ($notifications->isEmpty())
            <p class="px-5 py-10 text-center text-sm text-slate-500">No notifications sent yet.</p>
        @else
            <ul class="divide-y divide-slate-100">
                @foreach ($notifications as $notification)
                    <li class="flex flex-col gap-1 px-5 py-4 sm:flex-row sm:items-start sm:gap-6">
                        <div class="min-w-0 flex-1">
                            <p class="font-medium text-slate-900">{{ $notification->title }}</p>
                            <p class="text-sm whitespace-pre-line text-slate-600">{{ $notification->body }}</p>
                        </div>
                        <div class="shrink-0 text-xs text-slate-500 sm:w-64 sm:text-right">
                            <p class="font-medium text-slate-700">{{ $notification->audience_label }}</p>
                            <p>{{ $notification->recipient_count }} {{ Str::plural('customer', $notification->recipient_count) }} · {{ $notification->branch?->name ?? 'All branches' }}</p>
                            <p>{{ $notification->created_at->format('d M Y, h:i A') }}{{ $notification->sender ? ' · '.$notification->sender->name : '' }}</p>
                        </div>
                    </li>
                @endforeach
            </ul>

            @if ($notifications->hasPages())
                <div class="border-t border-slate-200 px-5 py-3">
                    {{ $notifications->links() }}
                </div>
            @endif
        @endif
    </section>
</x-layouts.admin>
