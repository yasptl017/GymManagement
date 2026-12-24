@php
    use App\Support\EnquiryOptions;
    use App\Support\StaffOptions;
    use App\Support\TrainerOptions;

    $isEdit = $member !== null;
    $title = $isEdit ? 'Edit Staff Account' : 'Add Staff Account';
    $value = fn (string $key): mixed => old($key, data_get($values, $key));
    $isYes = fn (string $key): bool => filter_var($value($key) ?? false, FILTER_VALIDATE_BOOLEAN);
    $selectedBranches = array_map('intval', (array) $value('branch_ids'));
    $chipClass = 'flex cursor-pointer items-center gap-2 rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700 has-checked:border-indigo-500 has-checked:bg-indigo-50 has-checked:text-indigo-700';
    $timeClass = 'w-full min-w-24 rounded-lg border bg-white px-2 py-1.5 text-sm text-slate-900 focus:ring-2 focus:outline-none';
@endphp

<x-layouts.admin :title="$title" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('gym.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <a href="{{ route('gym.staff.index') }}" class="hover:text-slate-700">Staff List</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                @if ($isEdit)
                    <a href="{{ route('gym.staff.show', $member) }}" class="hover:text-slate-700">{{ $member->name }}</a>
                    <x-admin.icon name="chevron-right" class="size-3" />
                    <span class="text-slate-700">Edit</span>
                @else
                    <span class="text-slate-700">Add</span>
                @endif
            </nav>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">{{ $title }}</h1>
            <p class="mt-1 text-sm text-slate-500">
                {{ $isEdit ? $member->name.' · '.$profile->code : 'The email and password let the staff member sign in to this admin panel.' }}
                Fields marked <span class="text-rose-500">*</span> are required.
            </p>
        </div>
    </x-slot:header>

    @if ($errors->any())
        <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700" role="alert">
            Please fix the {{ $errors->count() }} highlighted {{ Str::plural('field', $errors->count()) }} below.
        </div>
    @endif

    <form method="POST" action="{{ $isEdit ? route('gym.staff.update', $member) : route('gym.staff.store') }}" enctype="multipart/form-data" class="flex flex-col gap-6" autocomplete="off" novalidate>
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        {{-- Basic information --}}
        <x-form.section title="Staff Account Basic Information" description="The staff member's name, login and contact details." icon="user">
            <x-form.input name="first_name" label="Staff First Name" :value="$values['first_name'] ?? null" placeholder="First name" maxlength="100" autocomplete="off" required />
            <x-form.input name="last_name" label="Staff Last Name" :value="$values['last_name'] ?? null" placeholder="Last name" maxlength="100" autocomplete="off" required />
            <x-form.input name="email" label="Staff Email" type="email" :value="$values['email'] ?? null" placeholder="e.g. abc@gmail.com" maxlength="255" autocomplete="off" required />

            <x-form.field name="password" :label="$isEdit ? 'New Password' : 'Staff Password'" :required="! $isEdit" :hint="$isEdit ? 'Leave blank to keep the current password.' : 'At least 8 characters.'">
                <x-form.control name="password" type="password" minlength="8" placeholder="********" autocomplete="new-password" />
            </x-form.field>

            <x-form.field name="mobile" label="Mobile Number" required hint="Remove spaces from the mobile number.">
                <div class="flex gap-2">
                    <x-form.control name="country_code" :value="$values['country_code'] ?? null" maxlength="5" class="w-20 shrink-0 text-center" aria-label="Country code" />
                    <x-form.control name="mobile" :value="$values['mobile'] ?? null" type="tel" inputmode="numeric" maxlength="10" placeholder="e.g. 9876543210" data-digits-only required />
                </div>
                <x-form.error name="country_code" />
            </x-form.field>

            <x-form.input name="emergency_phone" label="Emergency Contact Number" type="tel" :value="$values['emergency_phone'] ?? null" placeholder="e.g. 919876543210" maxlength="25" />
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

            @include('gym.membership-plans.partials.yes-no', ['name' => 'allow_discounting', 'label' => 'Allow Discounting'])
            @include('gym.membership-plans.partials.yes-no', ['name' => 'only_his_clients', 'label' => 'Can see only his clients'])
            @include('gym.membership-plans.partials.yes-no', ['name' => 'auto_allocate_leads', 'label' => 'Auto Allocate Leads'])
        </x-form.section>

        {{-- Employee type and designation --}}
        <x-form.section title="Employee Type" description="The role decides what the staff member can open; set each role's access under Staff Access Control." icon="shield">
            @foreach (['employee_type' => ['Employee Type', StaffOptions::EMPLOYEE_TYPES, true], 'designation' => ['Designation', StaffOptions::DESIGNATIONS, false]] as $field => [$legend, $options, $isRequired])
                <fieldset class="flex flex-col gap-1.5 sm:col-span-2 xl:col-span-3">
                    <legend class="mb-1.5 text-sm font-medium text-slate-700">{{ $legend }}@if ($isRequired) <span class="text-rose-500" aria-hidden="true">*</span>@endif</legend>
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                        @foreach ($options as $optionValue => $optionLabel)
                            <label class="{{ $chipClass }}">
                                <input type="radio" name="{{ $field }}" value="{{ $optionValue }}" @checked($value($field) === $optionValue) class="accent-indigo-600">
                                {{ $optionLabel }}
                            </label>
                        @endforeach
                    </div>
                    <x-form.error :name="$field" />
                </fieldset>
            @endforeach
        </x-form.section>

        {{-- Allowed fitness centers --}}
        <x-form.section title="Allowed Fitness Centers" description="Select the Fitness Centers you want to give access to." icon="building">
            <fieldset class="flex flex-col gap-1.5 sm:col-span-2 xl:col-span-3">
                <legend class="mb-1.5 text-sm font-medium text-slate-700">Fitness Centers <span class="text-rose-500" aria-hidden="true">*</span></legend>
                <div class="flex flex-wrap gap-2">
                    @foreach ($branches as $branch)
                        <label class="{{ $chipClass }}">
                            <input type="checkbox" name="branch_ids[]" value="{{ $branch->id }}" @checked(in_array($branch->id, $selectedBranches, true)) class="size-4 rounded accent-indigo-600">
                            {{ $branch->name }}
                        </label>
                    @endforeach
                </div>
                <x-form.error name="branch_ids" />
                <x-form.error name="branch_ids.*" />
            </fieldset>
        </x-form.section>

        {{-- Working days --}}
        <x-form.section title="Working Days" description="Select your staff's working days. Leave a shift empty if they do not work it." icon="calendar">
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

        {{-- Profile picture --}}
        <x-form.section title="Staff Profile Picture" description="Staff's profile picture will be shown in your application when he/she checks into your fitness studio." icon="user">
            <div class="flex items-center gap-4 sm:col-span-2 xl:col-span-3">
                @if ($isEdit)
                    @include('gym.staff.partials.avatar', ['size' => 'size-16 text-lg'])
                @endif
                <x-form.field name="photo" :label="$isEdit ? 'Change Profile Picture' : 'Staff Profile Picture'" hint="JPG, PNG or WebP, up to 2 MB." class="flex-1">
                    <input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp" class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-3 file:py-2 file:text-sm file:font-medium file:text-indigo-700 hover:file:bg-indigo-100">
                </x-form.field>
            </div>
        </x-form.section>

        {{-- Payroll --}}
        <x-form.section title="Staff Payroll" description="Enter Staff's Payroll details." icon="credit-card">
            <x-form.input name="basic_pay" label="Basic Pay/Salary" type="number" min="0" step="0.01" :value="$values['basic_pay'] ?? null" placeholder="e.g. 15000" />
            <x-form.select name="pay_period" label="Paid" :options="['month' => 'Per Month', 'week' => 'Per Week', 'day' => 'Per Day']" :value="$values['pay_period'] ?? 'month'" :placeholder="null" required />
            <x-form.input name="late_penalty" label="Late Penalty (Per Day)" type="number" min="0" step="0.01" :value="$values['late_penalty'] ?? null" />
            <label class="flex items-center gap-2 text-sm text-slate-700 sm:col-span-2 xl:col-span-3">
                <input type="checkbox" name="deduct_absent" value="1" @checked(filter_var($value('deduct_absent') ?? false, FILTER_VALIDATE_BOOLEAN)) class="size-4 rounded accent-indigo-600">
                Deduct Salary for Absent
            </label>
        </x-form.section>

        {{-- Address --}}
        <x-form.section title="Account Address" description="Account's exact address will help us pin point the location on the Map." icon="building">
            <x-form.input name="street1" label="Address Line 1" :value="$values['street1'] ?? null" placeholder="Flat No., Building name" maxlength="200" />
            <x-form.input name="street2" label="Address Line 2" :value="$values['street2'] ?? null" placeholder="Street, Area" maxlength="200" />
            <x-form.input name="city" label="City" :value="$values['city'] ?? null" maxlength="100" />
            <x-form.input name="state" label="State" :value="$values['state'] ?? null" maxlength="100" />
            <x-form.input name="country" label="Country" :value="$values['country'] ?? null" maxlength="100" />
            <x-form.input name="pincode" label="Pincode" :value="$values['pincode'] ?? null" inputmode="numeric" maxlength="10" data-digits-only />
        </x-form.section>

        {{-- Actions --}}
        <div class="sticky bottom-0 z-10 -mx-4 flex flex-col-reverse gap-2 border-t border-slate-200 bg-white/95 px-4 py-3 backdrop-blur sm:-mx-6 sm:flex-row sm:items-center sm:px-6">
            <a href="{{ $isEdit ? route('gym.staff.show', $member) : route('gym.staff.index') }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 sm:mr-auto">Back</a>
            @if ($isEdit)
                <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">Save changes</button>
            @else
                <button type="submit" name="action" value="save" class="inline-flex items-center justify-center rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-2 text-sm font-medium text-indigo-700 hover:bg-indigo-100">Save</button>
                <button type="submit" name="action" value="save_and_close" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">Save &amp; Close</button>
            @endif
        </div>
    </form>
</x-layouts.admin>
