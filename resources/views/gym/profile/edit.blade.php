<x-layouts.admin title="My Profile" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('gym.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <span class="text-slate-700">My Profile</span>
            </nav>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">My Profile</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $user->role->label() }} account details and sign-in password.</p>
        </div>
    </x-slot:header>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <form method="POST" action="{{ route('gym.profile.update') }}" class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-5">
            @csrf
            @method('PUT')
            <h2 class="text-base font-semibold text-slate-900">Profile</h2>
            <x-form.input name="name" label="Name" :value="$user->name" required maxlength="255" />
            <x-form.input name="email" type="email" label="Email (sign-in)" :value="$user->email" required maxlength="255" />
            <div><button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Save Profile</button></div>
        </form>

        <form method="POST" action="{{ route('gym.profile.password') }}" class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-5">
            @csrf
            @method('PUT')
            <h2 class="text-base font-semibold text-slate-900">Change Password</h2>
            <x-form.input name="current_password" type="password" label="Current password" required autocomplete="current-password" />
            <x-form.input name="password" type="password" label="New password" required minlength="8" autocomplete="new-password" hint="At least 8 characters." />
            <x-form.input name="password_confirmation" type="password" label="Confirm new password" required autocomplete="new-password" />
            <div><button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Change Password</button></div>
        </form>
    </div>
</x-layouts.admin>
