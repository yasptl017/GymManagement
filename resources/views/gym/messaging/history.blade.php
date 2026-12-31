@php
    use App\Support\MessageCenter;
    $sms = $channel === 'sms';
    $title = $sms ? ($kind === 'bulk' ? 'Bulk Campaign Messages' : 'Transactional SMS History') : 'Messages History';
    $resend = $sms ? route('gym.sms.resend') : route('gym.whatsapp-gateway.resend');
    $badge = fn (string $status): string => ['SENT' => 'bg-emerald-50 text-emerald-700', 'FAILED' => 'bg-rose-50 text-rose-700'][$status] ?? 'bg-amber-50 text-amber-700';
    $buttonClass = 'rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50';
@endphp
<x-layouts.admin :title="$title" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div><h1 class="text-2xl font-semibold tracking-tight text-slate-900">{{ $title }}</h1><p class="mt-1 text-sm text-slate-500">Queued messages are waiting to go out; failed ones show why under their status and can be resent.</p></div>
        @unless ($sms)<a href="{{ route('gym.whatsapp-gateway.manager') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Rescan QR</a>@endunless
    </x-slot:header>
    @include('gym.fitness-center.partials.errors')
    <dl class="grid gap-3 sm:grid-cols-3 xl:grid-cols-6">
        @foreach (['Total Today' => $stats['today']['total'], 'Success Today' => $stats['today']['success'], 'Failed Today' => $stats['today']['failed'], "Total ({$days} Days)" => $stats['recent']['total'], "Success ({$days} Days)" => $stats['recent']['success'], "Failed ({$days} Days)" => $stats['recent']['failed']] as $label => $figure)
            <div class="rounded-xl border border-slate-200 bg-white p-4"><dt class="text-xs text-slate-500">{{ $label }}</dt><dd class="mt-1 text-xl font-semibold tabular-nums text-slate-900">{{ $figure }}</dd></div>
        @endforeach
    </dl>
    <section class="rounded-xl border border-slate-200 bg-white">
        <form method="GET" class="flex flex-wrap items-end gap-3 p-4">
            @if (request('batch'))<input type="hidden" name="batch" value="{{ request('batch') }}">@endif
            <x-form.input name="search" label="Search" :value="request('search')" placeholder="Mobile or name" />
            <x-form.select name="source" label="Source" :options="collect($sources)->mapWithKeys(fn (string $source): array => [$source => MessageCenter::SOURCES[$source] ?? $source])->all()" :value="request('source')" placeholder="All Sources" />
            @if (request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
            <x-form.input name="from" label="From" type="date" :value="request('from')" />
            <x-form.input name="to" label="To" type="date" :value="request('to')" />
            <button class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Filter</button>
        </form>
        <nav class="flex flex-wrap gap-2 border-t border-slate-200 px-4 py-3" aria-label="Delivery status">
            @foreach (['' => 'All', ...MessageCenter::STATUSES] as $status => $label)
                @php($isCurrent = (string) request('status') === $status)
                <a href="{{ request()->fullUrlWithQuery(['status' => $status === '' ? null : $status, 'page' => null]) }}" @if ($isCurrent) aria-current="page" @endif @class([
                    'inline-flex items-center gap-2 rounded-lg border px-3 py-1.5 text-sm font-medium',
                    'border-indigo-500 bg-indigo-50 text-indigo-700' => $isCurrent,
                    'border-slate-300 bg-white text-slate-700 hover:bg-slate-50' => ! $isCurrent,
                ])>{{ $label }} <span @class(['rounded-full px-2 py-0.5 text-xs tabular-nums', $status === '' ? 'bg-slate-100 text-slate-700' : $badge($status)])>{{ $statusCounts[$status === '' ? 'all' : $status] }}</span></a>
            @endforeach
        </nav>
        <form id="resend-form" method="POST" action="{{ $resend }}" class="flex flex-wrap items-center gap-2 border-t border-slate-200 px-4 py-3">
            @csrf
            <span data-selected-count class="text-sm text-slate-500">0 selected</span>
            <button name="scope" value="selected" class="{{ $buttonClass }}">Resend Selected</button>
            <button name="scope" value="today" class="{{ $buttonClass }}" data-confirm="Resend today's failed messages?">Resend Today</button>
            <button name="scope" value="yesterday" class="{{ $buttonClass }}" data-confirm="Resend yesterday's failed messages?">Resend Yesterday</button>
            <button name="scope" value="failed" class="{{ $buttonClass }}" data-confirm="Resend every failed message?">Resend All Failed</button>
        </form>
        <div class="overflow-x-auto"><table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs text-slate-500 uppercase"><tr>
                <th scope="col" class="px-4 py-3"><input type="checkbox" data-select-all aria-label="Select all messages" class="size-4 accent-indigo-600"></th>
                @foreach (['Mobile', 'Source', 'Status', ...($sms ? ['Credits'] : []), 'Sent Time', 'Message'] as $heading)<th scope="col" class="px-4 py-3">{{ $heading }}</th>@endforeach
            </tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($logs as $log)
                    <tr class="align-top">
                        <td class="px-4 py-4">@if ($log->status === 'FAILED')<input type="checkbox" name="ids[]" value="{{ $log->id }}" form="resend-form" data-select-row aria-label="Select message to {{ $log->recipient }}" class="size-4 accent-indigo-600">@endif</td>
                        <td class="whitespace-nowrap px-4 py-4">@if ($log->recipient_name)<span class="block font-medium text-slate-900">{{ $log->recipient_name }}</span>@endif{{ $log->recipient }}</td>
                        <td class="px-4 py-4">{{ MessageCenter::SOURCES[$log->source] ?? $log->source }}</td>
                        <td class="px-4 py-4"><span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $badge($log->status) }}">{{ $log->status }}</span>@if ($log->relationLoaded('device') && $log->device)<span class="mt-1 block text-xs text-slate-500">via {{ $log->device->name }}</span>@endif @if ($log->error)<span class="mt-1 block text-xs text-rose-600">{{ $log->error }}</span>@endif</td>
                        @if ($sms)<td class="px-4 py-4 tabular-nums">{{ $log->credits }} ({{ mb_strlen((string) $log->body) }} Characters)</td>@endif
                        <td class="whitespace-nowrap px-4 py-4">{{ $log->created_at->format('d M Y, H:i') }}</td>
                        <td class="px-4 py-4"><details><summary class="cursor-pointer font-medium text-indigo-600">View {{ $sms ? 'SMS' : 'Message' }}</summary><p class="mt-2 max-w-md text-sm whitespace-pre-line text-slate-600">{{ $log->body }}</p></details></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-6 py-14 text-center text-slate-500">No messages yet.</td></tr>
                @endforelse
            </tbody>
        </table></div>
        <div class="border-t border-slate-200 p-4">{{ $logs->links() }}</div>
    </section>
</x-layouts.admin>
