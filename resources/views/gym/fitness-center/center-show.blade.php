@php
    $profile = $branch->profile ?? [];
    $categories = is_array($profile['categories'] ?? null) ? $profile['categories'] : [];
    $facilities = is_array($profile['facilities'] ?? null) ? $profile['facilities'] : [];
    $workingDays = is_array($profile['working_days'] ?? null) ? $profile['working_days'] : [];
    $sessions = is_array($profile['sessions'] ?? null) ? $profile['sessions'] : [];
    $address = collect([$profile['address_line1'] ?? null, $profile['address_line2'] ?? null, $profile['locality'] ?? null, $profile['landmark'] ?? null, $branch->city, $profile['state'] ?? null, $profile['pincode'] ?? null, $profile['country'] ?? null])->filter()->implode(', ') ?: $branch->address;
    $time = fn (?string $value): string => $value ? \Illuminate\Support\Carbon::createFromFormat('H:i', $value)->format('h:i A') : '';
    $quickLinks = [
        'Edit' => route('gym.fitness-center.centers.edit', $branch),
        'Add Customer' => route('gym.members.create'),
        'Add Notices' => route('gym.fitness-center.announcements.index', 'notices'),
        'Add Membership Plan' => route('gym.membership-plans.create'),
        'Add Rules' => route('gym.fitness-center.announcements.index', 'rules'),
        'Feedback' => route('gym.fitness-center.feedback.index'),
        'Settings' => route('gym.fitness-center.settings.edit', ['page' => 'settings', 'branch_id' => $branch->id]),
        'Receipt Logo & Photo' => route('gym.fitness-center.centers.show', $branch).'#receipt',
    ];
    $detail = fn (?string $value): string => filled($value) ? $value : 'N.A.';
