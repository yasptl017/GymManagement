@php
    use App\Support\ClassOptions;
    use App\Support\MembershipPlanOptions;

    $title = $program ? 'Edit Program' : 'Add Program';
    $checkboxClass = 'flex cursor-pointer items-center gap-2 rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700 has-checked:border-indigo-500 has-checked:bg-indigo-50 has-checked:text-indigo-700';
    $checked = fn (string $name, string|int $value): bool => in_array((string) $value, array_map('strval', old($name, $values[$name] ?? [])), true);
@endphp

<x-layouts.admin :title="$title" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('gym.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <a href="{{ route('gym.classes.programs.index') }}" class="hover:text-slate-700">Program List</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <span class="text-slate-700">{{ $program?->name ?? 'Add' }}</span>
            </nav>
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Fitness Center Programs</h1>
                <x-admin.branch-scope :branch="$selectedBranch" />
            </div>
            <p class="mt-1 text-sm text-slate-500">Fields marked <span class="text-rose-500">*</span> are required.</p>
        </div>
    </x-slot:header>

    @include('gym.fitness-center.partials.errors')

    <form method="POST" action="{{ $program ? route('gym.classes.programs.update', $program) : route('gym.classes.programs.store') }}" class="flex flex-col gap-6" autocomplete="off" novalidate>
        @csrf
        @if ($program)
            @method('PUT')
        @endif

        <x-form.section title="Basic Information" description="An online program members join through the meeting link." icon="clock">
            <x-form.select name="branch_id" label="Branch" :options="$branches->pluck('name', 'id')->all()" :value="$values['branch_id'] ?? null" required />
            <x-form.input name="name" label="Program Name" :value="$values['name'] ?? null" placeholder="Morning Yoga Live" maxlength="200" required />
            <x-form.input name="meeting_link" label="Meeting Link" type="url" :value="$values['meeting_link'] ?? null" placeholder="https://meet.example.com/abc" maxlength="2048" required />
            <x-form.select name="program_type" label="Program Type" :options="ClassOptions::PROGRAM_TYPES" :value="$values['program_type'] ?? 'all'" hint="Which clients can join this program." required />
        </x-form.section>

        <x-form.section title="Assign a Trainer" description="The trainers who conduct this program." icon="dumbbell">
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

        <x-form.section title="Service" description="The services this program belongs to." icon="heart">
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

        <x-form.section title="Working Days" description="The days the program runs." icon="calendar">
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

        <x-form.section title="Timing" description="The program time slot and who it is for." icon="clock">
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
            <a href="{{ route('gym.classes.programs.index') }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 sm:mr-auto">Back</a>
            @if ($program)
                <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">Save changes</button>
            @else
                <button type="submit" name="action" value="save" class="inline-flex items-center justify-center rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-2 text-sm font-medium text-indigo-700 hover:bg-indigo-100">Save</button>
                <button type="submit" name="action" value="save_and_close" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">Save &amp; Close</button>
            @endif
        </div>
    </form>
</x-layouts.admin>
