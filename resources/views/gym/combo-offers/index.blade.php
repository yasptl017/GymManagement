<x-layouts.admin title="My Combo Offers" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('gym.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <span class="text-slate-700">My Combo Offers</span>
            </nav>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">My Combo Offers</h1>
            <p class="mt-1 text-sm text-slate-500">Membership plans bundled together, for all your branches.</p>
        </div>
        <a href="{{ route('gym.combo-offers.create') }}" class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm transition-colors hover:bg-indigo-500">
            <x-admin.icon name="plus" class="size-4" /> Create Combo Offer
        </a>
    </x-slot:header>

    <section class="rounded-xl border border-slate-200 bg-white">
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
                            <th scope="col" class="px-4 py-3">Combo Offer</th>
                            <th scope="col" class="px-4 py-3">Membership Plans</th>
                            <th scope="col" class="px-4 py-3 text-right">Selling Price</th>
                            <th scope="col" class="px-4 py-3">Created By</th>
                            <th scope="col" class="px-4 py-3">Created On</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 align-top">
                        @foreach ($comboOffers as $comboOffer)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $comboOffer->name }}</td>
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
