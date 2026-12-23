@php($title = $readOnly ? 'Fitness Center Details' : ($branch->exists ? 'Edit Fitness Center' : 'Add Fitness Center'))
<x-layouts.admin :title="$title" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 text-xs text-slate-500" aria-label="Breadcrumb"><a href="{{ route('gym.dashboard') }}">Dashboard</a> / <a href="{{ route('gym.fitness-center.centers.index') }}">Fitness Center</a></nav>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">{{ $title }}</h1>
            <p class="mt-1 text-sm text-slate-500">Basic information, address, opening hours and billing information.</p>
        </div>
    </x-slot:header>
    @include('gym.fitness-center.partials.errors')
    <form method="POST" action="{{ $branch->exists ? route('gym.fitness-center.centers.update', $branch) : route('gym.fitness-center.centers.store') }}" class="flex flex-col gap-6">
        @csrf
        @if ($branch->exists) @method('PUT') @endif
        <fieldset @disabled($readOnly) class="flex flex-col gap-6">
            <x-form.section title="Basic Information" description="Your center's public details." icon="building">
                <x-form.input name="name" label="Fitness Center Name" :value="$branch->name" maxlength="200" required />
                <x-form.input name="tagline" label="Tag Line" :value="$branch->profile['tagline'] ?? null" />
                <x-form.select name="is_active" label="Status" :options="[1 => 'Active', 0 => 'Inactive']" :value="(int) ($branch->is_active ?? true)" :placeholder="null" required />
                <x-form.textarea name="description" label="Description" :value="$branch->profile['description'] ?? null" class="sm:col-span-2 xl:col-span-3" />
                <x-form.input name="services" label="Services / Categories" :value="$branch->profile['services'] ?? null" hint="Separate services with commas." />
                <x-form.input name="facilities" label="Facilities" :value="$branch->profile['facilities'] ?? null" hint="Separate facilities with commas." />
                <x-form.input name="capacity" label="Capacity" type="number" min="1" :value="$branch->profile['capacity'] ?? null" />
                <x-form.input name="email" label="Fitness Center Email" type="email" :value="$branch->profile['email'] ?? null" />
                <x-form.input name="phone" label="Mobile Number" :value="$branch->phone" maxlength="32" />
                <x-form.input name="landline" label="Landline Number" :value="$branch->profile['landline'] ?? null" />
            </x-form.section>
            <x-form.section title="Address & Location" description="Where members can find this center." icon="building">
                <x-form.input name="address" label="Address" :value="$branch->address" maxlength="255" />
                <x-form.input name="city" label="City" :value="$branch->city" required />
                @foreach (['state' => 'State', 'country' => 'Country', 'postcode' => 'Postal Code'] as $name => $label)
                    <x-form.input :name="$name" :label="$label" :value="$branch->profile[$name] ?? null" />
                @endforeach
            </x-form.section>
            <x-form.section title="Timings & Holidays" description="Weekly operating hours. Overnight opening hours are supported." icon="clock">
                <x-form.input name="opening_time" label="Opening Time" type="time" :value="$branch->profile['opening_time'] ?? null" />
                <x-form.input name="closing_time" label="Closing Time" type="time" :value="$branch->profile['closing_time'] ?? null" />
                <fieldset class="sm:col-span-2 xl:col-span-3">
                    <legend class="mb-2 text-sm font-medium text-slate-700">Closed Days</legend>
                    <div class="flex flex-wrap gap-4">
                        @foreach (['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'] as $day)
                            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="closed_days[]" value="{{ $day }}" @checked(in_array($day, old('closed_days', $branch->profile['closed_days'] ?? [])))>{{ $day }}</label>
                        @endforeach
                    </div>
                </fieldset>
            </x-form.section>
            <x-form.section title="Billing Information" description="Business details for this center." icon="document">
                <x-form.input name="billing_name" label="Billing Name" :value="$branch->profile['billing_name'] ?? null" />
                <x-form.input name="tax_number" label="GST / Tax Registration Number" :value="$branch->profile['tax_number'] ?? null" />
                <x-form.textarea name="billing_address" label="Billing Address" :value="$branch->profile['billing_address'] ?? null" />
            </x-form.section>
        </fieldset>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('gym.fitness-center.centers.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Back</a>
            @if ($readOnly)
                <a href="{{ route('gym.fitness-center.centers.edit', $branch) }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Edit Fitness Center</a>
            @else
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Save Fitness Center</button>
            @endif
        </div>
    </form>
</x-layouts.admin>
