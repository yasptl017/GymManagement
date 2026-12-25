<x-analysis.page title="Collection Report" :branch="$selectedBranch" :hint="'Download collections, sales or changed receipts for up to '.\App\Support\AnalysisOptions::REPORT_MONTHS.' months.'">
    <x-analysis.section title="Select report" hint="PDF opens a printable page; save it as PDF from the print dialog.">
        <form method="GET" class="flex flex-wrap items-end gap-3 p-5">
            <x-form.select name="report" label="Report" :options="\App\Support\AnalysisOptions::COLLECTION_REPORTS" :placeholder="null" required class="w-56" />
            <x-form.input name="from" label="From" type="date" :value="today()->startOfMonth()->toDateString()" required class="w-40" />
            <x-form.input name="to" label="To" type="date" :value="today()->toDateString()" required class="w-40" />
            <button type="submit" name="export" value="1" class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-xs hover:bg-indigo-500">
                <x-admin.icon name="document" class="size-4" /> Download CSV
            </button>
            <button type="submit" name="print" value="1" formtarget="_blank" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-xs hover:bg-slate-50">
                <x-admin.icon name="document" class="size-4" /> Open PDF
            </button>
        </form>
    </x-analysis.section>
</x-analysis.page>