@endphp
<x-layouts.admin title="Fitness Center Preview" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 text-xs text-slate-500" aria-label="Breadcrumb"><a href="{{ route('gym.dashboard') }}">Dashboard</a> / <a href="{{ route('gym.fitness-center.centers.index') }}">Fitness Center</a></nav>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">{{ $branch->name }}</h1>
            @if (! empty($profile['tagline']))
                <p class="mt-1 text-sm text-slate-500">{{ $profile['tagline'] }}</p>
            @endif
        </div>
    </x-slot:header>

    <nav class="flex flex-wrap gap-2" aria-label="Quick links">
        @foreach ($quickLinks as $label => $url)
            <a href="{{ $url }}" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 hover:border-indigo-300 hover:text-indigo-600">{{ $label }}</a>
        @endforeach
    </nav>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="flex flex-col gap-6 lg:col-span-2">
            <section class="rounded-xl border border-slate-200 bg-white p-5">
                <h2 class="text-base font-semibold text-slate-900">Basic Information</h2>
                <dl class="mt-4 flex flex-col gap-4 text-sm">
                    <div><dt class="font-medium text-slate-500">About Us</dt><dd class="mt-1 whitespace-pre-line text-slate-800">{{ $detail($profile['description'] ?? null) }}</dd></div>
                    <div><dt class="font-medium text-slate-500">Services</dt><dd class="mt-2 flex flex-wrap gap-2">
                        @forelse ($categories as $category)
                            <span class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-medium text-indigo-700">{{ $category }}</span>
                        @empty
                            <span class="text-slate-800">N.A.</span>
                        @endforelse
                    </dd></div>
                    <div><dt class="font-medium text-slate-500">Facilities</dt><dd class="mt-2 flex flex-wrap gap-2">
                        @forelse ($facilities as $facility)
                            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700">{{ $facility }}</span>
                        @empty
                            <span class="text-slate-800">N.A.</span>
                        @endforelse
                    </dd></div>
                </dl>
            </section>

            <section class="rounded-xl border border-slate-200 bg-white p-5">
                <h2 class="text-base font-semibold text-slate-900">Contact Information</h2>
                <div class="mt-4 grid grid-cols-1 gap-6 text-sm sm:grid-cols-2">
                    <dl class="flex flex-col gap-2">
                        <dt class="font-semibold text-slate-700">Fitness Center</dt>
                        <dd>Mobile: {{ $detail($branch->phone) }}</dd>
                        <dd>Landline: {{ $detail($profile['landline'] ?? null) }}</dd>
                        <dd>Email: {{ $detail($profile['email'] ?? null) }}</dd>
                    </dl>
                    <dl class="flex flex-col gap-2">
                        <dt class="font-semibold text-slate-700">Manager</dt>
                        <dd>Name: {{ $detail($profile['manager_name'] ?? null) }}</dd>
                        <dd>Mobile: {{ $detail($profile['manager_mobile'] ?? null) }}</dd>
                        <dd>Email: {{ $detail($profile['manager_email'] ?? null) }}</dd>
                    </dl>
                </div>
            </section>

            <section class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
                <h2 class="px-5 pt-5 text-base font-semibold text-slate-900">Opening Hours</h2>
                <table class="mt-3 w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs text-slate-500 uppercase"><tr>
                        <th class="px-5 py-3">Day</th>
                        @foreach (range(1, \App\Support\FitnessCenterOptions::SESSIONS) as $number)
                            <th class="px-5 py-3">Session {{ $number }}</th>
                        @endforeach
                    </tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach (\App\Support\FitnessCenterOptions::DAYS as $day)
                            @php($isOpen = in_array($day, $workingDays, true))
                            <tr>
                                <td class="px-5 py-3"><span class="font-medium text-slate-800">{{ $day }}</span> <span @class(['text-xs', 'text-emerald-600' => $isOpen, 'text-rose-600' => ! $isOpen])>({{ $isOpen ? 'Open' : 'Closed' }})</span></td>
                                @foreach (range(1, \App\Support\FitnessCenterOptions::SESSIONS) as $number)
                                    @php($session = $sessions[$number] ?? null)
                                    <td class="px-5 py-3 text-slate-600">
                                        @if ($isOpen && $session)
                                            {{ $time($session['from']) }} - {{ $time($session['to']) }}
                                            <span class="block text-xs text-slate-400">{{ \App\Support\FitnessCenterOptions::SESSION_GENDERS[$session['gender']] ?? '' }}</span>
                                        @else
                                            -
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>
        </div>

        <div class="flex flex-col gap-6">
            <section class="rounded-xl border border-slate-200 bg-white p-5">
                <h2 class="text-base font-semibold text-slate-900">Address &amp; Location</h2>
                <p class="mt-3 text-sm text-slate-700">{{ $detail($address) }}</p>
            </section>
            <section class="rounded-xl border border-slate-200 bg-white p-5">
                <h2 class="text-base font-semibold text-slate-900">Quick Stats</h2>
                <dl class="mt-3 flex flex-col gap-3 text-sm">
                    <div class="flex items-center justify-between"><dt class="text-slate-500">Status</dt><dd><x-admin.status-badge :status="$branch->is_active ? 'active' : 'inactive'" /></dd></div>
                    <div class="flex items-center justify-between"><dt class="text-slate-500">Capacity</dt><dd class="font-medium text-slate-800">{{ $detail(isset($profile['capacity']) ? (string) $profile['capacity'] : null) }}</dd></div>
                </dl>
            </section>
            <section class="rounded-xl border border-slate-200 bg-white p-5">
                <h2 class="text-base font-semibold text-slate-900">Billing</h2>
                <div class="mt-3 flex flex-col gap-2 text-sm">
                    <p>Company: {{ $detail($profile['company_name'] ?? null) }}</p>
                    <p>GST Number: {{ $detail($profile['gst_number'] ?? null) }}</p>
                    <p>Support: {{ $detail(collect([$profile['support_email'] ?? null, $profile['support_mobile'] ?? null])->filter()->implode(', ')) }}</p>
                </div>
            </section>
            @php($isGymOwner = auth()->user()->hasRole(\App\Enums\UserRole::GymOwner))
            @php($fileClass = 'w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-4 file:py-2 file:text-indigo-600')
            <section class="rounded-xl border border-slate-200 bg-white p-5" id="receipt">
                <h2 class="text-base font-semibold text-slate-900">Receipt Logo &amp; Photo</h2>
                <p class="mt-1 text-sm text-slate-500">Printed on the receipt PDF members get on WhatsApp and email.</p>
                <form method="POST" action="{{ route('gym.fitness-center.centers.receipt.update', $branch) }}" enctype="multipart/form-data" class="mt-4 flex flex-col gap-5">
                    @csrf
                    @method('PUT')
                    @foreach (array_filter([
                        'gym_logo' => $isGymOwner ? ['label' => 'Gym Logo', 'hint' => 'Used on every branch\'s receipts. PNG or JPG, up to 2 MB.', 'path' => $branch->gym->logo_path, 'image' => 'gym-logo', 'remove' => 'remove_gym_logo', 'preview' => 'h-16 w-auto max-w-full object-contain'] : null,
                        'logo' => ['label' => 'This Branch\'s Logo (Optional)', 'hint' => 'Only if this branch uses a different logo from the gym logo.', 'path' => $branch->logo_path, 'image' => 'logo', 'remove' => 'remove_logo', 'preview' => 'h-16 w-auto max-w-full object-contain'],
                        'photo' => ['label' => 'Fitness Center Photo', 'hint' => 'Shown as a wide banner under the receipt header. A wide landscape photo works best; it is cropped to 4:1 from the middle. Up to 8 MB.', 'path' => $branch->photo_path, 'image' => 'photo', 'remove' => 'remove_photo', 'preview' => 'aspect-[4/1] w-full rounded-lg object-cover'],
                    ]) as $field => $picture)
                        <div class="flex flex-col gap-2">
                            <label for="{{ $field }}" class="text-sm font-medium text-slate-700">{{ $picture['label'] }}</label>
                            @if ($picture['path'])
                                <img src="{{ route('gym.fitness-center.centers.receipt.image', [$branch, $picture['image']]) }}" alt="{{ $picture['label'] }}" class="{{ $picture['preview'] }} border border-slate-200 bg-slate-50 p-1">
                                <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="{{ $picture['remove'] }}" value="1" class="size-4 rounded border-slate-300 accent-indigo-600"> Remove</label>
                            @endif
                            <input id="{{ $field }}" type="file" name="{{ $field }}" accept="image/png,image/jpeg" class="{{ $fileClass }}">
                            <p class="text-xs text-slate-500">{{ $picture['hint'] }}</p>
                            <x-form.error :name="$field" />
                        </div>
                    @endforeach
                    <label class="flex items-start gap-2 text-sm text-slate-700">
                        <input type="hidden" name="auto_send_receipt" value="0">
                        <input type="checkbox" name="auto_send_receipt" value="1" @checked(\App\Support\SubscriptionReceipt::sendsAutomatically($branch)) class="mt-0.5 size-4 rounded border-slate-300 accent-indigo-600">
                        <span><span class="font-medium">Send the receipt automatically</span><span class="block text-slate-500">On a new membership, a renewal and every payment, the receipt PDF goes to the member's WhatsApp (when a WhatsApp number is linked) and email (when they have one).</span></span>
                    </label>
                    <div><button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Save</button></div>
                </form>
            </section>
            @if ($isGymOwner)
                @php($checkboxClass = 'size-4 rounded border-slate-300 accent-indigo-600')
                <section class="rounded-xl border border-slate-200 bg-white p-5" id="branch-login">
                    <h2 class="text-base font-semibold text-slate-900">Branch Login</h2>
                    @if ($branch->loginUser)
                        <p class="mt-2 text-sm text-slate-600">This branch has its own login: <span class="font-medium text-slate-900">{{ $branch->loginUser->email }}</span>. It opens this branch only. You still see this branch's data with your login.</p>
                        <form method="POST" action="{{ route('gym.fitness-center.centers.login.update', $branch) }}" class="mt-4 flex flex-col gap-3">
                            @csrf
                            @method('PUT')
                            <label class="flex items-start gap-2 text-sm text-slate-700">
                                <input type="checkbox" name="login_on_switch" value="1" @checked(old('login_on_switch', $branch->login_on_switch)) class="{{ $checkboxClass }} mt-0.5">
                                <span><span class="font-medium">Ask for the branch login when switching</span><span class="block text-slate-500">Switching to or from this branch signs out and opens the login page.</span></span>
                            </label>
                            <x-form.input name="login_password" label="New Password" type="password" minlength="8" maxlength="255" autocomplete="new-password" hint="Leave empty to keep the current password." />
                            <x-form.input name="login_password_confirmation" label="Confirm New Password" type="password" minlength="8" maxlength="255" autocomplete="new-password" />
                            <div><button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Save Branch Login</button></div>
                        </form>
                    @else
                        <p class="mt-2 text-sm text-slate-600">Create a <span class="font-medium">new login (email + password)</span> that opens this branch only. Your own login keeps seeing everything. To hide a branch's data completely, add it as a new branch with "Keep this branch's data hidden" ticked.</p>
                        <form method="POST" action="{{ route('gym.fitness-center.centers.login.store', $branch) }}" class="mt-4 flex flex-col gap-3">
                            @csrf
                            <x-form.input name="login_name" label="Login Name" maxlength="255" required />
                            <x-form.input name="login_email" label="Login Email" type="email" maxlength="255" autocomplete="off" required />
                            <x-form.input name="login_password" label="Password" type="password" minlength="8" maxlength="255" autocomplete="new-password" hint="At least 8 characters." required />
                            <x-form.input name="login_password_confirmation" label="Confirm Password" type="password" minlength="8" maxlength="255" autocomplete="new-password" required />
                            <label class="flex items-start gap-2 text-sm text-slate-700">
                                <input type="checkbox" name="login_on_switch" value="1" @checked(old('login_on_switch')) class="{{ $checkboxClass }} mt-0.5">
                                <span><span class="font-medium">Ask for the branch login when switching</span><span class="block text-slate-500">Switching to or from this branch signs out and opens the login page.</span></span>
                            </label>
                            <div><button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Create Branch Login</button></div>
                        </form>
                    @endif
                </section>
            @endif
        </div>
    </div>
</x-layouts.admin>
