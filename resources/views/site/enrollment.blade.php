<x-layouts.site title="Enrollment" :site="$site">
    <div class="mx-auto max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h1 class="text-xl font-semibold">Enrollment Form</h1>
        <p class="mt-1 text-sm text-slate-500">Fill in your details, read the terms and sign below to enroll at {{ $branch->name }}.</p>

        <form method="POST" action="{{ route('site.enrollment.store', $branch->publicCode()) }}" class="mt-6 flex flex-col gap-4" data-signature-form>
            @csrf

            @include('site.partials.enquiry-fields', ['addressRequired' => true, 'birthRequired' => true])

            <x-form.select name="source_promotion" label="How did you get to know about us?" :options="$sources" placeholder="Select Source Promotion" required />
            <x-form.select name="client_rep_id" label="Select your Sales Representative (Optional)" :options="$employees->pluck('name', 'id')->all()" placeholder="Select Employee" />
            <x-form.input name="referred_member_code" label="Add Referral Code (Optional)" placeholder="e.g. ENQ-000123" maxlength="32" />
            <x-form.textarea name="remarks" label="Message" placeholder="Write your message here" maxlength="2000" />

            <section aria-labelledby="terms-heading">
                <h2 id="terms-heading" class="text-sm font-medium text-slate-700">Terms &amp; Conditions:</h2>
                <div class="mt-2 max-h-48 overflow-y-auto rounded-lg border border-slate-200 bg-slate-50 p-3 text-sm whitespace-pre-line text-slate-700">{{ $terms ?: 'By enrolling you agree to follow the rules of the fitness center and its staff\'s instructions.' }}</div>
            </section>

            <div>
                <p id="signature-label" class="text-sm font-medium text-slate-700">Signature: <span class="text-rose-500" aria-hidden="true">*</span></p>
                <canvas data-signature-pad width="600" height="200" role="img" aria-labelledby="signature-label" class="mt-2 h-40 w-full touch-none rounded-lg border border-slate-300 bg-white"></canvas>
                <input type="hidden" name="signature" value="{{ old('signature') }}" data-signature-input>
                <div class="mt-1 flex items-center justify-between">
                    <p class="text-xs text-slate-500">Sign with your finger or mouse in the box above.</p>
                    <button type="button" data-signature-clear class="text-xs font-medium text-indigo-600 hover:text-indigo-500">Clear</button>
                </div>
                <p data-signature-missing class="mt-1 hidden text-xs text-rose-600">Please provide a signature before submitting.</p>
                <x-form.error name="signature" class="mt-1" />
            </div>

            <div>
                <label class="inline-flex items-start gap-2 text-sm">
                    <input type="checkbox" name="terms" value="1" @checked(old('terms')) required class="mt-0.5 size-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    I have read and agree to the terms &amp; conditions
                </label>
                <x-form.error name="terms" class="mt-1" />
            </div>

            <div class="flex justify-end pt-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">Submit</button>
            </div>
        </form>
    </div>
</x-layouts.site>
