@php
    use App\Http\Requests\Gym\StoreMembershipPlanRequest;
    use App\Support\MembershipPlanOptions;

    $isOn = fn (string $name): bool => filter_var(old($name, $values[$name] ?? false), FILTER_VALIDATE_BOOLEAN);
    $plan ??= null;
    $title = $plan ? 'Edit Membership Plan' : 'Add Membership Plan';
    $selectedCategories = old('categories', $values['categories'] ?? []);
    $selectedTrainers = array_map('intval', old('trainer_ids', $values['trainer_ids'] ?? []));
    $optionalTextFields = ['appointment_type', ...array_keys(StoreMembershipPlanRequest::TEXT_SECTIONS)];
    $showOptionalFields = $errors->hasAny(['app_sequence', 'image', ...$optionalTextFields])
        || collect($optionalTextFields)->contains(fn (string $field): bool => filled(old($field, $values[$field] ?? null)));
    $checkboxClass = 'flex cursor-pointer items-center gap-2 rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700 has-checked:border-indigo-500 has-checked:bg-indigo-50 has-checked:text-indigo-700';
@endphp

<x-layouts.admin :title="$title" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('gym.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <a href="{{ route('gym.membership-plans.index') }}" class="hover:text-slate-700">Membership Plans</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <span class="text-slate-700">{{ $plan?->name ?? 'Add' }}</span>
            </nav>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">{{ $title }}</h1>
            <p class="mt-1 text-sm text-slate-500">Plans are available at all your branches. Fields marked <span class="text-rose-500">*</span> are required.</p>
        </div>
    </x-slot:header>

    @if ($errors->any())
        <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700" role="alert">
            Please fix the {{ $errors->count() }} highlighted {{ Str::plural('field', $errors->count()) }} below.
        </div>
    @endif

    <form method="POST" action="{{ $plan ? route('gym.membership-plans.update', $plan) : route('gym.membership-plans.store') }}" enctype="multipart/form-data" class="flex flex-col gap-6" autocomplete="off" novalidate>
        @csrf
        @if ($plan)
            @method('PUT')
        @endif

        {{-- Basic information --}}
        <x-form.section title="Basic Information" description="Fill in basic information for documentation purpose." icon="user">
            <x-form.input name="name" label="Membership Plan Name" :value="$values['name'] ?? null" placeholder="e.g. Platinum membership" maxlength="200" required class="sm:col-span-2" />
            <x-form.available-at :record="$plan" />
            <x-form.textarea name="description" label="Membership Plan Description" :value="$values['description'] ?? null" rows="4" class="sm:col-span-2 xl:col-span-3" />

            <fieldset class="flex flex-col gap-1.5 sm:col-span-2 xl:col-span-3">
                <legend class="mb-1.5 text-sm font-medium text-slate-700">Membership Category <span class="text-rose-500" aria-hidden="true">*</span></legend>
                <p class="-mt-1 mb-1 text-xs text-slate-500">Select the categories the membership is applicable for.</p>
                <div class="flex flex-wrap gap-2">
                    @foreach (MembershipPlanOptions::offered() as $value => $label)
                        <label class="{{ $checkboxClass }}">
                            <input type="checkbox" name="categories[]" value="{{ $value }}" @checked(in_array($value, $selectedCategories, true)) class="size-4 rounded accent-indigo-600">
                            {{ $label }}
                        </label>
                    @endforeach
                </div>
                <x-form.error name="categories" />
                <x-form.error name="categories.*" />
            </fieldset>

            @include('gym.membership-plans.partials.yes-no', ['name' => 'show_in_app', 'label' => 'Show Membership in App'])
        </x-form.section>

        {{-- Personal training --}}
        <x-form.section title="Assign Trainer" description="Select a trainer only if it's a personal training membership." icon="dumbbell">
            <fieldset class="flex flex-col gap-1.5 sm:col-span-2 xl:col-span-3">
                <legend class="mb-1.5 text-sm font-medium text-slate-700">Trainers</legend>
                @if ($trainers->isEmpty())
                    <p class="text-sm text-slate-500">No trainers are on your team yet.</p>
                @else
                    <div class="flex flex-wrap gap-2">
                        <label class="{{ $checkboxClass }} font-medium">
                            <input type="checkbox" data-check-all="trainer_ids[]" @checked($trainers->count() > 0 && count($selectedTrainers) === $trainers->count()) class="size-4 rounded accent-indigo-600">
                            Select All
                        </label>
                        @foreach ($trainers as $trainer)
                            <label class="{{ $checkboxClass }}">
                                <input type="checkbox" name="trainer_ids[]" value="{{ $trainer->id }}" @checked(in_array($trainer->id, $selectedTrainers, true)) class="size-4 rounded accent-indigo-600">
                                {{ $trainer->name }}
                            </label>
                        @endforeach
                    </div>
                @endif
                <x-form.error name="trainer_ids" />
                <x-form.error name="trainer_ids.*" />
            </fieldset>

            <x-form.input name="session_count" label="Session Count" type="number" min="0" max="9999" :value="$values['session_count']" placeholder="Total Session Count" data-digits-only />
            <label class="flex cursor-pointer items-center gap-2 self-end rounded-lg px-1 py-2 text-sm text-slate-700">
                <input type="checkbox" name="show_unlimited_sessions" value="1" @checked($isOn('show_unlimited_sessions')) class="size-4 rounded border-slate-300 accent-indigo-600">
                Show Unlimited Sessions in App
            </label>
        </x-form.section>

        {{-- Client app configuration --}}
        <x-form.section title="Client App Configuration" description="How the plan behaves in the members' app." icon="phone">
            @include('gym.membership-plans.partials.yes-no', ['name' => 'restrict_buy_in_app', 'label' => 'Restrict Buy Now in App'])

            <div data-show-if="restrict_buy_in_app=0" @class(['flex flex-col gap-2', 'hidden' => $isOn('restrict_buy_in_app')])>
                @include('gym.membership-plans.partials.yes-no', ['name' => 'allow_class_booking_in_app', 'label' => 'Allow Class Booking While Buying in App'])
                <p data-show-if="allow_class_booking_in_app=1" @class(['rounded-lg border border-sky-200 bg-sky-50 px-3 py-2 text-xs text-sky-800', 'hidden' => ! $isOn('allow_class_booking_in_app')])>
                    This works only for plans with 1 session (Session Count 1).
                </p>
            </div>

            @include('gym.membership-plans.partials.yes-no', ['name' => 'disable_messages_and_follow_ups', 'label' => 'Disable WhatsApp Messages & Follow-up'])
        </x-form.section>

        {{-- Terms --}}
        <x-form.section title="Terms & Condition" description="The terms are shown to the customer during payment in the app." icon="document">
            <x-form.textarea name="terms_and_conditions" label="Terms & Condition" rows="4" :value="$values['terms_and_conditions']" required class="sm:col-span-2 xl:col-span-3" />
        </x-form.section>

        {{-- Pricing & duration --}}
        <x-form.section title="Pricing & Duration" description="How long the plan runs and what it costs." icon="credit-card">
            <x-form.field name="tenure" label="Membership Plan Tenure" required>
                <div class="flex gap-2">
                    <x-form.control name="tenure" type="number" :value="$values['tenure'] ?? null" min="1" max="3650" placeholder="e.g. 3" data-digits-only required class="w-24" />
                    <select name="tenure_unit" aria-label="Tenure unit" class="flex-1 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
                        @foreach (MembershipPlanOptions::for('tenure_unit') as $value => $label)
                            <option value="{{ $value }}" @selected(old('tenure_unit', $values['tenure_unit']) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <x-form.error name="tenure_unit" />
            </x-form.field>

            <label data-show-if="tenure_unit=day" @class(['flex cursor-pointer items-center gap-2 self-end rounded-lg px-1 py-2 text-sm text-slate-700', 'hidden' => old('tenure_unit', $values['tenure_unit']) !== 'day'])>
                <input type="checkbox" name="is_one_time" value="1" @checked($isOn('is_one_time')) class="size-4 rounded border-slate-300 accent-indigo-600">
                Is One Time
            </label>

            <x-form.input name="freeze_days" label="Membership Plan Freeze Days" :value="$values['freeze_days'] ?? null" type="number" min="0" max="3650" placeholder="e.g. 3" hint="Days a member can freeze this plan for." data-digits-only />

            <div class="flex flex-col gap-1.5 sm:col-span-2 xl:col-span-3">
                <label class="flex w-fit cursor-pointer items-center gap-2 text-sm font-medium text-slate-700">
                    <input type="checkbox" name="is_free_trial" value="1" @checked($isOn('is_free_trial')) class="size-4 rounded border-slate-300 accent-indigo-600">
                    Free Trial for New Members
                </label>
                <p class="text-xs text-slate-500">New members are automatically assigned this membership for the tenure above.</p>
            </div>

            <div data-show-if="!is_free_trial" @class(['grid grid-cols-1 gap-x-5 gap-y-4 sm:col-span-2 sm:grid-cols-2 xl:col-span-3 xl:grid-cols-3', 'hidden' => $isOn('is_free_trial')])>
                <x-form.input name="price" label="Price (₹)" :value="$values['price'] ?? null" type="number" step="0.01" min="0" placeholder="e.g. 4000" required />
                <x-form.input name="discounted_price" label="Discounted Price (₹)" :value="$values['discounted_price'] ?? null" type="number" step="0.01" min="0" />
                <x-form.field name="total_price" label="Total (₹)">
                    <output id="total_price" data-total-of="price,discounted_price" class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm font-semibold text-slate-900 tabular-nums">&nbsp;</output>
                </x-form.field>
            </div>
        </x-form.section>

        {{-- Optional fields --}}
        <div class="flex justify-end">
            <button type="button" data-toggles="optional-fields" data-label-shown="Hide optional fields" data-label-hidden="Show optional fields" aria-expanded="{{ $showOptionalFields ? 'true' : 'false' }}" aria-controls="optional-fields" class="group inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
                <x-admin.icon name="chevron-down" class="size-4 transition-transform group-aria-[expanded=false]:-rotate-90" />
                <span data-toggle-label>{{ $showOptionalFields ? 'Hide optional fields' : 'Show optional fields' }}</span>
            </button>
        </div>

        <div id="optional-fields" @class(['flex flex-col gap-6', 'hidden' => ! $showOptionalFields])>
            <x-form.section title="App Display" description="Order and picture of the plan in the app." icon="settings">
                <x-form.input name="app_sequence" label="Membership Plan Sequencing in App" type="number" min="0" max="9999" :value="$values['app_sequence']" hint="Lower numbers are shown first." data-digits-only />
                <x-form.field name="image" label="Membership Plan Image" hint="{{ $plan?->image_path ? 'A plan image is saved. Choose a file to replace it. ' : '' }}JPG, PNG or WebP, up to 2 MB." class="sm:col-span-2">
                    <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-3 file:py-2 file:text-sm file:font-medium file:text-indigo-700 hover:file:bg-indigo-100">
                </x-form.field>
            </x-form.section>

            <x-form.section title="Plan Details" description="Extra information shown to customers in the app." icon="document">
                @foreach (StoreMembershipPlanRequest::TEXT_SECTIONS as $field => $label)
                    <x-form.textarea :name="$field" :label="$label" :value="$values[$field] ?? null" rows="3" />
                @endforeach
            </x-form.section>

            <x-form.section title="Appointment Per Membership" description="Based on the appointment type, members can interact with a trainer via live session." icon="clock">
                <x-form.select name="appointment_type" label="Appointment Type" :options="MembershipPlanOptions::for('appointment_type')" placeholder="Select An Appointment Type" :value="$values['appointment_type'] ?? null" />
            </x-form.section>
        </div>

        {{-- Actions --}}
        <div class="sticky bottom-0 z-10 -mx-4 flex flex-col-reverse gap-2 border-t border-slate-200 bg-white/95 px-4 py-3 backdrop-blur sm:-mx-6 sm:flex-row sm:items-center sm:px-6">
            <a href="{{ route('gym.membership-plans.index') }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 sm:mr-auto">Back</a>
            @if ($plan)
                <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">Save changes</button>
            @else
                <button type="submit" name="action" value="save" class="inline-flex items-center justify-center rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-2 text-sm font-medium text-indigo-700 hover:bg-indigo-100">Save</button>
                <button type="submit" name="action" value="save_and_close" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">Save &amp; Close</button>
            @endif
        </div>
    </form>
</x-layouts.admin>
