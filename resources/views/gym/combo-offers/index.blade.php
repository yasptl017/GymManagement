<x-layouts.admin title="Combo Offer List" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('gym.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <span class="text-slate-700">Combo Offer List</span>
            </nav>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Combo Offer List</h1>
            <p class="mt-1 text-sm text-slate-500">Membership plans bundled together, for all your branches.</p>
        </div>
        <a href="{{ route('gym.combo-offers.create') }}" class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm transition-colors hover:bg-indigo-500">
            <x-admin.icon name="plus" class="size-4" /> Create Combo Offer
        </a>
    </x-slot:header>

    <section class="rounded-xl border border-slate-200 bg-white">
        <form method="GET" action="{{ route('gym.combo-offers.index') }}" class="flex flex-col gap-3 border-b border-slate-200 p-4 lg:flex-row lg:items-center">
            <div class="relative flex-1 lg:max-w-sm">
                <label for="combo-search" class="sr-only">Search combo offers</label>
                <x-admin.icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
                <input id="combo-search" type="search" name="search" value="{{ $search }}" placeholder="Search by offer name" class="w-full rounded-lg border border-slate-200 py-2 pr-3 pl-9 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
            </div>
            <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Search</button>
        </form>

        <form id="bulk-form" method="POST" action="{{ route('gym.combo-offers.bulk') }}" class="flex flex-wrap items-center gap-2 border-b border-slate-200 bg-slate-50 px-4 py-2.5">
            @csrf
            <span class="mr-auto text-sm text-slate-500"><span data-selected-count>0</span> selected</span>
            <button type="submit" name="action" value="activate" data-requires-selection disabled class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50">Activate</button>
            <button type="submit" name="action" value="deactivate" data-requires-selection data-confirm="Are you sure you want to deactivate the selected combo offers?" disabled class="rounded-lg border border-rose-200 bg-white px-3 py-1.5 text-sm font-medium text-rose-600 hover:bg-rose-50 disabled:cursor-not-allowed disabled:opacity-50">Deactivate</button>
            <button type="submit" name="action" value="delete" data-requires-selection data-confirm="Are you sure you want to delete the selected combo offers?" disabled class="rounded-lg border border-rose-200 bg-white px-3 py-1.5 text-sm font-medium text-rose-600 hover:bg-rose-50 disabled:cursor-not-allowed disabled:opacity-50">Delete</button>
        </form>

        @if ($comboOffers->isEmpty())
            <div class="flex flex-col items-center gap-2 px-6 py-16 text-center">
                <x-admin.icon name="credit-card" class="size-10 text-slate-300" />
                <p class="text-sm font-medium text-slate-900">No combo offers yet</p>
                <p class="text-sm text-slate-500">Bundle two or more membership plans into a combo offer.</p>
            </div>
        @else
            {{-- Table (desktop) --}}
            <div class="hidden overflow-x-auto lg:block">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-medium tracking-wide text-slate-500 uppercase">
                        <tr>
                            <th scope="col" class="w-10 px-4 py-3"><label class="sr-only" for="select-all">Select all</label><input id="select-all" type="checkbox" data-select-all class="size-4 rounded border-slate-300 accent-indigo-600"></th>
                            <th scope="col" class="px-4 py-3">Offer Name</th>
                            <th scope="col" class="px-4 py-3">Membership Plans</th>
                            <th scope="col" class="px-4 py-3 text-right">Selling Price</th>
                            <th scope="col" class="px-4 py-3">Created By</th>
                            <th scope="col" class="px-4 py-3">Created On</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 align-top">
                        @foreach ($comboOffers as $comboOffer)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3"><label class="sr-only" for="select-{{ $comboOffer->id }}">Select {{ $comboOffer->name }}</label><input id="select-{{ $comboOffer->id }}" type="checkbox" name="ids[]" value="{{ $comboOffer->id }}" form="bulk-form" data-select-row class="size-4 rounded border-slate-300 accent-indigo-600"></td>
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $comboOffer->name }}<p class="text-xs font-normal text-slate-500">{{ $comboOffer->branch?->name ?? 'All branches' }}</p></td>
                                <td class="px-4 py-3">
                                    <ul class="flex flex-col gap-0.5 text-slate-600">
                                        @foreach ($comboOffer->membershipPlans as $plan)
                                            <li>{{ $plan->name }} <span class="text-xs text-slate-500">· {{ $plan->tenure_label }} · ₹{{ number_format($plan->total_price, 2) }}</span></li>
                                        @endforeach
                                    </ul>
                                </td>
                                <td class="px-4 py-3 text-right font-semibold whitespace-nowrap text-slate-900 tabular-nums">₹{{ number_format($comboOffer->total_price, 2) }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $comboOffer->creator?->name ?? '—' }}</td>
                                <td class="px-4 py-3 whitespace-nowrap text-slate-600">{{ $comboOffer->created_at->format('d M Y') }}</td>
                                <td class="px-4 py-3"><x-admin.status-badge :status="$comboOffer->deactivated_at ? 'closed' : 'active'">{{ $comboOffer->deactivated_at ? 'Deactivated' : 'Active' }}</x-admin.status-badge></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Cards (mobile & tablet) --}}
            <ul class="divide-y divide-slate-100 lg:hidden">
                @foreach ($comboOffers as $comboOffer)
                    <li class="flex flex-col gap-1 p-4">
                        <div class="flex items-start justify-between gap-3">
                            <p class="min-w-0 truncate font-medium text-slate-900">{{ $comboOffer->name }}</p>
                            <p class="shrink-0 font-semibold text-slate-900 tabular-nums">₹{{ number_format($comboOffer->total_price, 2) }}</p>
                        </div>
                        <p class="text-xs text-slate-500">{{ $comboOffer->membershipPlans->pluck('name')->implode(' + ') }}</p>
                    </li>
                @endforeach
            </ul>

            @if ($comboOffers->hasPages())
                <div class="border-t border-slate-200 px-5 py-3">
                    {{ $comboOffers->links() }}
                </div>
            @endif
        @endif

        <div class="border-t border-slate-200 px-5 py-3 text-sm text-slate-500">
            {{ $comboOffers->total() }} {{ Str::plural('combo offer', $comboOffers->total()) }}
        </div>
    </section>
</x-layouts.admin>
