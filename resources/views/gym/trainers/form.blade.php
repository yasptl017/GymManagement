@php
    use App\Support\EnquiryOptions;
    use App\Support\TrainerOptions;

    $isEdit = $trainer !== null;
    $title = $isEdit ? 'Edit Trainer' : 'Add Trainer';
    $value = fn (string $key): mixed => old($key, data_get($values, $key));
    $isYes = fn (string $key): bool => filter_var($value($key) ?? false, FILTER_VALIDATE_BOOLEAN);
    $selectedCategories = (array) $value('categories');
    $chipClass = 'flex cursor-pointer items-center gap-2 rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700 has-checked:border-indigo-500 has-checked:bg-indigo-50 has-checked:text-indigo-700';
    $timeClass = 'w-full min-w-24 rounded-lg border bg-white px-2 py-1.5 text-sm text-slate-900 focus:ring-2 focus:outline-none';
@endphp

<x-layouts.admin :title="$title" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('gym.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <a href="{{ route('gym.trainers.index') }}" class="hover:text-slate-700">My Trainers</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                @if ($isEdit)
                    <a href="{{ route('gym.trainers.show', $trainer) }}" class="hover:text-slate-700">{{ $trainer->name }}</a>
                    <x-admin.icon name="chevron-right" class="size-3" />
                    <span class="text-slate-700">Edit</span>
                @else
                    <span class="text-slate-700">Add</span>
                @endif
            </nav>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">{{ $title }}</h1>
            <p class="mt-1 text-sm text-slate-500">
                {{ $isEdit ? $trainer->name.' · '.$profile->code : 'The email and password let the trainer sign in to the Coach App.' }}
                Fields marked <span class="text-rose-500">*</span> are required.
            </p>
        </div>
    </x-slot:header>

    @if ($errors->any())
        <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700" role="alert">
            Please fix the {{ $errors->count() }} highlighted {{ Str::plural('field', $errors->count()) }} below.
        </div>
    @endif

    <form method="POST" action="{{ $isEdit ? route('gym.trainers.update', $trainer) : route('gym.trainers.store') }}" enctype="multipart/form-data" class="flex flex-col gap-6" autocomplete="off" novalidate>
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        {{-- Basic information --}}
        <x-form.section title="Basic Information" description="The trainer's name, login and contact details." icon="user">
            @if ($branches->count() > 1)
                <x-form.select name="branch_id" label="Branch" :options="$branches->pluck('name', 'id')->all()" :value="$values['branch_id'] ?? null" placeholder="Select a branch" required />
            @endif

            <x-form.input name="first_name" label="Trainer First Name" :value="$values['first_name'] ?? null" placeholder="First name" maxlength="100" autocomplete="off" required />
            <x-form.input name="last_name" label="Trainer Last Name" :value="$values['last_name'] ?? null" placeholder="Last name" maxlength="100" autocomplete="off" required />
            <x-form.input name="email" label="Trainer Email" type="email" :value="$values['email'] ?? null" placeholder="e.g. abc@gmail.com" maxlength="255" autocomplete="off" required />

            <x-form.field name="password" :label="$isEdit ? 'New Password' : 'Trainer Password'" :required="! $isEdit" :hint="$isEdit ? 'Leave blank to keep the current password.' : 'At least 8 characters.'">
                <x-form.control name="password" type="password" minlength="8" placeholder="********" autocomplete="new-password" />
            </x-form.field>

            <x-form.field name="mobile" label="Mobile Number" required>
                <div class="flex gap-2">
                    <x-form.control name="country_code" :value="$values['country_code'] ?? null" maxlength="5" class="w-20 shrink-0 text-center" aria-label="Country code" />
                    <x-form.control name="mobile" :value="$values['mobile'] ?? null" type="tel" inputmode="numeric" maxlength="10" placeholder="e.g. 9876543210" data-digits-only required />
                </div>
                <x-form.error name="country_code" />
            </x-form.field>

            <x-form.input name="emergency_phone" label="Emergency Contact Number" type="tel" :value="$values['emergency_phone'] ?? null" placeholder="e.g. 919876543210" maxlength="20" />
            <x-form.input name="date_of_birth" label="Date of Birth" type="date" :value="$values['date_of_birth'] ?? null" :max="today()->subDay()->toDateString()" required />

            <fieldset class="flex flex-col gap-1.5">
                <legend class="mb-1.5 text-sm font-medium text-slate-700">Gender <span class="text-rose-500" aria-hidden="true">*</span></legend>
                <div class="flex flex-wrap gap-2">
                    @foreach (EnquiryOptions::for('gender') as $optionValue => $optionLabel)
                        <label class="{{ $chipClass }}">
                            <input type="radio" name="gender" value="{{ $optionValue }}" @checked($value('gender') === $optionValue) class="accent-indigo-600">
                            {{ $optionLabel }}
                        </label>
                    @endforeach
                </div>
                <x-form.error name="gender" />
            </fieldset>

            <x-form.input name="experience_years" label="Trainer Experience (Years)" type="number" min="0" max="60" step="0.5" :value="$values['experience_years'] ?? null" placeholder="e.g. 4" />
            <x-form.input name="client_limit" label="Trainer Client Limit" type="number" min="0" max="9999" :value="$values['client_limit'] ?? null" hint="Most personal clients the trainer can take." data-digits-only />
            <x-form.select name="service_type" label="Trainer Service Type" :options="TrainerOptions::for('service_type')" :value="$values['service_type'] ?? null" :placeholder="null" />

            @include('gym.membership-plans.partials.yes-no', ['name' => 'show_in_app', 'label' => 'Show Trainer in App'])
        </x-form.section>

        {{-- Employee type --}}
        <x-form.section title="Employee Type" description="The trainer's role at your gym." icon="shield">
            <fieldset class="flex flex-col gap-1.5 sm:col-span-2 xl:col-span-3">
                <legend class="sr-only">Employee Type</legend>
                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                    @foreach (TrainerOptions::for('employee_type') as $optionValue => $optionLabel)
                        <label class="{{ $chipClass }}">
                            <input type="radio" name="employee_type" value="{{ $optionValue }}" @checked($value('employee_type') === $optionValue) class="accent-indigo-600">
                            {{ $optionLabel }}
                        </label>
                    @endforeach
                </div>
                <x-form.error name="employee_type" />
            </fieldset>
        </x-form.section>

        {{-- Working days --}}
        <x-form.section title="Working Days" description="Select your trainer's working days. Leave a shift empty if the trainer does not work it." icon="calendar">
            <div class="-mx-5 overflow-x-auto sm:col-span-2 xl:col-span-3">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-medium tracking-wide text-slate-500 uppercase">
                        <tr>
                            <th scope="col" class="px-5 py-2">Day</th>
                            @for ($shift = 1; $shift <= TrainerOptions::SHIFTS_PER_DAY; $shift++)
                                <th scope="col" colspan="2" class="border-l border-slate-200 px-3 py-2">Shift {{ $shift }} <span class="font-normal normal-case">From – To</span></th>
                            @endfor
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach (TrainerOptions::for('day') as $day => $dayLabel)
                            <tr>
                                <th scope="row" class="px-5 py-2 font-medium text-slate-700">{{ $dayLabel }}</th>
                                @for ($index = 0; $index < TrainerOptions::SHIFTS_PER_DAY; $index++)
                                    @foreach (['from', 'to'] as $edge)
                                        @php($key = "shifts.{$day}.{$index}.{$edge}")
                                        <td @class(['px-1.5 py-2', 'border-l border-slate-200 pl-3' => $edge === 'from'])>
                                            <label for="shift-{{ $day }}-{{ $index }}-{{ $edge }}" class="sr-only">{{ $dayLabel }} shift {{ $index + 1 }} {{ $edge }}</label>
                                            <input
                                                id="shift-{{ $day }}-{{ $index }}-{{ $edge }}"
                                                type="time"
                                                name="shifts[{{ $day }}][{{ $index }}][{{ $edge }}]"
                                                value="{{ $value($key) }}"
                                                @if ($errors->has($key)) aria-invalid="true" @endif
                                                @class([$timeClass, 'border-rose-300 focus:border-rose-500 focus:ring-rose-500/20' => $errors->has($key), 'border-slate-300 focus:border-indigo-500 focus:ring-indigo-500/20' => ! $errors->has($key)])
                                            >
                                        </td>
                                    @endforeach
                                @endfor
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($errors->has('shifts*'))
                <ul class="flex flex-col gap-1 sm:col-span-2 xl:col-span-3">
                    @foreach ($errors->get('shifts*') as $messages)
                        @foreach ($messages as $message)
                            <li class="text-xs text-rose-600">{{ $message }}</li>
                        @endforeach
                    @endforeach
                </ul>
            @endif
        </x-form.section>

        {{-- Trainer services --}}
        <x-form.section title="Trainer Services" description="Select the categories the trainer trains in." icon="dumbbell">
            <fieldset class="flex flex-col gap-1.5 sm:col-span-2 xl:col-span-3">
                <legend class="mb-1.5 text-sm font-medium text-slate-700">Category <span class="text-rose-500" aria-hidden="true">*</span></legend>
                <div class="flex flex-wrap gap-2">
                    @foreach (\App\Support\MembershipPlanOptions::offered() as $optionValue => $optionLabel)
                        <label class="{{ $chipClass }}">
                            <input type="checkbox" name="categories[]" value="{{ $optionValue }}" @checked(in_array($optionValue, $selectedCategories, true)) class="size-4 rounded accent-indigo-600">
                            {{ $optionLabel }}
                        </label>
                    @endforeach
                </div>
                <x-form.error name="categories" />
                <x-form.error name="categories.*" />
            </fieldset>
        </x-form.section>

        {{-- Profile picture --}}
        <x-form.section title="Trainer Profile Picture" description="Shown in your application when the trainer checks into your fitness studio." icon="user">
            <div class="flex items-center gap-4 sm:col-span-2 xl:col-span-3">
                @if ($isEdit)
                    @include('gym.trainers.partials.avatar', ['size' => 'size-16 text-lg'])
                @endif
                <x-form.field name="photo" :label="$isEdit ? 'Change Profile Picture' : 'Trainer Profile Picture'" hint="JPG, PNG or WebP, up to 2 MB." class="flex-1">
                    <input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp" class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-3 file:py-2 file:text-sm file:font-medium file:text-indigo-700 hover:file:bg-indigo-100">
                </x-form.field>
            </div>
        </x-form.section>

        {{-- Coach App settings --}}
        <x-form.section title="Trainer Coach App Settings" description="What the trainer can do in the Coach App. Turning on a Create or Assign setting also turns on the matching View setting." icon="phone">
            @foreach (TrainerOptions::APP_PERMISSIONS as $permission => $setting)
                @php($isOn = $isYes("permissions.{$permission}"))
                <fieldset class="flex flex-col gap-1.5">
                    <legend class="mb-1.5 text-sm font-medium text-slate-700">{{ $setting['label'] }}</legend>
                    <div class="flex flex-wrap gap-2">
                        @foreach (['1' => 'Yes', '0' => 'No'] as $optionValue => $optionLabel)
                            <label class="{{ $chipClass }}">
                                <input
                                    type="radio"
                                    name="permissions[{{ $permission }}]"
                                    value="{{ $optionValue }}"
                                    @checked($isOn === ((string) $optionValue === '1'))
                                    @if ((string) $optionValue === '1' && isset(TrainerOptions::PERMISSION_IMPLIES[$permission])) data-implies="permissions[{{ TrainerOptions::PERMISSION_IMPLIES[$permission] }}]" @endif
                                    class="accent-indigo-600"
                                >
                                {{ $optionLabel }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach
        </x-form.section>

        {{-- Address --}}
        <x-form.section title="Trainer Address" description="The trainer's exact address helps pin point the location on the map." icon="building">
            <x-form.input name="street1" label="Address Line 1" :value="$values['street1'] ?? null" placeholder="Flat No., Building name" maxlength="200" />
            <x-form.input name="street2" label="Address Line 2" :value="$values['street2'] ?? null" placeholder="Street, Area" maxlength="200" />
            <x-form.input name="city" label="City" :value="$values['city'] ?? null" maxlength="100" />
            <x-form.input name="state" label="State" :value="$values['state'] ?? null" maxlength="100" />
            <x-form.input name="country" label="Country" :value="$values['country'] ?? null" maxlength="100" />
            <x-form.input name="pincode" label="Pincode" :value="$values['pincode'] ?? null" inputmode="numeric" maxlength="10" data-digits-only />
        </x-form.section>

        {{-- Actions --}}
        <div class="sticky bottom-0 z-10 -mx-4 flex flex-col-reverse gap-2 border-t border-slate-200 bg-white/95 px-4 py-3 backdrop-blur sm:-mx-6 sm:flex-row sm:items-center sm:px-6">
            <a href="{{ $isEdit ? route('gym.trainers.show', $trainer) : route('gym.trainers.index') }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 sm:mr-auto">Back</a>
            @if ($isEdit)
                <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">Save changes</button>
            @else
                <button type="submit" name="action" value="save" class="inline-flex items-center justify-center rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-2 text-sm font-medium text-indigo-700 hover:bg-indigo-100">Save</button>
                <button type="submit" name="action" value="save_and_close" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">Save &amp; Close</button>
            @endif
        </div>
    </form>
</x-layouts.admin>
