<x-layouts.site title="Self Service" :site="$site">
    <h1 class="text-2xl font-semibold">Self Service</h1>
    <p class="mt-1 text-sm text-slate-500">Choose what you would like to do at {{ $branch->name }}.</p>

    @if ($links->isEmpty())
        <p class="mt-6 rounded-lg bg-white px-4 py-3 text-sm text-slate-600">Nothing is available here yet. Please ask the front desk.</p>
    @else
        <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
            @foreach ($links as $link)
                @php($external = ! str_starts_with($link['href'], url('/')))
                <a href="{{ $link['href'] }}" @if ($external) target="_blank" rel="noopener" @endif class="flex flex-col items-center gap-2 rounded-xl border border-slate-200 bg-white p-4 text-center transition-colors hover:border-indigo-400">
                    <span class="flex size-11 items-center justify-center rounded-full bg-indigo-50 text-indigo-600">
                        <x-admin.icon :name="match ($link['type']) {
                            'CHECKIN_WITH_MOBILE', 'QR_SCANNER' => 'clock',
                            'SUBSCRIPTIONS' => 'credit-card',
                            'TRAINERS_LIST' => 'dumbbell',
                            'ABOUT_US', 'CONTACT' => 'building',
                            'ENQUIRY_FORM', 'FREE_TRIAL', 'FEEDBACK' => 'chat',
                            'ENROLLMENT_FORM', 'VIEW_PARQ_FORM', 'FITNESS_RULES', 'FITNESS_NOTICES' => 'document',
                            'VIDEO', 'OFFERS' => 'eye',
                            'MY_ACCOUNT_TAB' => 'user',
                            default => 'chevron-right',
                        }" class="size-5" />
                    </span>
                    <span class="text-sm font-medium">{{ $link['name'] }}</span>
                </a>
            @endforeach
        </div>
    @endif
</x-layouts.site>
