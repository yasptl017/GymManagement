<x-layouts.admin title="Website">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb"><a href="{{ route('admin.dashboard') }}">Dashboard</a><x-admin.icon name="chevron-right" class="size-3" /><span class="text-slate-700">Website</span></nav>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Website</h1>
            <p class="mt-1 text-sm text-slate-500">The one-page website at <a href="{{ route('website.home') }}" target="_blank" class="font-medium text-indigo-600">{{ route('website.home') }}</a> that promotes the software. Edit any section, hide it or change the order.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.website.leads.index') }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                Demo Requests
                @if ($newLeads)
                    <span class="rounded-full bg-rose-500 px-2 py-0.5 text-xs text-white">{{ $newLeads }} new</span>
                @endif
            </a>
            <a href="{{ route('website.home') }}" target="_blank" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">View Website</a>
        </div>
    </x-slot:header>

    @include('gym.fitness-center.partials.errors')

    <div class="grid gap-6 xl:grid-cols-3">
        <form method="POST" action="{{ route('admin.website.layout') }}" class="rounded-xl border border-slate-200 bg-white xl:col-span-2">
            @csrf @method('PUT')
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Page sections</h2>
                    <p class="text-sm text-slate-500">Sections appear from the lowest position number to the highest. Untick to hide a section.</p>
                </div>
                <button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Save Layout</button>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-medium tracking-wide text-slate-500 uppercase">
                        <tr><th class="px-5 py-3">Section</th><th class="px-5 py-3">Position</th><th class="px-5 py-3">Shown</th><th class="px-5 py-3 text-right">Content</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($sections->reject(fn ($section) => $section['fixed']) as $section)
                            <tr>
                                <td class="px-5 py-3">
                                    <p class="font-medium text-slate-900">{{ $section['label'] }}</p>
                                    <p class="text-xs text-slate-500">{{ \App\Support\WebsiteContent::sections()[$section['key']]['description'] }}</p>
                                </td>
                                <td class="px-5 py-3">
                                    <label class="sr-only" for="order-{{ $section['key'] }}">Position of {{ $section['label'] }}</label>
                                    <input id="order-{{ $section['key'] }}" type="number" min="0" max="999" name="sections[{{ $section['key'] }}][sort_order]" value="{{ old("sections.{$section['key']}.sort_order", $section['sort_order']) }}" class="w-20 rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                                </td>
                                <td class="px-5 py-3">
                                    <input type="hidden" name="sections[{{ $section['key'] }}][visible]" value="0">
                                    <label class="inline-flex items-center gap-2 text-slate-700">
                                        <input type="checkbox" name="sections[{{ $section['key'] }}][visible]" value="1" @checked($section['visible']) class="size-4 rounded border-slate-300 accent-indigo-600">
                                        <span class="sr-only">Show {{ $section['label'] }}</span>
                                        <x-admin.status-badge :status="$section['visible'] ? 'active' : 'closed'">{{ $section['visible'] ? 'Shown' : 'Hidden' }}</x-admin.status-badge>
                                    </label>
                                </td>
                                <td class="px-5 py-3 text-right"><a href="{{ route('admin.website.edit', $section['key']) }}" class="font-medium text-indigo-600 hover:text-indigo-500">Edit</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </form>

        <section class="flex flex-col gap-4">
            <div class="rounded-xl border border-slate-200 bg-white">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="text-base font-semibold text-slate-900">Site settings</h2>
                    <p class="text-sm text-slate-500">Always used on the page.</p>
                </div>
                <ul class="divide-y divide-slate-100">
                    @foreach ($sections->filter(fn ($section) => $section['fixed']) as $section)
                        <li class="flex items-center justify-between gap-3 px-5 py-3 text-sm">
                            <span>
                                <span class="block font-medium text-slate-900">{{ $section['label'] }}</span>
                                <span class="block text-xs text-slate-500">{{ \App\Support\WebsiteContent::sections()[$section['key']]['description'] }}</span>
                            </span>
                            <a href="{{ route('admin.website.edit', $section['key']) }}" class="font-medium text-indigo-600 hover:text-indigo-500">Edit</a>
                        </li>
                    @endforeach
                </ul>
            </div>
            <div class="rounded-xl border border-indigo-200 bg-indigo-50 p-5 text-sm text-indigo-900">
                <p class="font-semibold">Tips</p>
                <ul class="mt-2 list-inside list-disc space-y-1">
                    <li>Prices on the page come from <a href="{{ route('admin.platform-plans.index') }}" class="font-medium underline">Software Plans</a>. Only plans that are on sale are shown.</li>
                    <li>Keep the Demo Request Form shown: every "Book a Demo" button scrolls to it.</li>
                    <li>Add your phone and WhatsApp number under Contact Details so visitors can reach you.</li>
                </ul>
            </div>
        </section>
    </div>
</x-layouts.admin>
