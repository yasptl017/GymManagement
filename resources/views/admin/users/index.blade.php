@php($dialogClass = 'fixed inset-0 m-auto w-full max-w-md rounded-xl border border-slate-200 bg-white p-0 shadow-xl backdrop:bg-slate-900/50')
<x-layouts.admin title="Users & Logins">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb"><a href="{{ route('admin.dashboard') }}">Dashboard</a><x-admin.icon name="chevron-right" class="size-3" /><span class="text-slate-700">Users</span></nav>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Users & logins</h1>
            <p class="mt-1 text-sm text-slate-500">Everyone who can sign in. Set a new password when someone is locked out.</p>
        </div>
    </x-slot:header>

    <section class="rounded-xl border border-slate-200 bg-white">
        <form method="GET" class="flex flex-wrap items-end gap-3 border-b border-slate-200 p-4">
            <x-form.input name="search" label="Search" :value="$filters['search'] ?? null" placeholder="Name or email" class="min-w-56 flex-1" />
            <x-form.select name="role" label="Role" :options="$roles" :value="$filters['role'] ?? null" placeholder="All roles" />
            <x-form.select name="gym_id" label="Gym" :options="$gyms->all()" :value="$filters['gym_id'] ?? null" placeholder="All gyms" />
            <button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Filter</button>
            <a href="{{ route('admin.users.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Reset</a>
        </form>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs text-slate-500 uppercase"><tr><th class="px-4 py-3">Name</th><th class="px-4 py-3">Email</th><th class="px-4 py-3">Role</th><th class="px-4 py-3">Gym</th><th class="px-4 py-3">Since</th><th class="px-4 py-3"></th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($users as $user)
                        @php($gym = $user->gym ?? $user->employer)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $user->name }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $user->email }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $user->role->label() }}</td>
                            <td class="px-4 py-3">@if ($gym)<a href="{{ route('admin.gyms.show', $gym) }}" class="text-indigo-700 hover:underline">{{ $gym->name }}</a>@else<span class="text-slate-400">—</span>@endif</td>
                            <td class="px-4 py-3 whitespace-nowrap text-slate-600">{{ $user->created_at?->format('d M Y') }}</td>
                            <td class="px-4 py-3 text-right">
                                @if (! $user->hasRole(\App\Enums\UserRole::SuperAdmin) || $user->is(auth()->user()))
                                    <button type="button" data-dialog-open="password-{{ $user->id }}" class="text-xs font-medium text-indigo-600">Set Password</button>
                                    <dialog id="password-{{ $user->id }}" class="{{ $dialogClass }} text-left" @if ($errors->has('password') && (int) old('user_id') === $user->id) data-open-on-load @endif>
                                        <form method="POST" action="{{ route('admin.users.password', $user) }}">
                                            @csrf
                                            @method('PUT')
                                            <input type="hidden" name="user_id" value="{{ $user->id }}">
                                            <div class="flex items-center justify-between border-b border-slate-200 p-5">
                                                <h2 class="text-lg font-semibold">New password for {{ $user->name }}</h2>
                                                <button type="button" data-dialog-close aria-label="Close" class="text-2xl leading-none text-slate-400 hover:text-slate-600">&times;</button>
                                            </div>
                                            <div class="grid gap-4 p-5">
                                                @foreach (['password' => 'New Password', 'password_confirmation' => 'Confirm Password'] as $field => $fieldLabel)
                                                    <label class="grid gap-1.5 text-sm font-medium text-slate-700">{{ $fieldLabel }}
                                                        <input type="password" name="{{ $field }}" minlength="8" maxlength="255" autocomplete="new-password" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
                                                    </label>
                                                @endforeach
                                                @if ($errors->has('password') && (int) old('user_id') === $user->id)<p class="text-sm text-rose-600">{{ $errors->first('password') }}</p>@endif
                                            </div>
                                            <div class="flex justify-end gap-3 border-t border-slate-200 p-5">
                                                <button type="button" data-dialog-close class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">Cancel</button>
                                                <button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Save Password</button>
                                            </div>
                                        </form>
                                    </dialog>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-6 py-16 text-center text-slate-500">No users match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
    {{ $users->links() }}
</x-layouts.admin>
