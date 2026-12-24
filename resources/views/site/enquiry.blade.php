<x-layouts.site title="Enquiry" :site="$site">
    <div class="mx-auto max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h1 class="text-xl font-semibold">Enquiry Basic Information</h1>
        <p class="mt-1 text-sm text-slate-500">Share your details and {{ $branch->name }} will get in touch with you.</p>

        <form method="POST" action="{{ route('site.enquiry.store', [$branch->publicCode(), $variant]) }}" class="mt-6 flex flex-col gap-4">
            @csrf

            @include('site.partials.enquiry-fields')

            @if ($variant !== null)
                <x-form.select name="client_rep_id" label="Client Rep" :options="$employees->pluck('name', 'id')->all()" placeholder="Select Employee" :required="$variant === 'client-rep'" />
            @endif

            @if ($variant === 'client-rep')
                <x-form.select name="source_promotion" label="Source Promotion" :options="$sources" value="unknown" :placeholder="null" required />
            @endif

            <div class="flex items-center justify-end gap-3 pt-2">
                <a href="{{ route('site.home', $branch->publicCode()) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Back</a>
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">{{ $variant === null ? 'Submit' : 'Save' }}</button>
            </div>
        </form>
    </div>
</x-layouts.site>
