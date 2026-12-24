{{-- A short list of memberships on the dashboard. Needs $title, $id, $rows, $dateLabel, $all (URL) and $empty. --}}
<section class="rounded-xl border border-slate-200 bg-white" aria-labelledby="{{ $id }}-heading">
    <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
        <h2 id="{{ $id }}-heading" class="text-base font-semibold text-slate-900">{{ $title }}</h2>
        <a href="{{ $all }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">View all</a>
    </div>
    <ul class="divide-y divide-slate-100">
        @forelse ($rows as $subscription)
            <li class="flex items-center justify-between gap-2 px-5 py-3 text-sm">
                <a href="{{ route('gym.accounts.subscriptions.show', $subscription) }}" class="min-w-0 hover:text-indigo-700">
                    <span class="block truncate font-medium text-slate-900">{{ $subscription->member->customer_name }}</span>
                    <span class="text-xs text-slate-500">{{ $dateLabel }}: {{ $subscription->end_date->format('d-m-Y') }} · {{ $subscription->plan_name }}</span>
                </a>
                <a href="{{ route('gym.billing.create', ['member' => $subscription->member->code]) }}" class="shrink-0 rounded-lg border border-slate-300 px-2 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50">Renew</a>
            </li>
        @empty
            <li class="px-5 py-8 text-center text-sm text-slate-500">{{ $empty }}</li>
        @endforelse
    </ul>
</section>
