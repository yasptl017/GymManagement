<dialog id="transformation-dialog" @if ($editing || $formErrors || request()->boolean('create')) data-open-on-load @endif aria-labelledby="transformation-title" class="m-auto max-h-[90dvh] w-[calc(100%-2rem)] max-w-2xl overflow-y-auto rounded-xl border border-slate-200 p-0 shadow-xl backdrop:bg-slate-900/40">
    <form method="POST" action="{{ $editing ? route('gym.transformations.update', $editing) : route('gym.transformations.store') }}" enctype="multipart/form-data" data-transformation-form>
        @csrf
        @if ($editing) @method('PUT') @endif
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
            <h2 id="transformation-title" class="text-base font-semibold text-slate-900">{{ $editing ? 'Edit Transformation' : 'Upload Transformation' }}</h2>
            <button type="button" data-dialog-close aria-label="Close" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600"><x-admin.icon name="x" class="size-5" /></button>
        </div>
        <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <x-form.field name="image" label="Transformation Image" :required="! $editing" hint="JPG or PNG, up to 5 MB. Upload a combined before-and-after image.">
                    <input id="image" name="image" type="file" accept="image/jpeg,image/png" @required(! $editing) data-transformation-image class="block w-full rounded-lg border border-slate-300 p-2 text-sm text-slate-600 file:mr-3 file:rounded-md file:border-0 file:bg-indigo-50 file:px-3 file:py-1 file:font-medium file:text-indigo-700">
                </x-form.field>
                <img data-transformation-preview @if ($editing?->image_path) src="{{ route('gym.transformations.image', $editing) }}" @else hidden @endif alt="Transformation preview" class="mt-3 max-h-48 max-w-full rounded-lg border border-slate-200 object-contain">
                @if ($editing?->image_path)
                    <label class="mt-3 flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="remove_image" value="1" @checked(old('remove_image')) class="size-4 rounded border-slate-300 accent-indigo-600"> Remove existing image</label>
                    <p class="mt-1 text-xs text-slate-500">Uploading a new image replaces the existing image.</p>
                @endif
            </div>
            <x-form.input name="client_name" label="Client Name" :value="$editing?->client_name" placeholder="Eg. John Doe" maxlength="150" required class="sm:col-span-2" />
            <x-form.select name="branch_id" label="Branch" :options="$branches->pluck('name', 'id')->all()" :value="$editing?->branch_id ?? $selectedBranch?->id ?? ($branches->count() === 1 ? $branches->first()->id : null)" required data-transformation-branch />
            <x-form.field name="trainer_id" label="Trainer Name" required>
                <select id="trainer_id" name="trainer_id" required data-transformation-trainer class="{{ $inputClass }}" @if ($errors->has('trainer_id')) aria-invalid="true" aria-describedby="trainer_id-error" @endif>
                    <option value="">Select trainer...</option>
                    @foreach ($trainers as $trainer)
                        <option value="{{ $trainer->id }}" data-branch="{{ $trainer->trainerProfile->branch_id }}" @selected((string) old('trainer_id', $editing?->trainer_id ?? $trainerId) === (string) $trainer->id)>{{ $trainer->name }} ({{ $trainer->trainerProfile->code }})</option>
                    @endforeach
                </select>
            </x-form.field>
            <x-form.input name="period" label="Transformation Period" type="number" min="1" max="9999" step="1" :value="$editing?->period" placeholder="Eg. 3" required />
            <x-form.select name="unit" label="Period Unit" :options="array_combine(\App\Models\ClientTransformation::UNITS, \App\Models\ClientTransformation::UNITS)" :value="$editing?->unit ?? 'Months'" :placeholder="null" required />
            <x-form.input name="title" label="Title / Name" :value="$editing?->title" placeholder="Eg. Weight Loss" maxlength="150" required class="sm:col-span-2" />
            <x-form.textarea name="description" label="Description" :value="$editing?->description" rows="4" maxlength="500" hint="Up to 500 characters." required class="sm:col-span-2" />
        </div>
        <div class="flex justify-end gap-2 border-t border-slate-200 px-5 py-3">
            @if ($editing)
                <a href="{{ $listUrl }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Cancel</a>
            @else
                <button type="button" data-dialog-close class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Cancel</button>
            @endif
            <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">{{ $editing ? 'Save Changes' : 'Add Transformation' }}</button>
        </div>
    </form>
</dialog>
