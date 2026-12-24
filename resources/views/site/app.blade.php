<x-layouts.site title="Download Our App" :site="$site">
    <div class="mx-auto max-w-lg rounded-2xl border border-slate-200 bg-white p-6 text-center shadow-sm">
        <h1 class="text-2xl font-semibold">Download Our App</h1>
        <p class="mt-1 text-sm text-slate-500">Book classes, track your workouts and manage your membership with {{ $branch->name }}.</p>

        @if ($stores->isEmpty())
            <p class="mt-6 rounded-lg bg-slate-50 px-4 py-3 text-sm text-slate-600">The app links will be available soon. Please ask the front desk.</p>
        @else
            <div @class(['mt-6 grid gap-6', 'sm:grid-cols-2' => $stores->count() > 1])>
                @foreach ($stores as $store)
                    <div class="flex flex-col items-center gap-3">
                        <div class="rounded-lg border border-slate-200 p-2" aria-hidden="true">{!! $store['qr'] !!}</div>
                        <a href="{{ $store['url'] }}" target="_blank" rel="noopener" class="inline-flex rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">{{ $store['label'] }}</a>
                    </div>
                @endforeach
            </div>
            <p class="mt-4 text-xs text-slate-500">Scan the QR code with your phone camera to open the store.</p>
        @endif
    </div>
</x-layouts.site>
