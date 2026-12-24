@php
    use App\Support\StaffOptions;

    $granted = fn (string $role, string $permission): bool => in_array($permission, old("permissions.{$role}", $permissions[$role] ?? []), true);
@endphp

<x-layouts.admin title="Staff Accounts Access Control" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('gym.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <a href="{{ route('gym.staff.index') }}" class="hover:text-slate-700">Staff List</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <span class="text-slate-700">Access Control</span>
            </nav>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Staff Accounts Access Control Listing</h1>
            <p class="mt-1 text-sm text-slate-500">Tick what each employee type may do. Owner accounts always have full access. These settings apply to all your fitness centers.</p>
        </div>
    </x-slot:header>

    @if ($errors->any())
        <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700" role="alert">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('gym.staff.access.update') }}" class="flex flex-col gap-4">
        @csrf
        @method('PUT')

        <section class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="w-full min-w-[1100px] text-left text-sm">
                <thead class="bg-slate-50 text-xs font-medium tracking-wide text-slate-500 uppercase">
                    <tr>
                        <th scope="col" class="sticky left-0 z-10 w-64 bg-slate-50 px-4 py-3">Operations/Employee</th>
                        @foreach (StaffOptions::ROLES as $roleLabel)
                            <th scope="col" class="border-l border-slate-200 px-3 py-3">{{ $roleLabel }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 align-top">
                    @foreach (StaffOptions::PERMISSIONS as $group => $row)
                        <tr class="hover:bg-slate-50/60">
                            <th scope="row" class="sticky left-0 z-10 bg-white px-4 py-3 font-medium text-slate-800">
                                {{ $row['label'] }}
                                @if ($group === 'enquiries')
                                    <span class="mt-1 block text-xs font-normal text-slate-500">Note: Client Rep field is only editable for the Gym Owner/Manager regardless of any permission given.</span>
                                @endif
                            </th>
                            @foreach (array_keys(StaffOptions::ROLES) as $role)
                                <td class="border-l border-slate-100 px-3 py-3">
                                    <div class="flex flex-col gap-1.5">
                                        @foreach ($row['actions'] as $action => $actionLabel)
                                            @php($permission = $group.'.'.$action)
                                            <label class="flex items-start gap-2 text-xs text-slate-700">
                                                <input type="checkbox" name="permissions[{{ $role }}][]" value="{{ $permission }}" @checked($granted($role, $permission)) class="mt-0.5 size-4 shrink-0 rounded accent-indigo-600">
                                                {{ $actionLabel }}
                                            </label>
                                        @endforeach
                                    </div>
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                    <tr>
                        <th scope="row" class="sticky left-0 z-10 bg-white px-4 py-3 font-medium text-slate-800">
                            Nav Menu Access
                            <span class="mt-1 block text-xs font-normal text-slate-500">Hold down Ctrl (Command on a Mac) to select more than one report.</span>
                        </th>
                        @foreach (StaffOptions::ROLES as $role => $roleLabel)
                            @php($chosenMenus = old("menu_access.{$role}", $menuAccess[$role] ?? []))
                            <td class="border-l border-slate-100 px-3 py-3">
                                <label for="menu-{{ $role }}" class="sr-only">Nav menu access for {{ $roleLabel }}</label>
                                <select id="menu-{{ $role }}" name="menu_access[{{ $role }}][]" multiple size="10" class="w-full rounded-lg border border-slate-300 bg-white px-2 py-1 text-xs text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
                                    @foreach (StaffOptions::MENUS as $menu)
                                        <option value="{{ $menu }}" @selected(in_array($menu, $chosenMenus, true))>{{ $menu }}</option>
                                    @endforeach
                                </select>
                            </td>
                        @endforeach
                    </tr>
                </tbody>
            </table>
        </section>

        <div class="sticky bottom-0 z-20 -mx-4 flex flex-col-reverse gap-2 border-t border-slate-200 bg-white/95 px-4 py-3 backdrop-blur sm:-mx-6 sm:flex-row sm:justify-end sm:px-6">
            <button type="submit" name="action" value="save" class="inline-flex items-center justify-center rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-2 text-sm font-medium text-indigo-700 hover:bg-indigo-100">Save</button>
            <button type="submit" name="action" value="save_and_close" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">Save &amp; Close</button>
        </div>
    </form>
</x-layouts.admin>
