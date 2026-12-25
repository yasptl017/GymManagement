@php
    use App\Support\HelpOptions;
@endphp

<x-layouts.admin title="Tutorial Videos" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Tutorials</h1>
            <p class="mt-1 text-sm text-slate-500">Learn how to use the software and app with these videos.</p>
        </div>
    </x-slot:header>

    @include('gym.help.partials.nav')

    <form method="GET" class="flex flex-wrap items-end gap-3">
        <x-form.input name="search" label="Search" type="search" :value="$filters['search'] ?? null" placeholder="Search tutorials" class="w-72" />
        <button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Search</button>
    </form>

    <div class="flex flex-wrap gap-2">
        @foreach (['' => 'All', ...HelpOptions::CATEGORIES] as $key => $label)
            <a href="{{ route('gym.help.tutorials', array_filter(['category' => $key, 'search' => $filters['search'] ?? null])) }}" @class(['rounded-lg px-3 py-1.5 text-sm font-medium', 'bg-indigo-600 text-white' => ($filters['category'] ?? '') === $key, 'border border-indigo-200 text-indigo-700 hover:bg-indigo-50' => ($filters['category'] ?? '') !== $key])>{{ $label }}</a>
        @endforeach
    </div>

    <div class="grid grid-cols-1 gap-6 md:grid-cols-2 xl:grid-cols-3">
        @forelse ($videos as $video)
            <article class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-4">
                @if ($video->embed_url)
                    @include('gym.help.partials.video', ['src' => $video->embed_url, 'title' => $video->title])
                @endif
                <div class="flex flex-wrap gap-1.5">
                    @foreach ([HelpOptions::CATEGORIES[$video->category] ?? $video->category, ...($video->tags ?? [])] as $tag)
                        <span class="rounded-full bg-indigo-50 px-2 py-0.5 text-xs font-medium text-indigo-700">{{ $tag }}</span>
                    @endforeach
                </div>
                <h2 class="font-semibold text-slate-900">{{ $video->title }}</h2>
                @if ($video->description)
                    <p class="text-sm text-slate-600">{{ $video->description }}</p>
                @endif
            </article>
        @empty
            <p class="col-span-full rounded-xl border border-dashed border-slate-300 p-10 text-center text-sm text-slate-500">No tutorial videos found.</p>
        @endforelse
    </div>
</x-layouts.admin>
