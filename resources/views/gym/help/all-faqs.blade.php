<x-layouts.admin title="All FAQs" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Frequently Asked Questions</h1>
            <p class="mt-1 text-sm text-slate-500">All FAQ's, by product.</p>
        </div>
    </x-slot:header>

    @include('gym.help.partials.nav')

    <form method="GET" class="flex flex-wrap items-end gap-3">
        <x-form.input name="search" label="Search" type="search" :value="$search" placeholder="Search by product, question or module name" class="w-96" />
        <button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Search</button>
    </form>

    @forelse ($groups as $product => $faqs)
        <section class="flex flex-col gap-3">
            <h2 class="rounded-lg bg-indigo-600 px-4 py-2 text-center font-semibold text-white">{{ \App\Support\HelpOptions::PRODUCTS[$product] ?? $product }}</h2>
            @foreach ($faqs as $faq)
                @include('gym.help.partials.answer')
            @endforeach
        </section>
    @empty
        <p class="rounded-xl border border-dashed border-slate-300 p-10 text-center text-sm text-slate-500">No FAQs found.</p>
    @endforelse
</x-layouts.admin>
