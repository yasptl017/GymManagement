{{-- Lookup popup, opened by [data-lookup] buttons. Place it outside other forms. --}}
<dialog id="lookup-dialog" aria-labelledby="lookup-dialog-title" class="m-auto w-full max-w-xl rounded-2xl border border-slate-200 bg-white p-0 shadow-xl backdrop:bg-slate-900/40 backdrop:backdrop-blur-sm">
    <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
        <div>
            <h2 id="lookup-dialog-title" class="text-base font-semibold text-slate-900" data-lookup-title>Lookup</h2>
            <p class="text-sm text-slate-500">Find the code, then copy it.</p>
        </div>
        <button type="button" data-dialog-close class="rounded-md p-1.5 text-slate-500 hover:bg-slate-100" aria-label="Close">
            <x-admin.icon name="x" />
        </button>
    </div>

    <div class="border-b border-slate-200 p-4">
        <div class="relative">
            <label for="lookup-search" class="sr-only">Search</label>
            <x-admin.icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
            <input id="lookup-search" type="search" data-lookup-search autocomplete="off" placeholder="Search by name, mobile number or code" class="w-full rounded-lg border border-slate-200 py-2 pr-3 pl-9 text-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
        </div>
    </div>

    <div data-lookup-results aria-live="polite" class="max-h-[55vh] min-h-32 overflow-y-auto"></div>

    <div class="flex items-center justify-between gap-2 border-t border-slate-200 px-5 py-3">
        <a href="#" data-lookup-page target="_blank" class="inline-flex items-center gap-1 text-sm font-medium text-indigo-600 hover:text-indigo-500">
            Open full list <x-admin.icon name="chevron-right" class="size-4" />
        </a>
        <button type="button" data-dialog-close class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Close</button>
    </div>
</dialog>
