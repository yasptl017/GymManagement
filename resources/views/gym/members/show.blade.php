@php
    use App\Support\AccountOptions;
    use App\Support\CatalogOptions;
    use App\Support\EnquiryOptions;
    use App\Support\MemberProfileOptions;

    $detail = 'flex justify-between gap-4 py-2 text-sm';
    $card = 'rounded-xl border border-slate-200 bg-white';
    $cardTitle = 'flex items-center justify-between gap-3 border-b border-slate-200 px-5 py-3';
    $button = 'inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50';
    $primary = 'inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-indigo-500';
    $input = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none';
    $label = 'mb-1 block text-sm font-medium text-slate-700';
    $dialog = 'fixed inset-0 m-auto max-h-[90dvh] w-full max-w-lg overflow-y-auto rounded-xl border border-slate-200 bg-white p-0 shadow-xl backdrop:bg-slate-900/50';

    $latest = $subscriptions->first(fn ($subscription) => $subscription->cancelled_at === null && $subscription->archived_at === null);
    $billing = fn (array $query = []) => route('gym.billing.create', ['member' => $member->code, ...$query]);
    $operation = fn (string $operation) => $latest ? route('gym.accounts.subscriptions.show', $latest).'#transaction-'.$operation : null;
    $medical = $member->medical_history ?? [];
    // The profile's own emergency contact, or else the guardian entered on the add/edit member form.
    $emergency = array_filter($member->emergency_contact ?? []) ?: array_filter([
        'name' => trim($member->guardian_first_name.' '.$member->guardian_last_name) ?: null,
        'mobile' => $member->guardian_mobile, 'email' => $member->guardian_email, 'relation' => $member->guardian_relation,
    ]);
    $assignment = $member->workout_assignment ?? [];
    $staffAccess = app(\App\Support\StaffAccess::class);
    $canDeleteAttendance = ! $staffAccess->isStaff() || ($staffAccess->has('members.view') && $staffAccess->has('customer_attendance.delete'));
    $statusTone = ['active' => 'active', 'pending' => 'pending', 'expired' => 'expired', 'used' => 'closed'];
    $interests = collect($member->interested_in ?? [])->map(fn ($key) => EnquiryOptions::label('interest', $key))->filter()->implode(', ');
@endphp

