@php
    use App\Support\HelpOptions;

    $title = HelpOptions::PRODUCTS[$product];
@endphp

<x-layouts.admin :title="$title.' FAQs'" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">{{ $title }}</h1>
            <p class="mt-1 text-sm text-slate-500">Pick a module to see its frequently asked questions.</p>
        </div>
    </x-slot:header>

    @include('gym.help.partials.nav')

    <form method="GET" class="flex flex-wrap items-end gap-3">
        <x-form.input name="search" label="Search" type="search" :value="$filters['search'] ?? null" placeholder="Search questions" class="w-72" />
        <button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Search</button>
    </form>

    <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
        @foreach (HelpOptions::MODULES[$product] as $module)
            <a href="{{ route('gym.help.faqs', [$product, 'module' => $module]) }}" @class(['flex flex-col items-center gap-2 rounded-xl border p-5 text-center', 'border-indigo-500 bg-indigo-50' => ($filters['module'] ?? null) === $module, 'border-slate-200 bg-white hover:border-slate-300' => ($filters['module'] ?? null) !== $module])>
                <x-admin.icon name="chat" class="size-8 text-indigo-500" />
                <span class="font-medium text-slate-900">{{ $module }}</span>
                <span class="text-xs text-slate-500">{{ $counts[$module] ?? 0 }} {{ \Illuminate\Support\Str::plural('question', $counts[$module] ?? 0) }}</span>
            </a>
        @endforeach
    </div>

    @if (($filters['module'] ?? null) || ($filters['search'] ?? null))
        <section class="flex flex-col gap-3">
            <h2 class="text-lg font-semibold text-slate-900">{{ $filters['module'] ?? 'Search results' }}</h2>
            @forelse ($faqs as $faq)
                @include('gym.help.partials.answer')
            @empty
                <p class="rounded-xl border border-dashed border-slate-300 p-8 text-center text-sm text-slate-500">No questions here yet.</p>
            @endforelse
        </section>
    @endif
</x-layouts.admin>
