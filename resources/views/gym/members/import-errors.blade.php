<x-layouts.admin title="Incorrect Entries" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('gym.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <a href="{{ route('gym.members.index') }}" class="hover:text-slate-700">My Members</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <span class="text-slate-700">Incorrect Entries</span>
            </nav>
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Incorrect Entries</h1>
                <x-admin.branch-scope :branch="$selectedBranch" />
            </div>
            <p class="mt-1 text-sm text-slate-500">Rows of member imports that could not be imported. Download them, fix the problems and import the file again.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('gym.members.import.export') }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"><x-admin.icon name="document" class="size-4" /> Export to CSV</a>
            <a href="{{ route('gym.members.import.create') }}" class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-indigo-500"><x-admin.icon name="plus" class="size-4" /> Import Members</a>
        </div>
    </x-slot:header>

    <section class="rounded-xl border border-slate-200 bg-white">
        <form id="entries-form" method="POST" action="{{ route('gym.members.import.destroy') }}" class="flex flex-wrap items-center gap-2 border-b border-slate-200 bg-slate-50 px-4 py-2.5">
            @csrf
            @method('DELETE')
            <span class="mr-auto text-sm text-slate-500"><span data-selected-count>0</span> selected</span>
            <button type="submit" data-requires-selection data-confirm="Remove the selected entries?" disabled class="rounded-lg border border-rose-200 bg-white px-3 py-1.5 text-sm font-medium text-rose-600 hover:bg-rose-50 disabled:cursor-not-allowed disabled:opacity-50">Remove Selected</button>
            @if ($entries->total() > 0)
                <button type="submit" form="clear-form" data-confirm="Remove all {{ $entries->total() }} incorrect entries?" class="rounded-lg border border-rose-200 bg-white px-3 py-1.5 text-sm font-medium text-rose-600 hover:bg-rose-50">Remove All</button>
            @endif
        </form>
        <form id="clear-form" method="POST" action="{{ route('gym.members.import.destroy') }}" class="hidden">@csrf @method('DELETE')</form>

        @if ($entries->isEmpty())
            <p class="px-6 py-16 text-center text-sm text-slate-500">No incorrect entries. Every imported row was added.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-medium tracking-wide text-slate-500 uppercase">
                        <tr>
                            <th scope="col" class="w-10 px-4 py-3"><label class="sr-only" for="select-all">Select all</label><input id="select-all" type="checkbox" data-select-all class="size-4 rounded border-slate-300 accent-indigo-600"></th>
                            <th scope="col" class="px-3 py-3">Line</th>
                            <th scope="col" class="px-3 py-3">Customer</th>
                            <th scope="col" class="px-3 py-3">Mobile</th>
                            <th scope="col" class="px-3 py-3">Plan Code</th>
                            <th scope="col" class="px-3 py-3">Problems</th>
                            <th scope="col" class="px-3 py-3">Uploaded</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 align-top">
                        @foreach ($entries as $entry)
                            <tr>
                                <td class="px-4 py-3"><label class="sr-only" for="entry-{{ $entry->id }}">Select line {{ $entry->line }}</label><input id="entry-{{ $entry->id }}" type="checkbox" name="ids[]" value="{{ $entry->id }}" form="entries-form" data-select-row class="size-4 rounded border-slate-300 accent-indigo-600"></td>
                                <td class="px-3 py-3 text-slate-700">{{ $entry->line }}</td>
                                <td class="px-3 py-3 text-slate-900">{{ trim(($entry->row['first_name'] ?? '').' '.($entry->row['last_name'] ?? '')) ?: '—' }}<p class="text-xs text-slate-500">{{ $entry->row['email'] ?? '' }}</p></td>
                                <td class="px-3 py-3 text-slate-700">{{ $entry->row['mobile'] ?? '—' }}</td>
                                <td class="px-3 py-3 text-slate-700">{{ $entry->row['plan_code'] ?? '—' }}</td>
                                <td class="px-3 py-3"><ul class="list-disc space-y-0.5 pl-4 text-rose-700">@foreach ($entry->errors as $problem)<li>{{ $problem }}</li>@endforeach</ul></td>
                                <td class="px-3 py-3 text-xs whitespace-nowrap text-slate-500">{{ $entry->created_at->format('M j, Y g:i A') }}<br>{{ $entry->branch->name }}{{ $entry->uploader ? ' · '.$entry->uploader->name : '' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($entries->hasPages())
                <div class="border-t border-slate-200 px-5 py-3">{{ $entries->links() }}</div>
            @endif
        @endif
    </section>
</x-layouts.admin>