<x-layouts.admin :title="$member->customer_name" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('gym.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <a href="{{ route('gym.members.index') }}" class="hover:text-slate-700">My Members</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <span class="text-slate-700">{{ $member->customer_name }}</span>
            </nav>
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">{{ $member->is_member ? 'Member' : 'Enquiry' }}: {{ $member->customer_name }}</h1>
                @if ($member->deactivated_at)
                    <x-admin.status-badge status="closed">Deactivated</x-admin.status-badge>
                @endif
            </div>
            <p class="mt-1 text-sm text-slate-500">{{ $member->code }} · {{ $member->branch->name }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @unless ($member->deactivated_at)
                <form method="POST" action="{{ route('gym.check-ins.store', $member) }}">
                    @csrf
                    <input type="hidden" name="action" value="{{ $openVisit ? 'out' : 'in' }}">
                    <button type="submit" class="{{ $button }} py-2">
                        <x-admin.icon name="{{ $openVisit ? 'logout' : 'clock' }}" class="size-4" /> {{ $openVisit ? 'Check out' : 'Check in' }}
                    </button>
                </form>
            @endunless
            <a href="{{ route('gym.enquiries.edit', $member) }}" class="{{ $primary }}"><x-admin.icon name="pencil" class="size-4" /> Edit</a>
        </div>
    </x-slot:header>

    @if ($errors->any())
        <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700" role="alert">{{ $errors->first() }}</div>
    @endif

    @if ($subscriptions->isEmpty() || ($latest && $latest->status === 'expired'))
        <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            Subscription has expired or has not been assigned yet. <a href="{{ $billing() }}" class="font-medium underline">Assign a new membership.</a>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        {{-- Profile card --}}
        <section class="{{ $card }} flex flex-col gap-4 p-6">
            <div class="flex flex-col items-center gap-3 text-center">
                @if ($member->photo_path)
                    <img src="{{ route('gym.members.photo.show', $member) }}" alt="Photo of {{ $member->customer_name }}" class="size-32 rounded-full object-cover ring-4 ring-slate-100">
                @else
                    <span class="flex size-32 items-center justify-center rounded-full bg-indigo-50 text-3xl font-semibold text-indigo-600 ring-4 ring-slate-100">{{ Str::upper(Str::substr($member->customer_first_name, 0, 1).Str::substr((string) $member->customer_last_name, 0, 1)) }}</span>
                @endif
                <button type="button" data-dialog-open="photo-dialog" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">{{ $member->photo_path ? 'Change photo' : 'Add a photo' }}</button>
                <div>
                    <h2 class="text-lg font-semibold text-slate-900">{{ $member->customer_name }}</h2>
                    <p @class(['mt-1 text-sm font-medium', 'text-rose-600' => $balance > 0, 'text-emerald-700' => $balance <= 0])>Balance Amount: ₹{{ number_format($balance, 2) }}</p>
                    @if ($openVisit)
                        <p class="mt-1 inline-flex items-center gap-1.5 text-sm font-medium text-emerald-700"><span class="size-2 rounded-full bg-emerald-500"></span> Training since {{ $openVisit->checked_in_at->format('g:i A') }}</p>
                    @endif
                </div>
            </div>

            <dl class="divide-y divide-slate-100">
                <div class="{{ $detail }}"><dt class="text-slate-500">Mobile</dt><dd class="text-right text-slate-900">{{ $member->contact_number ?? 'Not shared' }}</dd></div>
                <div class="{{ $detail }}"><dt class="text-slate-500">Email</dt><dd class="text-right break-all text-slate-900">@if ($member->customer_email){{ $member->customer_email }}@else<a href="{{ route('gym.enquiries.edit', $member) }}" class="font-medium text-indigo-600 hover:text-indigo-500">Add email</a>@endif</dd></div>
                <div class="{{ $detail }}"><dt class="text-slate-500">Location</dt><dd class="text-right text-slate-900">@if (filled($member->city) || filled($member->address_line_1)){{ $member->city ?: Str::limit((string) $member->address_line_1, 40) }}@else<a href="{{ route('gym.enquiries.edit', $member) }}" class="font-medium text-indigo-600 hover:text-indigo-500">Add Location</a>@endif</dd></div>
                <div class="{{ $detail }}"><dt class="text-slate-500">Date of Birth</dt><dd class="text-slate-900">{{ $member->date_of_birth?->format('M j, Y') ?? '—' }}</dd></div>
                <div class="{{ $detail }}"><dt class="text-slate-500">Date of Enquiry</dt><dd class="text-slate-900">{{ $member->enquiry_date->format('M j, Y') }}</dd></div>
                <div class="{{ $detail }}"><dt class="text-slate-500">Member Code</dt><dd><x-admin.copy-code :code="$member->code" /></dd></div>
                @if ($member->legacy_code)
                    <div class="{{ $detail }}"><dt class="text-slate-500">Old Member Code</dt><dd class="text-slate-900">{{ $member->legacy_code }}</dd></div>
                @endif
                <div class="{{ $detail }}"><dt class="text-slate-500">Ref No.</dt><dd class="text-slate-900">{{ $member->reference_number ?? '—' }}</dd></div>
                <div class="{{ $detail }}"><dt class="text-slate-500">Client Rep</dt><dd class="text-slate-900">{{ $member->clientRep?->name ?? '—' }}</dd></div>
                <div class="{{ $detail }}"><dt class="text-slate-500">Emergency No.</dt><dd class="text-slate-900">{{ $emergency['mobile'] ?? $member->guardian_mobile ?? '—' }}</dd></div>
                <div class="{{ $detail }}"><dt class="text-slate-500">Interested In</dt><dd class="text-right text-slate-900">{{ $interests ?: '—' }}</dd></div>
                <div class="{{ $detail }}"><dt class="text-slate-500">Assigned Trainer</dt><dd class="text-slate-900">{{ $member->assignedTrainer?->name ?? '—' }}</dd></div>
                <div class="{{ $detail }}"><dt class="text-slate-500">Batch</dt><dd class="text-slate-900">{{ $member->batch?->name ?? '—' }}</dd></div>
                <div class="{{ $detail }}"><dt class="text-slate-500">Visits</dt><dd class="text-slate-900">{{ $visitCount }}</dd></div>
                <div class="{{ $detail }}"><dt class="text-slate-500">Biometric</dt><dd class="text-slate-900">{{ MemberProfileOptions::BIOMETRIC_STATUSES[$member->biometric_status] ?? 'Biometric Not Added' }}</dd></div>
            </dl>

            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 xl:grid-cols-1">
                <button type="button" data-dialog-open="notification-dialog" class="{{ $button }}"><x-admin.icon name="bell" class="size-4" /> Send Notification</button>
                <button type="button" data-dialog-open="whatsapp-dialog" @disabled($member->mobile === null) class="{{ $button }} disabled:opacity-50"><x-admin.icon name="chat" class="size-4 text-emerald-600" /> Send WhatsApp Message</button>
                <a href="{{ route('gym.members.show', [$member, 'tab' => 'follow-ups']) }}" class="{{ $button }}"><x-admin.icon name="document" class="size-4" /> See Follow Up History</a>
                <a href="{{ route('gym.members.show', [$member, 'tab' => 'challenges']) }}" class="{{ $button }}"><x-admin.icon name="chart" class="size-4" /> View Participated Challenges</a>
            </div>
        </section>

        <div class="flex flex-col gap-6 xl:col-span-2">
            {{-- Membership actions --}}
            <section class="{{ $card }}">
                <div class="{{ $cardTitle }}"><h2 class="text-base font-semibold text-slate-900">Membership Actions</h2></div>
                <div class="flex flex-col gap-4 p-5">
                    <div class="flex flex-wrap gap-2">
                        @foreach (['freeze' => 'Freeze', 'extend' => 'Extension', 'downgrade' => 'DownGrade', 'transfer' => 'Transfer', 'upgrade' => 'Upgrade'] as $op => $opLabel)
                            @if ($operation($op))
                                <a href="{{ $operation($op) }}" class="{{ $button }}">{{ $opLabel }}</a>
                            @else
                                <span class="{{ $button }} cursor-not-allowed opacity-50" title="No open subscription">{{ $opLabel }}</span>
                            @endif
                        @endforeach
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <a href="{{ $billing() }}" class="{{ $button }}"><x-admin.icon name="plus" class="size-4" /> Add Subscription</a>
                        @if ($latest?->membership_plan_id)
                            <a href="{{ $billing(['plan' => $latest->membership_plan_id]) }}" class="{{ $button }}">Renew Subscription</a>
                        @endif
                        <a href="{{ $billing(['kind' => 'pt']) }}" class="{{ $button }}">Assign Personal Training</a>
                        <a href="{{ $billing(['kind' => 'pt', 'renew' => 1]) }}" class="{{ $button }}">Renew Personal Training</a>
                        <a href="{{ $billing(['kind' => 'trial']) }}" class="{{ $button }}">Book a Free Trial</a>
                        <button type="button" data-dialog-open="combo-dialog" @disabled($comboOffers->isEmpty()) class="{{ $button }} disabled:opacity-50">Assign Combo Offer</button>
                        <button type="button" data-dialog-open="combo-dialog" @disabled($comboOffers->isEmpty() || ! $latest) class="{{ $button }} disabled:opacity-50">Upgrade To Combo Offer</button>
                    </div>
                    <div class="border-t border-slate-100 pt-4">
                        <p class="mb-2 text-sm font-medium text-slate-700">Perform Biometric Device Operations For Customer</p>
                        @if ($devices->isEmpty())
                            <p class="text-sm text-slate-500">No biometric device is registered for {{ $member->branch->name }}. <a href="{{ route('gym.fitness-center.devices.index') }}" class="font-medium text-indigo-600 hover:text-indigo-500">Add a device</a>.</p>
                        @else
                            <form method="POST" action="{{ route('gym.members.biometric.update', $member) }}" class="flex flex-wrap gap-2">
                                @csrf
                                @method('PUT')
                                @foreach (MemberProfileOptions::BIOMETRIC_ACTIONS as $action => $biometric)
                                    <button type="submit" name="action" value="{{ $action }}" @if ($action === 'block') data-confirm="Block {{ $member->customer_first_name }} on the biometric devices?" @endif class="{{ $button }}">{{ $biometric['label'] }}</button>
                                @endforeach
                            </form>
                        @endif
                    </div>
                </div>
            </section>

            {{-- Tabs --}}
            <nav class="flex gap-1 overflow-x-auto rounded-xl border border-slate-200 bg-white p-1" aria-label="Member profile">
                @foreach (MemberProfileOptions::TABS as $key => $tabLabel)
                    <a href="{{ route('gym.members.show', [$member, 'tab' => $key]) }}" @if ($tab === $key) aria-current="page" @endif @class(['shrink-0 rounded-lg px-3 py-1.5 text-sm font-medium whitespace-nowrap', 'bg-indigo-600 text-white' => $tab === $key, 'text-slate-600 hover:bg-slate-100' => $tab !== $key])>{{ $tabLabel }}</a>
                @endforeach
            </nav>

            @if ($tab === 'information' || $tab === 'subscriptions')
                <section class="{{ $card }}">
                    <div class="{{ $cardTitle }}">
                        <h2 class="text-base font-semibold text-slate-900">Member Subscriptions</h2>
                        @if ($tab === 'information' && $subscriptions->count() > 5)
                            <a href="{{ route('gym.members.show', [$member, 'tab' => 'subscriptions']) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">View all</a>
                        @endif
                    </div>
                    @if ($subscriptions->isEmpty())
                        <p class="px-5 py-8 text-center text-sm text-slate-500">No subscriptions yet.</p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead class="bg-slate-50 text-xs font-medium tracking-wide text-slate-500 uppercase">
                                    <tr>
                                        <th scope="col" class="px-4 py-3">Membership</th>
                                        <th scope="col" class="px-3 py-3">Category</th>
                                        <th scope="col" class="px-3 py-3">Start Date</th>
                                        <th scope="col" class="px-3 py-3">End Date</th>
                                        <th scope="col" class="px-3 py-3 text-right">Price</th>
                                        <th scope="col" class="px-3 py-3">Status</th>
                                        <th scope="col" class="px-3 py-3">Payment</th>
                                        <th scope="col" class="px-3 py-3 text-right">Action</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach ($tab === 'information' ? $subscriptions->take(5) : $subscriptions as $subscription)
                                        @php($closed = $subscription->cancelled_at || $subscription->archived_at)
                                        <tr class="hover:bg-slate-50">
                                            <td class="px-4 py-3">
                                                <p class="font-medium text-slate-900">{{ $subscription->plan_name }}</p>
                                                <p class="text-xs text-slate-500">Purchased {{ $subscription->invoice_date->format('d-m-Y') }} · {{ $subscription->invoice_number }}</p>
                                            </td>
                                            <td class="px-3 py-3 text-slate-600">{{ implode(', ', $subscription->membershipPlan?->category_labels ?? []) ?: '—' }}</td>
                                            <td class="px-3 py-3 whitespace-nowrap text-slate-700">{{ $subscription->start_date->format('d-m-Y') }}</td>
                                            <td class="px-3 py-3 whitespace-nowrap text-slate-700">{{ $subscription->end_date->format('d-m-Y') }}</td>
                                            <td class="px-3 py-3 text-right whitespace-nowrap text-slate-900">
                                                ₹{{ number_format((float) $subscription->total_price, 2) }}
                                                @php($rowDiscount = (float) ($subscription->account_data['discount'] ?? max(0, (float) ($subscription->membershipPlan?->price ?? 0) - (float) $subscription->total_price)))
                                                @if ($rowDiscount > 0)
                                                    <p class="text-xs text-slate-500">Discount: ₹{{ number_format($rowDiscount, 2) }}</p>
                                                @endif
                                                @if ((float) $subscription->total_price > (float) $subscription->paid_amount && ! $closed)
                                                    <p class="text-xs text-rose-600">Balance ₹{{ number_format((float) $subscription->total_price - (float) $subscription->paid_amount, 2) }}</p>
                                                @endif
                                            </td>
                                            <td class="px-3 py-3">
                                                @if ($closed)
                                                    <x-admin.status-badge status="closed">{{ $subscription->cancelled_at ? 'Cancelled' : 'Deleted' }}</x-admin.status-badge>
                                                @else
                                                    <x-admin.status-badge :status="$statusTone[$subscription->status]">{{ ucfirst($subscription->status) }}</x-admin.status-badge>
                                                @endif
                                            </td>
                                            <td class="px-3 py-3 text-slate-700">{{ ucfirst((string) $subscription->payment_status) }}</td>
                                            <td class="px-3 py-3 text-right whitespace-nowrap">
                                                @if (! $closed)
                                                    <button type="button" data-dialog-open="edit-subscription-{{ $subscription->id }}" class="mr-3 text-sm font-medium text-indigo-600 hover:text-indigo-500">Edit</button>
                                                @endif
                                                <a href="{{ route('gym.accounts.subscriptions.show', $subscription) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">Make Payment</a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @foreach ($tab === 'information' ? $subscriptions->take(5) : $subscriptions as $subscription)
                            @continue($subscription->cancelled_at || $subscription->archived_at)
                            @php($subscriptionData = $subscription->account_data ?? [])
                            <dialog id="edit-subscription-{{ $subscription->id }}" class="{{ $dialog }}">
                                <form method="POST" action="{{ route('gym.accounts.subscriptions.update', $subscription) }}">
                                    @csrf
                                    @method('PUT')
                                    <div class="{{ $cardTitle }}">
                                        <h2 class="text-base font-semibold text-slate-900">Edit Subscription</h2>
                                        <button type="button" data-dialog-close class="rounded-md p-1.5 text-slate-500 hover:bg-slate-100" aria-label="Close"><x-admin.icon name="x" /></button>
                                    </div>
                                    <div class="grid gap-4 p-5 sm:grid-cols-2">
                                        <p class="text-sm text-slate-600 sm:col-span-2"><strong class="text-slate-900">{{ $subscription->plan_name }}</strong>@if ($subscription->membershipPlan) has a tenure of {{ $subscription->membershipPlan->tenure }} {{ \Illuminate\Support\Str::plural(ucfirst($subscription->membershipPlan->tenure_unit), $subscription->membershipPlan->tenure) }}@endif. Enter the date the member starts training at your center.</p>
                                        <x-form.input name="start_date" label="Start Date" type="date" :value="$subscription->start_date->toDateString()" required />
                                        <x-form.input name="end_date" label="End Date" type="date" :value="$subscription->end_date->toDateString()" required />
                                        <x-form.select name="trainer_id" label="Assign Trainer" :options="$trainers->pluck('name', 'id')->all()" :value="$subscriptionData['trainer_id'] ?? null" placeholder="Select Trainer" />
                                        <div>
                                            <label for="secondary-trainers-{{ $subscription->id }}" class="{{ $label }}">Assign Secondary Trainer</label>
                                            <select id="secondary-trainers-{{ $subscription->id }}" name="secondary_trainer_ids[]" multiple class="{{ $input }}">
                                                @foreach ($trainers as $trainerOption)
                                                    <option value="{{ $trainerOption->id }}" @selected(in_array($trainerOption->id, $subscriptionData['secondary_trainer_ids'] ?? [], true))>{{ $trainerOption->name }}</option>
                                                @endforeach
                                            </select>
                                            <p class="mt-1 text-xs text-slate-500">Hold Ctrl (Cmd on a Mac) to pick more than one.</p>
                                        </div>
                                        <x-form.input name="sessions" label="Total Sessions" type="number" min="0" max="9999" :value="$subscriptionData['sessions'] ?? null" />
                                        <x-form.input name="invoice_date" label="Invoice Date" type="date" :value="$subscription->invoice_date?->toDateString()" required />
                                        <x-form.input name="invoice_no" label="Invoice No." :value="$subscriptionData['invoice_no'] ?? null" maxlength="40" />
                                        <dl class="grid grid-cols-2 gap-1 rounded-lg bg-slate-50 p-3 text-sm sm:col-span-2">
                                            <dt class="text-slate-500">Paid Plan Price</dt><dd class="text-right">{{ number_format((float) $subscription->total_price - (float) ($subscriptionData['tax_amount'] ?? 0), 2) }}</dd>
                                            <dt class="text-slate-500">Taxes</dt><dd class="text-right">{{ number_format((float) ($subscriptionData['tax_amount'] ?? 0), 2) }}</dd>
                                            <dt class="font-medium text-slate-700">Total Amount</dt><dd class="text-right font-semibold">{{ number_format((float) $subscription->total_price, 2) }}</dd>
                                        </dl>
                                    </div>
                                    <div class="flex justify-end gap-2 border-t border-slate-200 px-5 py-3">
                                        <button type="button" data-dialog-close class="{{ $button }}">Close</button>
                                        <a href="{{ route('gym.accounts.subscriptions.show', $subscription) }}" class="{{ $button }}">Make Payment</a>
                                        <button type="submit" class="{{ $primary }}">Edit Subscription</button>
                                    </div>
                                </form>
                            </dialog>
                        @endforeach
                    @endif
                </section>
            @endif

            @if ($tab === 'information')
                <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                    <section class="{{ $card }}">
                        <div class="{{ $cardTitle }}">
                            <h2 class="text-base font-semibold text-slate-900">Medical History</h2>
                            <button type="button" data-dialog-open="medical-dialog" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">Edit Medical Details</button>
                        </div>
                        <ol class="divide-y divide-slate-100 px-5">
                            @foreach (MemberProfileOptions::MEDICAL_QUESTIONS as $key => $question)
                                <li class="{{ $detail }}"><span class="text-slate-600">{{ $loop->iteration }}. {{ $question }}</span><span @class(['font-medium', 'text-rose-600' => $medical['answers'][$key] ?? false, 'text-slate-900' => ! ($medical['answers'][$key] ?? false)])>{{ ($medical['answers'][$key] ?? false) ? 'Yes' : 'No' }}</span></li>
                            @endforeach
                            <li class="py-2 text-sm"><span class="text-slate-500">Notes:</span> <span class="text-slate-900">{{ $medical['notes'] ?? '—' }}</span></li>
                        </ol>
                    </section>

                    <div class="flex flex-col gap-6">
                        <section class="{{ $card }}">
                            <div class="{{ $cardTitle }}">
                                <h2 class="text-base font-semibold text-slate-900">Basic Information</h2>
                                <a href="{{ route('gym.enquiries.edit', $member) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">Edit Member Details</a>
                            </div>
                            <dl class="divide-y divide-slate-100 px-5">
                                <div class="{{ $detail }}"><dt class="text-slate-500">Date of Birth</dt><dd class="text-slate-900">{{ $member->date_of_birth?->format('M j, Y') ?? '—' }}</dd></div>
                                <div class="{{ $detail }}"><dt class="text-slate-500">Age</dt><dd class="text-slate-900">{{ $member->date_of_birth?->age ?? '—' }}</dd></div>
                                <div class="{{ $detail }}"><dt class="text-slate-500">Gender</dt><dd class="text-slate-900">{{ EnquiryOptions::label('gender', $member->gender) }}</dd></div>
                                <div class="{{ $detail }}"><dt class="text-slate-500">Source of Promotion</dt><dd class="text-slate-900">{{ EnquiryOptions::label('source_promotion', $member->source_promotion) }}</dd></div>
                                <div class="{{ $detail }}"><dt class="text-slate-500">Employment Status</dt><dd class="text-slate-900">{{ $member->employment_status ? EnquiryOptions::label('employment_status', $member->employment_status) : '—' }}</dd></div>
                                <div class="{{ $detail }}"><dt class="text-slate-500">Organization</dt><dd class="text-slate-900">{{ $member->company_name ?? '—' }}</dd></div>
                                <div class="{{ $detail }}"><dt class="text-slate-500">Notes</dt><dd class="text-right text-slate-900">{{ $member->remarks ?? '—' }}</dd></div>
                            </dl>
                        </section>

                        <section class="{{ $card }}">
                            <div class="{{ $cardTitle }}">
                                <h2 class="text-base font-semibold text-slate-900">Emergency Contact Details</h2>
                                <button type="button" data-dialog-open="emergency-dialog" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">Edit</button>
                            </div>
                            <dl class="divide-y divide-slate-100 px-5">
                                <div class="{{ $detail }}"><dt class="text-slate-500">Name</dt><dd class="text-slate-900">{{ $emergency['name'] ?? '—' }}</dd></div>
                                <div class="{{ $detail }}"><dt class="text-slate-500">Mobile Number</dt><dd class="text-slate-900">{{ $emergency['mobile'] ?? '—' }}</dd></div>
                                <div class="{{ $detail }}"><dt class="text-slate-500">Email Address</dt><dd class="text-slate-900">{{ $emergency['email'] ?? '—' }}</dd></div>
                                <div class="{{ $detail }}"><dt class="text-slate-500">Relationship</dt><dd class="text-slate-900">{{ MemberProfileOptions::RELATIONS[$emergency['relation'] ?? ''] ?? ($emergency['relation'] ?? '—') }}</dd></div>
                            </dl>
                        </section>

                        <section class="{{ $card }}">
                            <div class="{{ $cardTitle }}">
                                <h2 class="text-base font-semibold text-slate-900">Member Address &amp; Location</h2>
                                <a href="{{ route('gym.enquiries.edit', $member) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">Edit Address</a>
                            </div>
                            <p class="px-5 py-3 text-sm text-slate-700">
                                {{ collect([$member->address_line_1, $member->address_line_2, $member->city, $member->state, $member->pincode, $member->country])->filter()->implode(', ') ?: 'Member address has not been added.' }}
                            </p>
                        </section>
                    </div>
                </div>
            @endif

            @if ($tab === 'attendance')
                <section class="{{ $card }}">
                    <div class="{{ $cardTitle }}"><h2 class="text-base font-semibold text-slate-900">Attendance</h2><span class="text-sm text-slate-500">{{ $visitCount }} {{ Str::plural('visit', $visitCount) }}</span></div>
                    <form method="GET" action="{{ route('gym.members.show', $member) }}" class="flex flex-wrap items-end gap-3 border-b border-slate-100 p-5">
                        <input type="hidden" name="tab" value="attendance">
                        <div><label for="attendance_from" class="{{ $label }}">From</label><input id="attendance_from" name="from" type="date" value="{{ $attendanceFilter['from'] ?? '' }}" class="{{ $input }}"></div>
                        <div><label for="attendance_to" class="{{ $label }}">To</label><input id="attendance_to" name="to" type="date" value="{{ $attendanceFilter['to'] ?? '' }}" class="{{ $input }}"></div>
                        <button type="submit" class="{{ $button }}">Filter</button>
                        <dl class="ml-auto flex gap-6 text-sm">
                            <div><dt class="text-slate-500">Total Checkins</dt><dd class="text-lg font-semibold text-slate-900">{{ $filteredVisitCount }}</dd></div>
                            <div><dt class="text-slate-500">Unique Checkins</dt><dd class="text-lg font-semibold text-slate-900">{{ $uniqueVisitDays }}</dd></div>
                        </dl>
                    </form>
                    @if ($attendances->isEmpty())
                        <p class="px-5 py-8 text-center text-sm text-slate-500">No check-ins recorded yet.</p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead class="bg-slate-50 text-xs font-medium tracking-wide text-slate-500 uppercase">
                                    <tr><th scope="col" class="px-4 py-3">Date</th><th scope="col" class="px-3 py-3">Check In</th><th scope="col" class="px-3 py-3">Check Out</th><th scope="col" class="px-3 py-3">Duration</th><th scope="col" class="px-3 py-3">Branch</th><th scope="col" class="px-3 py-3">Source</th><th scope="col" class="px-3 py-3 text-right">Action</th></tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach ($attendances as $visit)
                                        <tr>
                                            <td class="px-4 py-3 text-slate-900">{{ $visit->checked_in_at->format('D, M j, Y') }}</td>
                                            <td class="px-3 py-3 text-slate-700">{{ $visit->checked_in_at->format('g:i A') }}</td>
                                            <td class="px-3 py-3 text-slate-700">{{ $visit->checked_out_at?->format('g:i A') ?? '—' }}</td>
                                            <td class="px-3 py-3 text-slate-700">{{ $visit->checked_out_at ? $visit->checked_in_at->diff($visit->checked_out_at)->format('%hh %Im') : '—' }}</td>
                                            <td class="px-3 py-3 text-slate-700">{{ $visit->branch?->name }}</td>
                                            <td class="px-3 py-3 text-slate-700">{{ $visit->sourceLabel() }}</td>
                                            <td class="px-3 py-3 text-right">
                                                @if ($canDeleteAttendance)
                                                    <form method="POST" action="{{ route('gym.attendance-reports.destroy', $visit) }}">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" data-confirm="Delete this attendance?" class="text-sm font-medium text-rose-600 hover:text-rose-500">Delete Attendance</button>
                                                    </form>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @if ($attendances->hasPages())
                            <div class="border-t border-slate-200 px-5 py-3">{{ $attendances->links() }}</div>
                        @endif
                    @endif
                </section>
            @endif

            @if ($tab === 'workout')
                <section class="{{ $card }}">
                    <div class="{{ $cardTitle }}"><h2 class="text-base font-semibold text-slate-900">Add Workout</h2></div>
                    <form method="POST" action="{{ route('gym.members.workout.update', $member) }}" class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-2">
                        @csrf
                        @method('PUT')
                        <div><label for="weight_kg" class="{{ $label }}">Customer's Weight (kg)</label><input id="weight_kg" name="weight_kg" type="number" step="0.1" min="10" max="400" value="{{ old('weight_kg', $assignment['weight_kg'] ?? '') }}" class="{{ $input }}"></div>
                        <div><label for="height_cm" class="{{ $label }}">Customer's Height (cm)</label><input id="height_cm" name="height_cm" type="number" step="0.1" min="50" max="260" value="{{ old('height_cm', $assignment['height_cm'] ?? '') }}" class="{{ $input }}"></div>
                        <div><label for="goal" class="{{ $label }}">Customer's Goal</label>
                            <select id="goal" name="goal" class="{{ $input }}"><option value="">Select goal</option>@foreach (CatalogOptions::GOALS as $value => $text)<option value="{{ $value }}" @selected(old('goal', $assignment['goal'] ?? '') === $value)>{{ $text }}</option>@endforeach</select>
                        </div>
                        <div><label for="level" class="{{ $label }}">Customer's Level</label>
                            <select id="level" name="level" class="{{ $input }}"><option value="">Select level</option>@foreach (CatalogOptions::LEVELS as $value => $text)<option value="{{ $value }}" @selected(old('level', $assignment['level'] ?? '') === $value)>{{ $text }}</option>@endforeach</select>
                        </div>
                        <div><label for="days" class="{{ $label }}">Workout Days</label>
                            <select id="days" name="days" class="{{ $input }}"><option value="">Select days</option>@foreach (CatalogOptions::DAYS as $value => $text)<option value="{{ $value }}" @selected((string) old('days', $assignment['days'] ?? '') === (string) $value)>{{ $text }}</option>@endforeach</select>
                        </div>
                        <div><label for="workout_plan_id" class="{{ $label }}">Workout Plan</label>
                            <select id="workout_plan_id" name="workout_plan_id" class="{{ $input }}"><option value="">No workout plan</option>@foreach ($workoutPlans as $plan)<option value="{{ $plan->id }}" @selected((string) old('workout_plan_id', $assignment['workout_plan_id'] ?? '') === (string) $plan->id)>{{ $plan->name }}</option>@endforeach</select>
                            @if ($workoutPlans->isEmpty())<p class="mt-1 text-xs text-slate-500">You have not created a workout plan yet. <a href="{{ route('gym.catalog.create', 'workout-plans') }}" class="text-indigo-600">Create a workout plan</a>.</p>@endif
                        </div>
                        <div><label for="diet_plan_id" class="{{ $label }}">Diet Plan</label>
                            <select id="diet_plan_id" name="diet_plan_id" class="{{ $input }}"><option value="">No diet plan</option>@foreach ($dietPlans as $plan)<option value="{{ $plan->id }}" @selected((string) old('diet_plan_id', $assignment['diet_plan_id'] ?? '') === (string) $plan->id)>{{ $plan->name }}</option>@endforeach</select>
                        </div>
                        @if (! empty($assignment['weight_kg']) && ! empty($assignment['height_cm']))
                            @php($bmi = round($assignment['weight_kg'] / (($assignment['height_cm'] / 100) ** 2), 1))
                            <p class="text-sm text-slate-600 sm:col-span-2">BMI {{ $bmi }} · Ideal weight {{ round(18.5 * (($assignment['height_cm'] / 100) ** 2)) }}–{{ round(24.9 * (($assignment['height_cm'] / 100) ** 2)) }} kg</p>
                        @endif
                        <div class="flex items-center gap-3 sm:col-span-2">
                            <button type="submit" class="{{ $primary }}">Save Workout</button>
                            @if (! empty($assignment['assigned_at']))<span class="text-xs text-slate-500">Last assigned {{ \Illuminate\Support\Carbon::parse($assignment['assigned_at'])->format('M j, Y') }}</span>@endif
                        </div>
                    </form>
                </section>

                @foreach (['workout_plan_id' => 'Assigned Workout Plan', 'diet_plan_id' => 'Assigned Diet Plan'] as $key => $title)
                    @php($plan = $assignedPlans[$assignment[$key] ?? 0] ?? null)
                    @if ($plan)
                        <section class="{{ $card }}">
                            <div class="{{ $cardTitle }}"><h2 class="text-base font-semibold text-slate-900">{{ $title }}: {{ $plan->name }}</h2></div>
                            <div class="px-5 py-3 text-sm text-slate-700">
                                <p>{{ $plan->data['goal'] ?? '' }} · {{ $plan->data['level'] ?? '' }}</p>
                                @if (! empty($plan->data['schedule']))<pre class="mt-2 font-sans text-sm whitespace-pre-wrap">{{ $plan->data['schedule'] }}</pre>@endif
                            </div>
                        </section>
                    @endif
                @endforeach

                <section class="{{ $card }}">
                    <div class="{{ $cardTitle }}"><h2 class="text-base font-semibold text-slate-900">Weekly Workout</h2><span class="text-sm text-slate-500">The exercises {{ $member->customer_first_name }} does on each day</span></div>
                    <form method="POST" action="{{ route('gym.members.workout.exercises.store', $member) }}" class="grid grid-cols-2 gap-3 border-b border-slate-100 p-5 md:grid-cols-4 xl:grid-cols-8 xl:items-end">
                        @csrf
                        <div><label for="exercise_day" class="{{ $label }}">Day</label>
                            <select id="exercise_day" name="day" required class="{{ $input }}">@foreach (MemberProfileOptions::WEEKDAYS as $value => $text)<option value="{{ $value }}" @selected(old('day') === $value)>{{ $text }}</option>@endforeach</select>
                        </div>
                        <div class="col-span-2"><label for="exercise_name" class="{{ $label }}">Exercise</label>
                            <input id="exercise_name" name="exercise" required maxlength="150" list="exercise-library" value="{{ old('exercise') }}" placeholder="e.g. Bench Press" class="{{ $input }}">
                            <datalist id="exercise-library">@foreach ($exerciseLibrary as $exerciseName)<option value="{{ $exerciseName }}"></option>@endforeach</datalist>
                        </div>
                        <div><label for="exercise_type" class="{{ $label }}">Exercise Type</label>
                            <select id="exercise_type" name="exercise_type" class="{{ $input }}"><option value="">From library</option>@foreach (CatalogOptions::EXERCISE_TYPES as $value => $text)<option value="{{ $value }}" @selected(old('exercise_type') === $value)>{{ $text }}</option>@endforeach</select>
                        </div>
                        <div><label for="body_part" class="{{ $label }}">Body Part</label>
                            <select id="body_part" name="body_part" class="{{ $input }}"><option value="">From library</option>@foreach (CatalogOptions::BODY_PARTS as $value => $text)<option value="{{ $value }}" @selected(old('body_part') === $value)>{{ $text }}</option>@endforeach</select>
                        </div>
                        <div><label for="exercise_sets" class="{{ $label }}">Sets</label><input id="exercise_sets" name="sets" type="number" min="1" max="50" value="{{ old('sets') }}" class="{{ $input }}"></div>
                        <div><label for="exercise_reps" class="{{ $label }}">Reps</label><input id="exercise_reps" name="reps" maxlength="30" value="{{ old('reps') }}" placeholder="12-10-8" class="{{ $input }}"></div>
                        <div><label for="exercise_time" class="{{ $label }}">Time</label><input id="exercise_time" name="time" maxlength="30" value="{{ old('time') }}" placeholder="30 sec" class="{{ $input }}"></div>
                        <div class="col-span-2 md:col-span-4 xl:col-span-8"><button type="submit" class="{{ $primary }}">Add Exercise</button></div>
                    </form>
                    @php($schedule = $assignment['schedule'] ?? [])
                    @if ($schedule === [])
                        <p class="px-5 py-8 text-center text-sm text-slate-500">No exercises added yet. Pick a day and add the first exercise.</p>
                    @else
                        <div class="divide-y divide-slate-100">
                            @foreach (MemberProfileOptions::WEEKDAYS as $dayKey => $dayName)
                                @continue(empty($schedule[$dayKey]))
                                <div class="overflow-x-auto">
                                    <h3 class="bg-slate-50 px-5 py-2 text-sm font-semibold text-slate-900">{{ $dayName }} <span class="font-normal text-slate-500">· {{ count($schedule[$dayKey]) }} {{ Str::plural('exercise', count($schedule[$dayKey])) }}</span></h3>
                                    <table class="w-full text-left text-sm">
                                        <thead class="text-xs font-medium tracking-wide text-slate-500 uppercase">
                                            <tr><th scope="col" class="px-5 py-2">#</th><th scope="col" class="px-3 py-2">Exercise</th><th scope="col" class="px-3 py-2">Exercise Type</th><th scope="col" class="px-3 py-2">Body Part</th><th scope="col" class="px-3 py-2">Sets</th><th scope="col" class="px-3 py-2">Reps</th><th scope="col" class="px-3 py-2">Time</th><th scope="col" class="px-3 py-2 text-right">Action</th></tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100">
                                            @foreach ($schedule[$dayKey] as $position => $row)
                                                <tr>
                                                    <td class="px-5 py-2 text-slate-500">{{ $position + 1 }}</td>
                                                    <td class="px-3 py-2 font-medium text-slate-900">{{ $row['exercise'] }}</td>
                                                    <td class="px-3 py-2 text-slate-700">{{ $row['exercise_type'] ?? '—' }}</td>
                                                    <td class="px-3 py-2 text-slate-700">{{ $row['body_part'] ?? '—' }}</td>
                                                    <td class="px-3 py-2 text-slate-700">{{ $row['sets'] ?? '—' }}</td>
                                                    <td class="px-3 py-2 text-slate-700">{{ $row['reps'] ?? '—' }}</td>
                                                    <td class="px-3 py-2 text-slate-700">{{ $row['time'] ?? '—' }}</td>
                                                    <td class="px-3 py-2 text-right">
                                                        <form method="POST" action="{{ route('gym.members.workout.exercises.destroy', [$member, $row['id']]) }}">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" data-confirm="Remove {{ $row['exercise'] }} from {{ $dayName }}?" class="text-sm font-medium text-rose-600 hover:text-rose-500">Remove</button>
                                                        </form>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>
                <section class="{{ $card }}">
                    <div class="{{ $cardTitle }}"><h2 class="text-base font-semibold text-slate-900">Recent Measurements</h2></div>
                    @if ($measurements->isEmpty())
                        <p class="px-5 py-6 text-center text-sm text-slate-500">No measurements recorded yet.</p>
                    @else
                        <ul class="divide-y divide-slate-100">
                            @foreach ($measurements as $measurement)
                                <li class="flex justify-between px-5 py-2 text-sm"><span class="text-slate-700">{{ $measurement->measured_on->format('M j, Y') }}</span><span class="text-slate-900">{{ $measurement->weight_kg ? $measurement->weight_kg.' kg' : '—' }}{{ $measurement->body_fat ? ' · '.$measurement->body_fat.'% fat' : '' }}</span></li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            @endif

            @if ($tab === 'follow-ups')
                <section class="{{ $card }}">
                    <div class="{{ $cardTitle }}">
                        <h2 class="text-base font-semibold text-slate-900">Follow Up History</h2>
                        <a href="{{ route('gym.enquiries.follow-ups.index', $member) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">Add Follow Up</a>
                    </div>
                    @if ($followUps->isEmpty())
                        <p class="px-5 py-8 text-center text-sm text-slate-500">No follow ups yet.</p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead class="bg-slate-50 text-xs font-medium tracking-wide text-slate-500 uppercase">
                                    <tr><th scope="col" class="px-4 py-3">Follow Up Type</th><th scope="col" class="px-3 py-3">Follow Up Date</th><th scope="col" class="px-3 py-3">Reminder Date</th><th scope="col" class="px-3 py-3">Comments</th><th scope="col" class="px-3 py-3">Follow Up Status</th><th scope="col" class="px-3 py-3">Added By</th><th scope="col" class="px-3 py-3">Follow Up By</th></tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach ($followUps as $followUp)
                                        <tr class="align-top">
                                            <td class="px-4 py-3 font-medium text-slate-900">{{ EnquiryOptions::label('followup_type', $followUp->type) }}</td>
                                            <td class="px-3 py-3 whitespace-nowrap text-slate-700">{{ $followUp->created_at->format('M j, Y g:i A') }}</td>
                                            <td class="px-3 py-3 whitespace-nowrap text-slate-700">{{ $followUp->next_followup_date?->format('M j, Y') ?? '—' }}</td>
                                            <td class="px-3 py-3 text-slate-600">{{ $followUp->comment ?: '—' }}</td>
                                            <td class="px-3 py-3 text-slate-700">{{ EnquiryOptions::label('response', $followUp->response) }}</td>
                                            <td class="px-3 py-3 text-slate-700">{{ $followUp->creator?->name ?? '—' }}</td>
                                            <td class="px-3 py-3 text-slate-700">{{ $followUp->assignee?->name ?? '—' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </section>
            @endif

            @if ($tab === 'documents')
                <section class="{{ $card }}">
                    <div class="{{ $cardTitle }}"><h2 class="text-base font-semibold text-slate-900">Client Document</h2>@if ($member->branch?->public_code)<a href="{{ route('site.enrollment.create', $member->branch) }}" target="_blank" rel="noopener" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">Enrollment Form</a>@endif</div>
                    <form method="POST" action="{{ route('gym.members.documents.store', $member) }}" enctype="multipart/form-data" class="flex flex-col gap-3 border-b border-slate-100 p-5 sm:flex-row sm:items-end">
                        @csrf
                        <div class="flex-1"><label for="document_type" class="{{ $label }}">Document Type</label>
                            <select id="document_type" name="document_type" required class="{{ $input }}"><option value="">Select Document Type</option>@foreach (MemberProfileOptions::DOCUMENT_TYPES as $value => $text)<option value="{{ $value }}" @selected(old('document_type') === $value)>{{ $text }}</option>@endforeach</select>
                        </div>
                        <div class="flex-1"><label for="document_title" class="{{ $label }}">Document Name</label><input id="document_title" name="title" required maxlength="150" value="{{ old('title') }}" placeholder="e.g. Aadhaar card" class="{{ $input }}"></div>
                        <div class="flex-1"><label for="document_file" class="{{ $label }}">File (PDF, image or Word, up to 10 MB)</label><input id="document_file" name="document" type="file" required accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx" class="block w-full text-sm text-slate-700"></div>
                        <button type="submit" class="{{ $primary }}">Upload</button>
                    </form>
                    @if ($documents->isEmpty())
                        <p class="px-5 py-8 text-center text-sm text-slate-500">No documents uploaded.</p>
                    @else
                        <ul class="divide-y divide-slate-100">
                            @foreach ($documents as $document)
                                <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-3 text-sm">
                                    <div>
                                        <a href="{{ route('gym.members.documents.show', [$member, $document]) }}" class="font-medium text-slate-900 hover:text-indigo-600">{{ $document->title }}</a>
                                        <p class="text-xs text-slate-500">{{ MemberProfileOptions::DOCUMENT_TYPES[$document->document_type] ?? 'Document' }} · {{ $document->original_name }} · {{ number_format($document->size / 1024) }} KB · {{ $document->created_at->format('M j, Y') }}{{ $document->uploader ? ' · '.$document->uploader->name : '' }}</p>
                                    </div>
                                    <form method="POST" action="{{ route('gym.members.documents.destroy', [$member, $document]) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" data-confirm="Delete {{ $document->title }}?" class="text-sm font-medium text-rose-600 hover:text-rose-500">Delete</button>
                                    </form>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            @endif

            @if ($tab === 'referrals')
                <section class="{{ $card }}">
                    <div class="{{ $cardTitle }}"><h2 class="text-base font-semibold text-slate-900">Client Referrals</h2><span class="text-sm text-slate-500">{{ $referrals->count() }}</span></div>
                    @if ($referrals->isEmpty())
                        <p class="px-5 py-8 text-center text-sm text-slate-500">No one has been referred by {{ $member->customer_first_name }} yet.</p>
                    @else
                        <ul class="divide-y divide-slate-100">
                            @foreach ($referrals as $referral)
                                <li class="flex justify-between gap-3 px-5 py-3 text-sm">
                                    <a href="{{ route('gym.members.show', $referral) }}" class="font-medium text-slate-900 hover:text-indigo-600">{{ $referral->customer_name }}</a>
                                    <span class="text-slate-500">{{ $referral->enquiry_date->format('M j, Y') }} · {{ $referral->latestSubscription ? $referral->latestSubscription->plan_name : 'Enquiry' }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            @endif

            @if ($tab === 'challenges')
                <section class="{{ $card }}">
                    <div class="{{ $cardTitle }}"><h2 class="text-base font-semibold text-slate-900">Participated Challenges</h2></div>
                    @if ($availableChallenges->isNotEmpty())
                        <form method="POST" action="{{ route('gym.members.challenges.store', $member) }}" class="flex flex-col gap-3 border-b border-slate-100 p-5 sm:flex-row sm:items-end">
                            @csrf
                            <div class="flex-1"><label for="challenge_id" class="{{ $label }}">Challenge</label>
                                <select id="challenge_id" name="challenge_id" required class="{{ $input }}">@foreach ($availableChallenges as $challenge)<option value="{{ $challenge->id }}">{{ $challenge->name }} ({{ $challenge->starts_on?->format('M j') }} – {{ $challenge->ends_on?->format('M j, Y') }})</option>@endforeach</select>
                            </div>
                            <div class="flex-1"><label for="team_id" class="{{ $label }}">Team (optional)</label>
                                <select id="team_id" name="team_id" class="{{ $input }}"><option value="">No team</option>@foreach ($teams as $team)<option value="{{ $team->id }}">{{ $team->name }} · {{ $availableChallenges->firstWhere('id', $team->parent_id)?->name }}</option>@endforeach</select>
                            </div>
                            <button type="submit" class="{{ $primary }}">Add to Challenge</button>
                        </form>
                    @else
                        <p class="border-b border-slate-100 px-5 py-3 text-sm text-slate-500">No active challenges. <a href="{{ route('gym.catalog.create', 'challenges') }}" class="font-medium text-indigo-600">Create a challenge</a>.</p>
                    @endif
                    @if ($challenges->isEmpty())
                        <p class="px-5 py-8 text-center text-sm text-slate-500">{{ $member->customer_first_name }} has not joined any challenge.</p>
                    @else
                        <ul class="divide-y divide-slate-100">
                            @foreach ($challenges as $challenge)
                                <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-3 text-sm">
                                    <div>
                                        <p class="font-medium text-slate-900">{{ $challenge->name }}</p>
                                        <p class="text-xs text-slate-500">{{ $challenge->starts_on?->format('M j, Y') }} – {{ $challenge->ends_on?->format('M j, Y') }}{{ $challenge->pivot->team_id ? ' · Team '.($teams->firstWhere('id', $challenge->pivot->team_id)?->name ?? '') : '' }}</p>
                                    </div>
                                    <form method="POST" action="{{ route('gym.members.challenges.destroy', [$member, $challenge]) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" data-confirm="Remove {{ $member->customer_first_name }} from {{ $challenge->name }}?" class="text-sm font-medium text-rose-600 hover:text-rose-500">Remove</button>
                                    </form>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            @endif

            @if ($tab === 'feedback')
                <section class="{{ $card }}">
                    <div class="{{ $cardTitle }}"><h2 class="text-base font-semibold text-slate-900">Feedback</h2></div>
                    <form method="POST" action="{{ route('gym.members.feedback.store', $member) }}" class="grid grid-cols-1 gap-3 border-b border-slate-100 p-5 sm:grid-cols-2">
                        @csrf
                        <div class="sm:col-span-2"><label for="feedback_question" class="{{ $label }}">Question</label><input id="feedback_question" name="question" required maxlength="200" value="{{ old('question') }}" placeholder="e.g. How satisfied are you with your trainer?" class="{{ $input }}"></div>
                        <div><label for="question_type" class="{{ $label }}">Question Type</label>
                            <select id="question_type" name="question_type" class="{{ $input }}">@foreach (\App\Models\MemberFeedback::QUESTION_TYPES as $value => $text)<option value="{{ $value }}" @selected(old('question_type', 'rating') === $value)>{{ $text }}</option>@endforeach</select>
                        </div>
                        <div><label for="feedback_trainer" class="{{ $label }}">About Trainer (optional)</label>
                            <select id="feedback_trainer" name="trainer_id" class="{{ $input }}"><option value="">Not about a trainer</option>@foreach ($trainers as $trainer)<option value="{{ $trainer->id }}">{{ $trainer->name }}</option>@endforeach</select>
                        </div>
                        <div data-show-if="question_type=rating" @class(['hidden' => old('question_type', 'rating') !== 'rating'])><label for="feedback_rating" class="{{ $label }}">Rating</label>
                            <select id="feedback_rating" name="rating" class="{{ $input }}">@foreach ([5, 4, 3, 2, 1] as $stars)<option value="{{ $stars }}">{{ str_repeat('★', $stars) }} ({{ $stars }})</option>@endforeach</select>
                        </div>
                        <div data-show-if="question_type=text" @class(['sm:col-span-2', 'hidden' => old('question_type', 'rating') !== 'text'])><label for="feedback_answer" class="{{ $label }}">Answer</label><textarea id="feedback_answer" name="answer" rows="2" maxlength="2000" class="{{ $input }}">{{ old('answer') }}</textarea></div>
                        <div class="sm:col-span-2"><button type="submit" class="{{ $primary }}">Record Feedback</button></div>
                    </form>
                    @if ($feedback->isEmpty())
                        <p class="px-5 py-8 text-center text-sm text-slate-500">No feedback recorded yet.</p>
                    @else
                        <ul class="divide-y divide-slate-100">
                            @foreach ($feedback as $entry)
                                <li class="px-5 py-3 text-sm">
                                    <div class="flex flex-wrap justify-between gap-2"><span class="font-medium text-slate-900">{{ $entry->question }}</span><span class="text-xs text-slate-500">{{ $entry->submitted_at->format('M j, Y') }}</span></div>
                                    <p class="mt-1 text-slate-700">{{ $entry->rating ? str_repeat('★', $entry->rating).str_repeat('☆', 5 - $entry->rating) : $entry->answer }}</p>
                                    @if ($entry->trainer)<p class="text-xs text-slate-500">Trainer: {{ $entry->trainer->name }}</p>@endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            @endif
        </div>
    </div>

    {{-- Photo --}}
    <dialog id="photo-dialog" class="{{ $dialog }}" aria-labelledby="photo-dialog-title">
        <form method="POST" action="{{ route('gym.members.photo.update', $member) }}" enctype="multipart/form-data" class="flex flex-col gap-4 p-6" data-webcam>
            @csrf
            <h2 id="photo-dialog-title" class="text-lg font-semibold text-slate-900">Set Profile Picture</h2>
            <div><label for="photo" class="{{ $label }}">Upload a photo (JPG, PNG or WebP, up to 4 MB)</label><input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp" data-webcam-input class="block w-full text-sm text-slate-700"></div>
            <div class="flex flex-col gap-2">
                <video data-webcam-video autoplay playsinline muted class="hidden aspect-video w-full rounded-lg bg-slate-900"></video>
                <canvas data-webcam-canvas class="hidden aspect-video w-full rounded-lg"></canvas>
                <p data-webcam-error class="hidden text-sm text-rose-600">The camera could not be opened. Allow camera access, or upload a photo instead.</p>
                <div class="flex flex-wrap gap-2">
                    <button type="button" data-webcam-open class="{{ $button }}">Open WebCam</button>
                    <button type="button" data-webcam-capture class="{{ $button }} hidden">Capture</button>
                </div>
            </div>
            <div class="flex justify-end gap-2"><button type="button" data-dialog-close class="{{ $button }}">Cancel</button><button type="submit" class="{{ $primary }}">Save Photo</button></div>
        </form>
    </dialog>

    {{-- Notification --}}
    <dialog id="notification-dialog" class="{{ $dialog }}" aria-labelledby="notification-dialog-title">
        <form method="POST" action="{{ route('gym.members.notification.store', $member) }}" class="flex flex-col gap-4 p-6">
            @csrf
            <h2 id="notification-dialog-title" class="text-lg font-semibold text-slate-900">Send Notification</h2>
            <p class="text-sm text-slate-500">The notification reaches {{ $member->customer_first_name }} only once they have installed your app.</p>
            <div><label for="notification_title" class="{{ $label }}">Notification title</label><input id="notification_title" name="title" required maxlength="100" class="{{ $input }}"></div>
            <div><label for="notification_body" class="{{ $label }}">Notification Body</label><textarea id="notification_body" name="body" required maxlength="160" rows="3" class="{{ $input }}"></textarea></div>
            <div class="flex justify-end gap-2"><button type="button" data-dialog-close class="{{ $button }}">Close</button><button type="submit" class="{{ $primary }}">Send</button></div>
        </form>
    </dialog>

    {{-- WhatsApp --}}
    <dialog id="whatsapp-dialog" class="{{ $dialog }}" aria-labelledby="whatsapp-dialog-title">
        <form method="POST" action="{{ route('gym.members.whatsapp.store', $member) }}" class="flex flex-col gap-4 p-6" @unless ($whatsappConnected) target="_blank" @endunless>
            @csrf
            <h2 id="whatsapp-dialog-title" class="text-lg font-semibold text-slate-900">Send WhatsApp Message</h2>
            <p class="text-sm text-slate-500">{{ $whatsappConnected ? 'Sent from your linked WhatsApp number.' : 'No WhatsApp number is linked in the QR Manager, so WhatsApp opens with this message ready to send.' }}</p>
            <p class="text-sm text-slate-700">To {{ $member->contact_number }}</p>
            <div><label for="whatsapp_body" class="{{ $label }}">Message</label><textarea id="whatsapp_body" name="body" required maxlength="1000" rows="4" class="{{ $input }}">Hi {{ $member->customer_first_name }}, </textarea></div>
            <div class="flex justify-end gap-2"><button type="button" data-dialog-close class="{{ $button }}">Close</button><button type="submit" class="{{ $primary }}">Send</button></div>
        </form>
    </dialog>

    {{-- Combo offer --}}
    @if ($comboOffers->isNotEmpty())
        <dialog id="combo-dialog" class="{{ $dialog }}" aria-labelledby="combo-dialog-title">
            <form method="POST" action="{{ route('gym.members.combo.store', $member) }}" class="flex flex-col gap-4 p-6">
                @csrf
                <h2 id="combo-dialog-title" class="text-lg font-semibold text-slate-900">Assign Combo Offer</h2>
                <div><label for="combo_offer_id" class="{{ $label }}">Combo Offer</label>
                    <select id="combo_offer_id" name="combo_offer_id" required class="{{ $input }}">@foreach ($comboOffers as $combo)<option value="{{ $combo->id }}">{{ $combo->name }} · {{ $combo->membershipPlans->pluck('name')->implode(' + ') }} · ₹{{ number_format((float) $combo->total_price, 2) }}</option>@endforeach</select>
                </div>
                <div><label for="combo_start" class="{{ $label }}">Start Date</label><input id="combo_start" name="start_date" type="date" required value="{{ $latest && $latest->end_date->isFuture() ? $latest->end_date->copy()->addDay()->toDateString() : today()->toDateString() }}" class="{{ $input }}"></div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label for="combo_received" class="{{ $label }}">Amount Received</label><input id="combo_received" name="received_amount" type="number" min="0" step="0.01" class="{{ $input }}"></div>
                    <div><label for="combo_mode" class="{{ $label }}">Mode of Payment</label>
                        <select id="combo_mode" name="payment_mode" class="{{ $input }}">@foreach (AccountOptions::PAYMENT_MODES as $value => $text)<option value="{{ $value }}" @selected($value === 'CH')>{{ $text }}</option>@endforeach</select>
                    </div>
                </div>
                <div class="flex justify-end gap-2"><button type="button" data-dialog-close class="{{ $button }}">Cancel</button><button type="submit" class="{{ $primary }}">Assign</button></div>
            </form>
        </dialog>
    @endif

    {{-- Medical --}}
    <dialog id="medical-dialog" class="{{ $dialog }} max-w-2xl" aria-labelledby="medical-dialog-title">
        <form method="POST" action="{{ route('gym.members.medical.update', $member) }}" class="flex flex-col gap-4 p-6">
            @csrf
            @method('PUT')
            <h2 id="medical-dialog-title" class="text-lg font-semibold text-slate-900">Edit Medical Details</h2>
            <fieldset class="flex flex-col gap-2">
                <legend class="sr-only">Medical questions</legend>
                @foreach (MemberProfileOptions::MEDICAL_QUESTIONS as $key => $question)
                    <label class="flex items-start justify-between gap-4 text-sm text-slate-700">
                        <span>{{ $loop->iteration }}. {{ $question }}</span>
                        <span class="flex shrink-0 items-center gap-2"><input type="hidden" name="answers[{{ $key }}]" value="0"><input type="checkbox" name="answers[{{ $key }}]" value="1" @checked($medical['answers'][$key] ?? false) class="size-4 rounded border-slate-300 accent-indigo-600"> Yes</span>
                    </label>
                @endforeach
            </fieldset>
            <div><label for="medical_notes" class="{{ $label }}">Notes</label><textarea id="medical_notes" name="notes" rows="2" maxlength="2000" class="{{ $input }}">{{ $medical['notes'] ?? '' }}</textarea></div>
            <div class="flex justify-end gap-2"><button type="button" data-dialog-close class="{{ $button }}">Cancel</button><button type="submit" class="{{ $primary }}">Save</button></div>
        </form>
    </dialog>

    {{-- Emergency contact --}}
    <dialog id="emergency-dialog" class="{{ $dialog }}" aria-labelledby="emergency-dialog-title">
        <form method="POST" action="{{ route('gym.members.emergency.update', $member) }}" class="flex flex-col gap-4 p-6">
            @csrf
            @method('PUT')
            <h2 id="emergency-dialog-title" class="text-lg font-semibold text-slate-900">Emergency Contact Details</h2>
            <div><label for="emergency_name" class="{{ $label }}">Name</label><input id="emergency_name" name="name" maxlength="150" value="{{ $emergency['name'] ?? '' }}" class="{{ $input }}"></div>
            <div><label for="emergency_mobile" class="{{ $label }}">Mobile Number</label><input id="emergency_mobile" name="mobile" inputmode="numeric" pattern="\d{6,15}" maxlength="15" value="{{ $emergency['mobile'] ?? '' }}" class="{{ $input }}"></div>
            <div><label for="emergency_email" class="{{ $label }}">Email Address</label><input id="emergency_email" name="email" type="email" maxlength="255" value="{{ $emergency['email'] ?? '' }}" class="{{ $input }}"></div>
            <div><label for="emergency_relation" class="{{ $label }}">Relationship</label>
                <select id="emergency_relation" name="relation" class="{{ $input }}"><option value="">Select</option>@foreach (MemberProfileOptions::RELATIONS as $value => $text)<option value="{{ $value }}" @selected(($emergency['relation'] ?? '') === $value)>{{ $text }}</option>@endforeach</select>
            </div>
            <div class="flex justify-end gap-2"><button type="button" data-dialog-close class="{{ $button }}">Cancel</button><button type="submit" class="{{ $primary }}">Save</button></div>
        </form>
    </dialog>
</x-layouts.admin>
