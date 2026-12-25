<x-layouts.admin title="Bulk Campaigns History" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div><h1 class="text-2xl font-semibold tracking-tight text-slate-900">Bulk Campaigns History</h1><p class="mt-1 text-sm text-slate-500">Each bulk SMS send with its delivery counts.</p></div>
        <a href="{{ route('gym.sms.bulk') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Send Bulk Messages</a>
    </x-slot:header>
    @include('gym.fitness-center.partials.errors')
    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs text-slate-500 uppercase"><tr>@foreach (['Sent Time', 'Message', 'Numbers', 'Sent', 'Failed', 'Credits', 'Action'] as $heading)<th scope="col" class="px-4 py-3">{{ $heading }}</th>@endforeach</tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($campaigns as $campaign)
                    <tr>
                        <td class="whitespace-nowrap px-4 py-4">{{ \Illuminate\Support\Carbon::parse($campaign->sent_at)->format('d M Y, H:i') }}</td>
                        <td class="px-4 py-4">{{ Str::limit($campaign->body, 80) }}</td>
                        <td class="px-4 py-4 tabular-nums">{{ $campaign->total }}</td>
                        <td class="px-4 py-4 tabular-nums text-emerald-700">{{ $campaign->sent }}</td>
                        <td class="px-4 py-4 tabular-nums text-rose-700">{{ $campaign->failed }}</td>
                        <td class="px-4 py-4 tabular-nums">{{ $campaign->credits }}</td>
                        <td class="px-4 py-4"><a href="{{ route('gym.sms.campaigns', ['batch' => $campaign->batch]) }}" class="font-medium text-indigo-600">View Messages</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-6 py-14 text-center text-slate-500">No bulk SMS sent yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $campaigns->links() }}
</x-layouts.admin>
