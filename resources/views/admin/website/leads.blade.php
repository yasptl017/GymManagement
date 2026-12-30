<x-layouts.admin title="Demo Requests">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb"><a href="{{ route('admin.dashboard') }}">Dashboard</a><x-admin.icon name="chevron-right" class="size-3" /><a href="{{ route('admin.website.index') }}">Website</a><x-admin.icon name="chevron-right" class="size-3" /><span class="text-slate-700">Demo Requests</span></nav>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Demo requests</h1>
            <p class="mt-1 text-sm text-slate-500">Gyms that filled in the demo form on the website. Call them, then update the status.</p>
        </div>
    </x-slot:header>

    @include('gym.fitness-center.partials.errors')

    <div class="flex flex-wrap gap-2 text-sm">
        <a href="{{ route('admin.website.leads.index') }}" @class(['rounded-full px-3 py-1.5 font-medium', 'bg-indigo-600 text-white' => ! ($filters['status'] ?? null), 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50' => $filters['status'] ?? null])>All ({{ $counts->sum() }})</a>
        @foreach (\App\Models\WebsiteLead::STATUSES as $status => $label)
            <a href="{{ route('admin.website.leads.index', ['status' => $status]) }}" @class(['rounded-full px-3 py-1.5 font-medium', 'bg-indigo-600 text-white' => ($filters['status'] ?? null) === $status, 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50' => ($filters['status'] ?? null) !== $status])>{{ $label }} ({{ $counts[$status] ?? 0 }})</a>
        @endforeach
    </div>

    <form method="GET" class="flex flex-wrap gap-2">
        @if ($filters['status'] ?? null)<input type="hidden" name="status" value="{{ $filters['status'] }}">@endif
        <label for="lead-search" class="sr-only">Search</label>
        <input id="lead-search" type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search name, gym, mobile or city" class="w-full max-w-sm rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
        <button class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Search</button>
    </form>

    <div class="flex flex-col gap-4">
        @forelse ($leads as $lead)
            <article class="rounded-xl border border-slate-200 bg-white p-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">{{ $lead->name }}@if ($lead->gym_name) <span class="font-normal text-slate-500">· {{ $lead->gym_name }}</span>@endif</h2>
                        <p class="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-sm text-slate-600">
                            <a href="tel:{{ $lead->phone }}" class="font-medium text-indigo-600">{{ $lead->phone }}</a>
                            @if ($lead->email)<a href="mailto:{{ $lead->email }}" class="text-indigo-600">{{ $lead->email }}</a>@endif
                            @if ($lead->city)<span>{{ $lead->city }}</span>@endif
                            @if ($lead->branches)<span>{{ $lead->branches }} {{ str('branch')->plural($lead->branches) }}</span>@endif
                        </p>
                    </div>
                    <div class="text-right">
                        <x-admin.status-badge :status="['new' => 'open', 'contacted' => 'pending', 'demo_done' => 'expected', 'converted' => 'converted'][$lead->status] ?? 'closed'">{{ $lead->statusLabel() }}</x-admin.status-badge>
                        <p class="mt-1 text-xs text-slate-500">{{ $lead->created_at->format('d M Y, h:i A') }}</p>
                    </div>
                </div>
                @if ($lead->message)
                    <p class="mt-3 rounded-lg bg-slate-50 p-3 text-sm whitespace-pre-line text-slate-700">{{ $lead->message }}</p>
                @endif
                <form method="POST" action="{{ route('admin.website.leads.update', $lead) }}" class="mt-4 flex flex-col gap-3 border-t border-slate-100 pt-4 sm:flex-row sm:items-end">
                    @csrf @method('PUT')
                    <div class="flex flex-col gap-1">
                        <label for="status-{{ $lead->id }}" class="text-xs font-medium text-slate-600">Status</label>
                        <select id="status-{{ $lead->id }}" name="status" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            @foreach (\App\Models\WebsiteLead::STATUSES as $status => $label)
                                <option value="{{ $status }}" @selected($lead->status === $status)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex flex-1 flex-col gap-1">
                        <label for="notes-{{ $lead->id }}" class="text-xs font-medium text-slate-600">Notes</label>
                        <input id="notes-{{ $lead->id }}" name="notes" value="{{ $lead->notes }}" maxlength="2000" placeholder="e.g. Demo booked for Monday 11 AM" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    </div>
                    <div class="flex gap-2">
                        <button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Save</button>
                    </div>
                </form>
                <form method="POST" action="{{ route('admin.website.leads.destroy', $lead) }}" class="mt-2 text-right">
                    @csrf @method('DELETE')
                    <button data-confirm="Delete the demo request from {{ $lead->name }}?" class="text-xs font-medium text-rose-600 hover:text-rose-500">Delete</button>
                </form>
            </article>
        @empty
            <p class="rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">No demo requests yet. They appear here when gyms fill in the form on the website.</p>
        @endforelse
    </div>

    {{ $leads->links() }}
</x-layouts.admin>
