<x-layouts.admin title="Register Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('admin.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <a href="{{ route('admin.gyms.index') }}" class="hover:text-slate-700">Gyms</a>
            </nav>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Register a gym</h1>
            <p class="mt-1 text-sm text-slate-500">Creates the owner's login, the gym and its first branch. The owner adds everything else after signing in.</p>
        </div>
    </x-slot:header>

    <form method="POST" action="{{ route('admin.gyms.store') }}" class="flex flex-col gap-6" autocomplete="off">
        @csrf
        <x-form.section title="Gym" description="The business name shown across the gym's panel." icon="building">
            <x-form.input name="gym_name" label="Gym Name" maxlength="200" required />
            <x-form.input name="gym_email" label="Gym Email" type="email" maxlength="255" hint="Leave empty to use the owner's email." />
            <x-form.input name="gym_phone" label="Gym Phone" maxlength="32" />
            <x-form.input name="branch_name" label="First Branch Name" maxlength="200" required hint="e.g. the area the gym is in." />
            <x-form.input name="branch_city" label="Branch City" maxlength="200" />
        </x-form.section>

        <x-form.section title="Owner Login" description="The owner signs in with this email and password and can add branches, staff and trainers." icon="user">
            <x-form.input name="owner_name" label="Owner Name" maxlength="255" required />
            <x-form.input name="owner_email" label="Owner Email" type="email" maxlength="255" required />
            <div></div>
            <x-form.input name="owner_password" label="Password" type="password" minlength="8" maxlength="255" autocomplete="new-password" required hint="At least 8 characters. Share it with the owner." />
            <x-form.input name="owner_password_confirmation" label="Confirm Password" type="password" minlength="8" maxlength="255" autocomplete="new-password" required />
        </x-form.section>

        <x-form.section title="Software Plan (Optional)" description="Sell a plan now, or add one later from the gym's page." icon="credit-card">
            @include('admin.gyms.partials.plan-fields', ['plans' => $plans, 'nextStart' => today(), 'optional' => true])
        </x-form.section>

        <x-form.section title="Notes" description="Only super admins see these." icon="document">
            <x-form.textarea name="admin_notes" label="Internal Notes" rows="3" maxlength="5000" class="sm:col-span-2 xl:col-span-3" />
        </x-form.section>

        <div class="flex flex-wrap gap-3">
            <a href="{{ route('admin.gyms.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Cancel</a>
            <button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Register Gym</button>
        </div>
    </form>
</x-layouts.admin>
