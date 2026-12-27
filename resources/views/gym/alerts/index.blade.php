@php
    use App\Support\GymAlerts;
@endphp

<x-layouts.admin title="Notifications" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('gym.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <span class="text-slate-700">Notifications</span>
            </nav>
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Notifications</h1>
                <x-admin.branch-scope :branch="$selectedBranch" />
            </div>
            <p class="mt-1 text-sm text-slate-500">What needs attention today. {{ $readAt ? 'Last marked as read '.$readAt->diffForHumans().'.' : '' }}</p>
        </div>
        <form method="POST" action="{{ route('gym.alerts.read') }}">
            @csrf
            <button type="submit" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Mark All as Read</button>
        </form>
    </x-slot:header>

    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
        @if ($alerts->isEmpty())
            <p class="px-6 py-16 text-center text-sm text-slate-500">You are all caught up. Nothing needs attention today.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-medium tracking-wide text-slate-500 uppercase">
                        <tr>
                            <th scope="col" class="px-4 py-3">Notification Type</th>
                            <th scope="col" class="px-4 py-3">Time</th>
                            <th scope="col" class="px-4 py-3">Notification</th>
                            <th scope="col" class="px-4 py-3">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($alerts as $alert)
                            @php($isUnread = $readAt === null || $alert['at']->gt($readAt))
                            <tr @class(['bg-indigo-50/40' => $isUnread])>
                                <td class="px-4 py-3 font-medium text-slate-900">
                                    {{ GymAlerts::TYPES[$alert['type']] }}
                                    @if ($isUnread)<span class="ml-1 rounded-full bg-indigo-100 px-1.5 py-0.5 text-xs font-medium text-indigo-700">New</span>@endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-slate-500">{{ $alert['at']->format('H:i') === '00:00' ? 'Today' : $alert['at']->format('g:i A') }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $alert['body'] }}</td>
                                <td class="px-4 py-3"><a href="{{ $alert['url'] }}" class="font-medium whitespace-nowrap text-indigo-600 hover:text-indigo-500">{{ $alert['action'] }}</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</x-layouts.admin>
