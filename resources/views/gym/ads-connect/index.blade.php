@php
    use App\Support\FacebookGraph;
    $labels = ['campaign_name' => 'Campaign name', 'reach' => 'Reach', 'impressions' => 'Impressions', 'clicks' => 'Clicks', 'unique_clicks' => 'Unique Clicks', 'unique_ctr' => 'Unique CTR', 'cost_per_unique_click' => 'Cost per Unique Click', 'cpc' => 'CPC', 'cpm' => 'CPM', 'cpp' => 'CPP', 'ctr' => 'CTR', 'spend' => 'Spend'];
@endphp
<x-layouts.admin title="Instagram & Facebook Ads Connect" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div><h1 class="text-2xl font-semibold tracking-tight text-slate-900">Instagram & Facebook Ads Connect</h1><p class="mt-1 text-sm text-slate-500">Subscribe your pages to lead forms and follow your ad campaigns.</p></div>
        @if ($connected)
            <form method="POST" action="{{ route('gym.ads-connect.disconnect') }}">@csrf @method('DELETE')<button class="rounded-lg border border-rose-200 bg-white px-4 py-2 text-sm font-medium text-rose-600" data-confirm="Disconnect Facebook?">Disconnect {{ $account->setting('user_name') }}</button></form>
        @elseif ($appReady)
            <a href="{{ route('gym.ads-connect.connect') }}" class="rounded-lg bg-[#1877F2] px-4 py-2 text-sm font-semibold text-white hover:opacity-90">Login with facebook</a>
        @endif
    </x-slot:header>
    @include('gym.fitness-center.partials.errors')
    @unless ($appReady)
        <p class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800" role="alert">Ads Connect is not available yet: the platform administrator has not set up the Facebook app.</p>
    @endunless
    @if ($error)<p class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700" role="alert">{{ $error }}</p>@endif
    <section class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs text-slate-500 uppercase"><tr><th scope="col" class="px-4 py-3">Page Name</th><th scope="col" class="px-4 py-3">Subscribe</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($pages as $page)
                    <tr>
                        <td class="px-4 py-4 font-medium">{{ $page['name'] }}</td>
                        <td class="px-4 py-4">@if ($page['subscribed'])<span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700">Subscribed</span>@else<form method="POST" action="{{ route('gym.ads-connect.subscribe', $page['id']) }}">@csrf<button class="font-medium text-indigo-600">Subscribe</button></form>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="2" class="px-6 py-10 text-center text-slate-500">{{ $connected ? 'No Facebook pages found for this login.' : 'Log in with Facebook to list your pages.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
    <section class="rounded-xl border border-slate-200 bg-white">
        <h2 class="border-b border-slate-200 p-4 text-base font-semibold text-slate-900">Facebook Ad Campaign Insights</h2>
        <form method="GET" class="flex flex-wrap items-end gap-3 p-4">
            @if ($adAccounts !== [])<x-form.select name="ad_account" label="Ad Account" :options="$adAccounts" :value="$selectedAccount" :placeholder="null" />@endif
            <x-form.input name="from" label="From" type="date" :value="$from" />
            <x-form.input name="to" label="To" type="date" :value="$to" />
            <button class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Show</button>
        </form>
        <div class="overflow-x-auto"><table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs text-slate-500 uppercase"><tr><th scope="col" class="px-4 py-3">#</th>@foreach (FacebookGraph::INSIGHT_FIELDS as $field)<th scope="col" class="whitespace-nowrap px-4 py-3">{{ $labels[$field] }}</th>@endforeach</tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($insights as $row)
                    <tr><td class="px-4 py-4 tabular-nums">{{ $loop->iteration }}</td>@foreach (FacebookGraph::INSIGHT_FIELDS as $field)<td @class(['px-4 py-4', 'tabular-nums' => $field !== 'campaign_name', 'font-medium' => $field === 'campaign_name'])>{{ is_scalar($row[$field] ?? null) ? $row[$field] : '—' }}</td>@endforeach</tr>
                @empty
                    <tr><td colspan="{{ count(FacebookGraph::INSIGHT_FIELDS) + 1 }}" class="px-6 py-10 text-center text-slate-500">No campaign insights for these dates.</td></tr>
                @endforelse
            </tbody>
        </table></div>
    </section>
</x-layouts.admin>
