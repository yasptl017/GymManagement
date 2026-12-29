<x-layouts.admin title="Edit {{ $gym->name }}">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('admin.gyms.index') }}" class="hover:text-slate-700">Gyms</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <a href="{{ route('admin.gyms.show', $gym) }}" class="hover:text-slate-700">{{ $gym->name }}</a>
            </nav>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Edit gym</h1>
        </div>
    </x-slot:header>

    <form method="POST" action="{{ route('admin.gyms.update', $gym) }}" class="flex flex-col gap-6" autocomplete="off">
        @csrf
        @method('PUT')
        <x-form.section title="Gym" icon="building">
            <x-form.input name="gym_name" label="Gym Name" :value="$gym->name" maxlength="200" required />
            <x-form.input name="gym_email" label="Gym Email" type="email" :value="$gym->email" maxlength="255" />
            <x-form.input name="gym_phone" label="Gym Phone" :value="$gym->phone" maxlength="32" />
            <x-form.textarea name="admin_notes" label="Internal Notes" :value="$gym->admin_notes" rows="3" maxlength="5000" class="sm:col-span-2 xl:col-span-3" />
        </x-form.section>

        <x-form.section title="Owner Login" description="Change the owner's sign-in email or set a new password when they forgot it." icon="user">
            <x-form.input name="owner_name" label="Owner Name" :value="$gym->owner?->name" maxlength="255" required />
            <x-form.input name="owner_email" label="Owner Email" type="email" :value="$gym->owner?->email" maxlength="255" required />
            <div></div>
            <x-form.input name="owner_password" label="New Password" type="password" minlength="8" maxlength="255" autocomplete="new-password" hint="Leave empty to keep the current password." />
            <x-form.input name="owner_password_confirmation" label="Confirm New Password" type="password" minlength="8" maxlength="255" autocomplete="new-password" />
        </x-form.section>

        <div class="flex flex-wrap gap-3">
            <a href="{{ route('admin.gyms.show', $gym) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Cancel</a>
            <button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Save</button>
        </div>
    </form>
</x-layouts.admin>
