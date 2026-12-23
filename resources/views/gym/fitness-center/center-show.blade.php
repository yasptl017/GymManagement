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
        </div>
    </div>
</x-layouts.admin>
