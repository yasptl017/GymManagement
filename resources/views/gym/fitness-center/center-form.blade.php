@php
    $steps = \App\Support\FitnessCenterOptions::CENTER_STEPS;
    $title = $branch->exists ? 'Edit Fitness Center' : 'Add Fitness Center';
    $profile = $branch->profile ?? [];
    $value = fn (string $key, mixed $default = null): mixed => old($key, $profile[$key] ?? $default);
    $listValue = fn (string $key): array => (array) old($key, is_array($profile[$key] ?? null) ? $profile[$key] : []);
    $checkboxClass = 'size-4 rounded accent-indigo-600';
@endphp
<x-layouts.admin :title="$title" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 text-xs text-slate-500" aria-label="Breadcrumb"><a href="{{ route('gym.dashboard') }}">Dashboard</a> / <a href="{{ route('gym.fitness-center.centers.index') }}">Fitness Center</a></nav>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">{{ $title }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $branch->exists ? $branch->name : 'Start with the basic information, then add the address, timings and billing details.' }}</p>
        </div>
    </x-slot:header>

    <ol class="grid grid-cols-2 gap-2 lg:grid-cols-4" aria-label="Steps">
        @foreach ($steps as $number => $label)
            @php($stepClasses = $number === $step ? 'border-indigo-500 bg-indigo-50 text-indigo-700' : 'border-slate-200 bg-white text-slate-600')
            <li>
                @if ($branch->exists)
                    <a href="{{ route('gym.fitness-center.centers.edit', ['center' => $branch, 'step' => $number]) }}" @if ($number === $step) aria-current="step" @endif class="flex items-center gap-3 rounded-xl border px-4 py-3 text-sm font-medium {{ $stepClasses }} hover:border-indigo-300">
                        <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-white text-xs font-semibold ring-1 ring-current">{{ $number }}</span>{{ $label }}
                    </a>
                @else
                    <span @if ($number === $step) aria-current="step" @endif class="flex items-center gap-3 rounded-xl border px-4 py-3 text-sm font-medium {{ $stepClasses }}">
                        <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-white text-xs font-semibold ring-1 ring-current">{{ $number }}</span>{{ $label }}
                    </span>
                @endif
            </li>
        @endforeach
    </ol>

    @include('gym.fitness-center.partials.errors')

    <form method="POST" action="{{ $branch->exists ? route('gym.fitness-center.centers.update', $branch) : route('gym.fitness-center.centers.store') }}" class="flex flex-col gap-6">
        @csrf
        @if ($branch->exists)
            @method('PUT')
        @endif
        <input type="hidden" name="step" value="{{ $step }}">

        @if ($step === 1)
            <x-form.section title="Basic Information" description="Your fitness center's public details." icon="building">
                <x-form.input name="name" label="Fitness Center Name" :value="$branch->name" maxlength="200" required />
                <x-form.input name="tagline" label="Tag Line" :value="$value('tagline')" maxlength="200" />
                <x-form.textarea name="description" label="Description" :value="$value('description')" class="sm:col-span-2 xl:col-span-3" />
                @foreach (['categories' => ['Fitness Center Category', \App\Support\FitnessCenterOptions::CATEGORIES, true], 'custom_categories' => ['Custom Categories', \App\Support\FitnessCenterOptions::CUSTOM_CATEGORIES, false], 'facilities' => ['Facilities', \App\Support\FitnessCenterOptions::FACILITIES, true]] as $group => [$legend, $options, $isRequired])
                    @php($field = $group === 'custom_categories' ? 'categories' : $group)
                    <fieldset class="sm:col-span-2 xl:col-span-3">
                        <legend class="mb-2 text-sm font-medium text-slate-700">{{ $legend }}@if ($isRequired)<span class="text-rose-500" aria-hidden="true"> *</span>@endif</legend>
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-4">
                            @foreach ($options as $option)
                                <label class="flex items-center gap-2 text-sm text-slate-700"><input type="checkbox" name="{{ $field }}[]" value="{{ $option }}" @checked(in_array($option, $listValue($field), true)) class="{{ $checkboxClass }}">{{ $option }}</label>
                            @endforeach
                        </div>
                        @if ($group !== 'custom_categories')
                            <x-form.error :name="$field" />
                        @endif
                    </fieldset>
                @endforeach
                <x-form.input name="capacity" label="Capacity" type="number" min="1" max="100000" :value="$value('capacity')" hint="Number of members that can be accommodated at a time." required />
                <x-form.input name="email" label="Email" type="email" :value="$value('email')" maxlength="255" required />
                <x-form.input name="phone" label="Mobile" :value="$branch->phone" maxlength="32" required />
                <x-form.input name="landline" label="Toll Free / Landline" :value="$value('landline')" maxlength="32" />
            </x-form.section>

            @unless ($branch->exists)
                <x-form.section title="Branch Login (Optional)" description="Leave all boxes unticked to manage this branch with your own login, like your other branches." icon="users">
                    <div class="rounded-lg border border-indigo-100 bg-indigo-50 p-4 text-sm text-slate-700 sm:col-span-2 xl:col-span-3">
                        <p class="font-semibold text-slate-900">How this works</p>
                        <ol class="mt-2 list-decimal space-y-1 pl-5">
                            <li><span class="font-medium">Tick box 1</span> and a <span class="font-medium">new login (email + password) is created</span> for this branch when you save. That login opens this branch only.</li>
                            <li><span class="font-medium">Tick box 2 as well</span> to <span class="font-medium">hide the data</span>: you will not see this branch's members, payments, staff or settings, and the branch will not see yours. Only the branch name and login email stay on your list.</li>
                            <li><span class="font-medium">Tick box 3 instead of 2</span> to keep seeing the data with your login, but <span class="font-medium">ask for the branch email and password</span> whenever someone switches to or from this branch.</li>
                        </ol>
                        <p class="mt-2 text-slate-500">Hidden data (box 2) cannot be switched off later, so use it only for a branch that should run on its own. Boxes 2 and 3 work only with box 1.</p>
                    </div>
                    <div class="flex flex-col gap-3 sm:col-span-2 xl:col-span-3">
                        <label class="flex items-start gap-2 text-sm text-slate-700">
                            <input type="checkbox" name="separate_login" value="1" @checked(old('separate_login')) class="{{ $checkboxClass }} mt-0.5">
                            <span><span class="font-medium">1. Create a separate login for this branch</span><span class="block text-slate-500">A new account with the email and password below. It can do everything at this branch and sees no other branch.</span></span>
                        </label>
                        <x-form.error name="separate_login" />
                        <div data-show-if="separate_login" @class(['flex flex-col gap-3 pl-6', 'hidden' => ! old('separate_login')])>
                            <label class="flex items-start gap-2 text-sm text-slate-700">
                                <input type="checkbox" name="private_data" value="1" @checked(old('private_data')) class="{{ $checkboxClass }} mt-0.5">
                                <span><span class="font-medium">2. Keep this branch's data hidden (private branch)</span><span class="block text-slate-500">The branch runs as a separate gym. Neither side can see the other's members, accounts, staff or settings. Plans, services and messaging are set up again inside the branch. Switching always asks for the login.</span></span>
                            </label>
                            <label class="flex items-start gap-2 text-sm text-slate-700">
                                <input type="checkbox" name="login_on_switch" value="1" @checked(old('login_on_switch')) class="{{ $checkboxClass }} mt-0.5">
                                <span><span class="font-medium">3. Ask for the branch login when switching</span><span class="block text-slate-500">Choosing this branch in the branch switcher signs you out and opens the login page with the branch email filled in. The branch login is signed out the same way when it switches back.</span></span>
                            </label>
                        </div>
                    </div>
                    <div data-show-if="separate_login" @class(['grid grid-cols-1 gap-x-5 gap-y-4 sm:col-span-2 sm:grid-cols-2 xl:col-span-3 xl:grid-cols-3', 'hidden' => ! old('separate_login')])>
                        <x-form.input name="login_name" label="Login Name" maxlength="255" hint="The person who will use it, e.g. the branch manager." />
                        <x-form.input name="login_email" label="Login Email" type="email" maxlength="255" autocomplete="off" hint="Used to sign in. It cannot be an email that already has an account." />
                        <x-form.input name="login_password" label="Login Password" type="password" minlength="8" maxlength="255" autocomplete="new-password" hint="At least 8 characters." />
                        <x-form.input name="login_password_confirmation" label="Confirm Password" type="password" minlength="8" maxlength="255" autocomplete="new-password" />
                    </div>
                </x-form.section>
            @endunless
        @elseif ($step === 2)
            <x-form.section title="Address & Location" description="Where members can find this fitness center." icon="building">
                <x-form.input name="address_line1" label="Address line 1" :value="$value('address_line1')" placeholder="Room No. e.g. B-11, Building Name" maxlength="255" required />
                <x-form.input name="address_line2" label="Address line 2" :value="$value('address_line2')" placeholder="Street, Area" maxlength="255" required />
                <x-form.input name="locality" label="Locality" :value="$value('locality')" placeholder="E.g. Tilak nagar" maxlength="255" required />
                <x-form.input name="landmark" label="Landmark" :value="$value('landmark')" maxlength="255" />
                <x-form.input name="city" label="City" :value="$branch->city" maxlength="200" required />
                <x-form.input name="state" label="State" :value="$value('state')" maxlength="100" required />
                <x-form.input name="country" label="Country" :value="$value('country', 'India')" maxlength="100" required />
                <x-form.input name="pincode" label="Pincode" :value="$value('pincode')" maxlength="20" required />
            </x-form.section>
        @elseif ($step === 3)
            @php($sessions = old('sessions', $profile['sessions'] ?? []))
            <x-form.section title="Timings & Holiday" description="Working days and up to three sessions a day." icon="clock">
                <fieldset class="sm:col-span-2 xl:col-span-3">
                    <legend class="mb-2 text-sm font-medium text-slate-700">Working Days<span class="text-rose-500" aria-hidden="true"> *</span></legend>
                    <div class="flex flex-wrap gap-4">
                        @foreach (\App\Support\FitnessCenterOptions::DAYS as $day)
                            <label class="flex items-center gap-2 text-sm text-slate-700"><input type="checkbox" name="working_days[]" value="{{ $day }}" @checked(in_array($day, $listValue('working_days'), true)) class="{{ $checkboxClass }}">{{ $day }}</label>
                        @endforeach
                    </div>
                    <x-form.error name="working_days" />
                </fieldset>
                @foreach (range(1, \App\Support\FitnessCenterOptions::SESSIONS) as $number)
                    @php($session = $sessions[$number] ?? [])
                    <fieldset class="grid grid-cols-1 gap-4 rounded-lg border border-slate-200 p-4 sm:col-span-2 sm:grid-cols-3 xl:col-span-3">
                        <legend class="px-1 text-sm font-semibold text-slate-800">Session {{ $number }}@if ($number === 1)<span class="text-rose-500" aria-hidden="true"> *</span>@endif</legend>
                        <x-form.field :name="'sessions.'.$number.'.from'" label="From" :for="'session-'.$number.'-from'" :required="$number === 1">
                            <input id="session-{{ $number }}-from" type="time" name="sessions[{{ $number }}][from]" value="{{ $session['from'] ?? '' }}" @required($number === 1) class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
                        </x-form.field>
                        <x-form.field :name="'sessions.'.$number.'.to'" label="To" :for="'session-'.$number.'-to'" :required="$number === 1">
                            <input id="session-{{ $number }}-to" type="time" name="sessions[{{ $number }}][to]" value="{{ $session['to'] ?? '' }}" @required($number === 1) class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
                        </x-form.field>
                        <fieldset>
                            <legend class="mb-2 text-sm font-medium text-slate-700">For</legend>
                            <div class="flex flex-wrap gap-4 pt-1">
                                @foreach (\App\Support\FitnessCenterOptions::SESSION_GENDERS as $gender => $genderLabel)
                                    <label class="flex items-center gap-2 text-sm text-slate-700"><input type="radio" name="sessions[{{ $number }}][gender]" value="{{ $gender }}" @checked(($session['gender'] ?? 'unisex') === $gender) class="accent-indigo-600">{{ $genderLabel }}</label>
                                @endforeach
                            </div>
                        </fieldset>
                    </fieldset>
                @endforeach
            </x-form.section>
        @else
            @php($centerAddress = collect([$profile['address_line1'] ?? null, $profile['address_line2'] ?? null, $profile['locality'] ?? null, $branch->city, $profile['state'] ?? null, $profile['pincode'] ?? null, $profile['country'] ?? null])->filter()->implode(', '))
            <x-form.section title="Billing Information" description="Company and tax details printed on invoices." icon="document">
                <x-form.field name="center_name" label="Fitness Center Name">
                    <input id="center_name" value="{{ $branch->name }}" readonly class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700">
                </x-form.field>
                <div class="flex flex-col gap-2">
                    <x-form.input name="company_name" label="Company Name" :value="$value('company_name')" maxlength="200" required />
                    <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" data-copy-fields='{"company_name":"center_name"}' class="{{ $checkboxClass }}">Same as Above</label>
                </div>
                <div class="flex flex-col gap-2 sm:col-span-2 xl:col-span-3">
                    <x-form.field name="center_address" label="Fitness Center Address">
                        <textarea id="center_address" rows="2" readonly class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700">{{ $centerAddress }}</textarea>
                    </x-form.field>
                    <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" data-copy-values="{{ json_encode([
                        'billing_address_one' => $profile['address_line1'] ?? '',
                        'billing_address_two' => collect([$profile['address_line2'] ?? null, $profile['locality'] ?? null])->filter()->implode(', '),
                        'billing_city' => $branch->city, 'billing_state' => $profile['state'] ?? '',
                        'billing_pincode' => $profile['pincode'] ?? '', 'billing_country' => $profile['country'] ?? '',
                    ]) }}" class="{{ $checkboxClass }}">Same as Fitness Center</label>
                </div>
                <x-form.input name="billing_address_one" label="Billing Address One" :value="$value('billing_address_one')" maxlength="255" required />
                <x-form.input name="billing_address_two" label="Billing Address Two" :value="$value('billing_address_two')" maxlength="255" required />
                <x-form.input name="billing_city" label="City" :value="$value('billing_city')" maxlength="100" required />
                <x-form.input name="billing_state" label="State" :value="$value('billing_state')" maxlength="100" required />
                <x-form.input name="billing_pincode" label="Pincode" :value="$value('billing_pincode')" maxlength="20" required />
                <x-form.input name="billing_country" label="Country" :value="$value('billing_country', 'India')" maxlength="100" required />
                <x-form.input name="pan" label="Company PAN" :value="$value('pan')" maxlength="20" />
                <fieldset>
                    <legend class="mb-2 text-sm font-medium text-slate-700">GST Registered?<span class="text-rose-500" aria-hidden="true"> *</span></legend>
                    <div class="flex gap-4 pt-1">
                        @foreach (['1' => 'Yes', '0' => 'No'] as $optionValue => $optionLabel)
                            <label class="flex items-center gap-2 text-sm text-slate-700"><input type="radio" name="gst_registered" value="{{ $optionValue }}" @checked((string) (int) $value('gst_registered', false) === (string) $optionValue) class="accent-indigo-600" required>{{ $optionLabel }}</label>
                        @endforeach
                    </div>
                    <x-form.error name="gst_registered" />
                </fieldset>
                <div data-show-if="gst_registered=1" @class(['hidden' => (string) (int) $value('gst_registered', false) !== '1'])>
                    <x-form.input name="gst_number" label="GST Number" :value="$value('gst_number')" maxlength="50" />
                </div>
            </x-form.section>
            <x-form.section title="Bank Information" icon="document">
                <x-form.input name="account_number" label="Account Number" :value="$value('account_number')" maxlength="50" />
                <x-form.input name="account_holder" label="Account Holder Name" :value="$value('account_holder')" maxlength="200" />
                <x-form.input name="ifsc_code" label="IFSC Code" :value="$value('ifsc_code')" maxlength="20" />
                <x-form.input name="bank_name" label="Bank Name" :value="$value('bank_name')" maxlength="200" />
                <x-form.input name="bank_branch" label="Branch Name" :value="$value('bank_branch')" maxlength="200" />
            </x-form.section>
            <x-form.section title="Owner Information" icon="users">
                <x-form.input name="owner_name" label="Owner Name" :value="$value('owner_name')" maxlength="200" required />
                <x-form.input name="owner_email" label="Owner Email" type="email" :value="$value('owner_email')" maxlength="255" required />
                <x-form.input name="owner_mobile" label="Owner Mobile" :value="$value('owner_mobile')" maxlength="32" />
            </x-form.section>
            <x-form.section title="Manager Details" icon="users">
                <label class="flex items-center gap-2 text-sm text-slate-600 sm:col-span-2 xl:col-span-3"><input type="checkbox" data-copy-fields='{"manager_name":"owner_name","manager_email":"owner_email","manager_mobile":"owner_mobile"}' class="{{ $checkboxClass }}">Same as Owner</label>
                <x-form.input name="manager_name" label="Manager Name" :value="$value('manager_name')" maxlength="200" />
                <x-form.input name="manager_email" label="Manager Email" type="email" :value="$value('manager_email')" maxlength="255" />
                <x-form.input name="manager_mobile" label="Manager Mobile" :value="$value('manager_mobile')" maxlength="32" />
            </x-form.section>
            <x-form.section title="Customer Support" icon="users">
                <x-form.input name="support_email" label="Support Email" type="email" :value="$value('support_email')" maxlength="255" required />
                <x-form.input name="support_mobile" label="Support Mobile" :value="$value('support_mobile')" maxlength="32" />
            </x-form.section>
        @endif

        <div class="flex flex-wrap gap-3">
            @if ($step === 1)
                <a href="{{ route('gym.fitness-center.centers.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Cancel</a>
            @else
                <a href="{{ route('gym.fitness-center.centers.edit', ['center' => $branch, 'step' => $step - 1]) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Back</a>
            @endif
            <button type="submit" name="action" value="next" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Save &amp; Next</button>
            <button type="submit" name="action" value="save" class="rounded-lg border border-indigo-600 px-4 py-2 text-sm font-semibold text-indigo-600 hover:bg-indigo-50">Save</button>
        </div>
    </form>
</x-layouts.admin>
