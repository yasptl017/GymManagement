@php
    use App\Support\ClassOptions;
    use App\Support\MembershipPlanOptions;

    $title = $batch ? 'Edit Batch' : 'Add Batch';
    $checkboxClass = 'flex cursor-pointer items-center gap-2 rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700 has-checked:border-indigo-500 has-checked:bg-indigo-50 has-checked:text-indigo-700';
    $checked = fn (string $name, string|int $value): bool => in_array((string) $value, array_map('strval', old($name, $values[$name] ?? [])), true);
@endphp

<x-layouts.admin :title="$title" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('gym.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <a href="{{ route('gym.classes.batches.index') }}" class="hover:text-slate-700">Batch List</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <span class="text-slate-700">{{ $batch?->name ?? 'Add' }}</span>
            </nav>
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">{{ $batch ? 'Edit Batch' : 'New Batch Basic Information' }}</h1>
                <x-admin.branch-scope :branch="$selectedBranch" />
            </div>
            <p class="mt-1 text-sm text-slate-500">Fields marked <span class="text-rose-500">*</span> are required.</p>
        </div>
    </x-slot:header>

    @include('gym.fitness-center.partials.errors')

    <form method="POST" action="{{ $batch ? route('gym.classes.batches.update', $batch) : route('gym.classes.batches.store') }}" enctype="multipart/form-data" class="flex flex-col gap-6" autocomplete="off" novalidate>
        @csrf
        @if ($batch)
            @method('PUT')
        @endif

        <x-form.section title="Basic Information" description="What the batch is and where it is held." icon="clock">
            <x-form.select name="branch_id" label="Branch" :options="$branches->pluck('name', 'id')->all()" :value="$values['branch_id'] ?? null" required />
            <x-form.input name="name" label="Batch Name" :value="$values['name'] ?? null" placeholder="Cardio Batch" maxlength="200" required />
            <x-form.input name="capacity" label="Capacity" type="number" min="1" :value="$values['capacity'] ?? null" placeholder="Batch capacity in digits" hint="Bookings past the capacity wait in the Class Waiting List." />
            <x-form.input name="room_name" label="Room Name" :value="$values['room_name'] ?? null" placeholder="Room name eg: Seminar Hall" maxlength="200" />
            <x-form.input name="banner" label="Batch Banner photo" type="file" accept="image/*" />
            <x-form.textarea name="info" label="Batch Info" :value="$values['info'] ?? null" rows="3" class="sm:col-span-2 xl:col-span-3" />
        </x-form.section>

        <x-form.section title="Assign a Trainer" description="The trainers who conduct this batch." icon="dumbbell">
            <fieldset class="flex flex-col gap-1.5 sm:col-span-2 xl:col-span-3">
                <legend class="mb-1.5 text-sm font-medium text-slate-700">Conducted by</legend>
                <div class="flex flex-wrap gap-2">
                    @forelse ($trainers as $trainer)
                        <label class="{{ $checkboxClass }}">
                            <input type="checkbox" name="trainer_ids[]" value="{{ $trainer->id }}" @checked($checked('trainer_ids', $trainer->id)) class="size-4 rounded accent-indigo-600">
                            {{ $trainer->name }}
                        </label>
                    @empty
                        <p class="text-sm text-slate-500">Add a trainer first to assign them here.</p>
                    @endforelse
                </div>
                <x-form.error name="trainer_ids.*" />
            </fieldset>
        </x-form.section>

        <x-form.section title="Service" description="The services this batch belongs to." icon="heart">
            <fieldset class="flex flex-col gap-1.5 sm:col-span-2 xl:col-span-3">
                <legend class="mb-1.5 text-sm font-medium text-slate-700">Services <span class="text-rose-500" aria-hidden="true">*</span></legend>
                <div class="flex flex-wrap gap-2">
                    @foreach (MembershipPlanOptions::categories() as $value => $label)
                        <label class="{{ $checkboxClass }}">
                            <input type="checkbox" name="categories[]" value="{{ $value }}" @checked($checked('categories', $value)) class="size-4 rounded accent-indigo-600">
                            {{ $label }}
                        </label>
                    @endforeach
                </div>
                <x-form.error name="categories" />
                <x-form.error name="categories.*" />
            </fieldset>
        </x-form.section>

        <x-form.section title="Working Days" description="When the batch runs. Leave the dates empty for an ongoing batch." icon="calendar">
            <x-form.input name="start_date" label="Start Date" type="date" :value="$values['start_date'] ?? null" />
            <x-form.input name="end_date" label="End Date" type="date" :value="$values['end_date'] ?? null" />
            <fieldset class="flex flex-col gap-1.5 sm:col-span-2 xl:col-span-3">
                <legend class="mb-1.5 text-sm font-medium text-slate-700">Working Days <span class="text-rose-500" aria-hidden="true">*</span></legend>
                <div class="flex flex-wrap gap-2">
                    @foreach (ClassOptions::DAYS as $day => $short)
                        <label class="{{ $checkboxClass }}">
                            <input type="checkbox" name="working_days[]" value="{{ $day }}" @checked($checked('working_days', $day)) class="size-4 rounded accent-indigo-600">
                            {{ $day }}
                        </label>
                    @endforeach
                </div>
                <x-form.error name="working_days" />
            </fieldset>
        </x-form.section>

        <x-form.section title="Timing" description="The class time slot and who it is for." icon="clock">
            <x-form.input name="start_time" label="Start Time" type="time" :value="$values['start_time'] ?? null" required />
            <x-form.input name="end_time" label="End Time" type="time" :value="$values['end_time'] ?? null" />
            <fieldset class="flex flex-col gap-1.5">
                <legend class="mb-1.5 text-sm font-medium text-slate-700">For</legend>
                <div class="flex flex-wrap gap-2">
                    @foreach (ClassOptions::GENDERS as $value => $label)
                        <label class="{{ $checkboxClass }}">
                            <input type="radio" name="gender" value="{{ $value }}" @checked(old('gender', $values['gender'] ?? 'unisex') === $value) class="accent-indigo-600">
                            {{ $label }}
                        </label>
                    @endforeach
                </div>
                <x-form.error name="gender" />
            </fieldset>
        </x-form.section>

        <div class="sticky bottom-0 z-10 -mx-4 flex flex-col-reverse gap-2 border-t border-slate-200 bg-white/95 px-4 py-3 backdrop-blur sm:-mx-6 sm:flex-row sm:items-center sm:px-6">
            <a href="{{ route('gym.classes.batches.index') }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 sm:mr-auto">Back</a>
            @if ($batch)
                <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">Save changes</button>
            @else
                <button type="submit" name="action" value="save" class="inline-flex items-center justify-center rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-2 text-sm font-medium text-indigo-700 hover:bg-indigo-100">Save</button>
                <button type="submit" name="action" value="save_and_close" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">Save &amp; Close</button>
            @endif
        </div>
    </form>
</x-layouts.admin>
