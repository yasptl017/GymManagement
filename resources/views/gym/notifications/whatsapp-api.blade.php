@php
    $isConnected = $settings->hasCredentials() && $settings->verified_at !== null;
    $step = 'flex size-6 shrink-0 items-center justify-center rounded-full bg-indigo-600 text-xs font-semibold text-white';
    $link = 'font-medium text-indigo-600 underline decoration-indigo-200 underline-offset-2 hover:text-indigo-500';
@endphp

<x-layouts.admin title="WhatsApp API" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('gym.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <span>Notifications</span>
                <x-admin.icon name="chevron-right" class="size-3" />
                <span class="text-slate-700">WhatsApp API</span>
            </nav>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">WhatsApp API</h1>
            <p class="mt-1 text-sm text-slate-500">Connect your own WhatsApp Business number through Meta's WhatsApp Cloud API.</p>
        </div>
        <a href="{{ route('gym.notifications.whatsapp.edit') }}" class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
            WhatsApp Settings
        </a>
    </x-slot:header>

    @if (session('whatsapp_error'))
        <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700" role="alert">{{ session('whatsapp_error') }}</div>
    @endif

    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(0,1.1fr)]">
        <div class="flex flex-col gap-6">
            {{-- Status --}}
            <section @class([
                'flex items-start gap-3 rounded-xl border p-5',
                'border-emerald-200 bg-emerald-50' => $isConnected,
                'border-slate-200 bg-white' => ! $isConnected,
            ])>
                <span @class([
                    'mt-1 size-2.5 shrink-0 rounded-full',
                    'bg-emerald-500' => $isConnected,
                    'bg-amber-400' => ! $isConnected && $settings->hasCredentials(),
                    'bg-slate-300' => ! $settings->hasCredentials(),
                ])></span>
                <div class="min-w-0 flex-1">
                    @if ($isConnected)
                        <p class="font-semibold text-emerald-900">Connected</p>
                        <p class="text-sm text-emerald-800">{{ $settings->verified_name }} · {{ $settings->display_phone_number }}</p>
                        <p class="text-xs text-emerald-700">Last checked {{ $settings->verified_at->diffForHumans() }}</p>
                    @elseif ($settings->hasCredentials())
                        <p class="font-semibold text-slate-900">Not verified</p>
                        <p class="text-sm text-slate-500">Credentials are saved but WhatsApp has not accepted them yet.</p>
                    @else
                        <p class="font-semibold text-slate-900">Not connected</p>
                        <p class="text-sm text-slate-500">Follow the steps on this page, then save your credentials below.</p>
                    @endif
                </div>
                @if ($settings->hasCredentials())
                    <form method="POST" action="{{ route('gym.notifications.whatsapp-api.verify') }}">
                        @csrf
                        <button type="submit" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Check connection</button>
                    </form>
                @endif
            </section>

            {{-- Credentials --}}
            <form method="POST" action="{{ route('gym.notifications.whatsapp-api.update') }}" autocomplete="off" novalidate>
                @csrf
                @method('PUT')
                <section class="rounded-xl border border-slate-200 bg-white">
                    <div class="border-b border-slate-200 px-5 py-4">
                        <h2 class="text-base font-semibold text-slate-900">Cloud API Credentials</h2>
                        <p class="text-sm text-slate-500">Copied from your Meta app. The token is stored encrypted.</p>
                    </div>
                    <div class="flex flex-col gap-4 p-5">
                        <x-form.input name="phone_number_id" label="Phone Number ID" :value="$settings->phone_number_id" placeholder="e.g. 106540352242922" inputmode="numeric" hint="Step 3 — under WhatsApp › API Setup." required />
                        <x-form.input name="business_account_id" label="WhatsApp Business Account ID" :value="$settings->business_account_id" placeholder="e.g. 102290129340398" inputmode="numeric" hint="Step 3 — shown next to the phone number ID. Needed later for managing templates." />
                        <x-form.input
                            name="access_token"
                            label="Permanent Access Token"
                            type="password"
                            :value="null"
                            :placeholder="$settings->maskedAccessToken() ?? 'EAAG...'"
                            :hint="filled($settings->access_token) ? 'A token is saved. Leave empty to keep it, or paste a new one to replace it.' : 'Step 4 — the system user token. It is shown only once in Meta, so paste it here straight away.'"
                            :required="blank($settings->access_token)"
                        />
                        <x-form.input name="api_version" label="Graph API Version" :value="$settings->api_version" placeholder="v23.0" hint="Keep the default unless Meta retires it." required class="max-w-40" />
                    </div>
                    <div class="flex justify-end border-t border-slate-200 px-5 py-3">
                        <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">Save &amp; Verify</button>
                    </div>
                </section>
            </form>

            {{-- Test message --}}
            <form method="POST" action="{{ route('gym.notifications.whatsapp-api.test') }}" autocomplete="off" novalidate>
                @csrf
                <section class="rounded-xl border border-slate-200 bg-white">
                    <div class="border-b border-slate-200 px-5 py-4">
                        <h2 class="text-base font-semibold text-slate-900">Send a Test Message</h2>
                        <p class="text-sm text-slate-500">Sends an approved template. Every new WhatsApp account has the <code class="rounded bg-slate-100 px-1 text-xs">hello_world</code> template.</p>
                    </div>
                    <div class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-2">
                        <x-form.input name="test_phone" label="Mobile Number" type="tel" placeholder="+91 98250 11224" hint="With country code. 10-digit numbers get +{{ config('services.whatsapp.default_country_code') }}." required class="sm:col-span-2" />
                        <x-form.input name="test_template" label="Template Name" value="hello_world" required />
                        <x-form.input name="test_language" label="Language Code" value="en_US" required />
                    </div>
                    <div class="flex justify-end border-t border-slate-200 px-5 py-3">
                        <button type="submit" @disabled(! $settings->hasCredentials()) class="inline-flex items-center justify-center rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-2 text-sm font-medium text-indigo-700 hover:bg-indigo-100 disabled:cursor-not-allowed disabled:opacity-50">Send Test Message</button>
                    </div>
                </section>
            </form>
        </div>

        {{-- Instructions --}}
        <section class="rounded-xl border border-slate-200 bg-white">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="text-base font-semibold text-slate-900">How to get your WhatsApp API keys</h2>
                <p class="text-sm text-slate-500">About 20 minutes. You need a Facebook account and a phone number that can receive an SMS or call.</p>
            </div>

            <ol class="flex flex-col gap-5 p-5 text-sm text-slate-700">
                <li class="flex gap-3">
                    <span class="{{ $step }}">1</span>
                    <div class="flex flex-col gap-1">
                        <p class="font-semibold text-slate-900">Create a Meta Business portfolio</p>
                        <p>Go to <a href="https://business.facebook.com" target="_blank" rel="noopener noreferrer" class="{{ $link }}">business.facebook.com</a> and create a business portfolio with your gym's legal name. Verifying the business later (Settings › Business info) raises your daily message limit.</p>
                    </div>
                </li>
                <li class="flex gap-3">
                    <span class="{{ $step }}">2</span>
                    <div class="flex flex-col gap-1">
                        <p class="font-semibold text-slate-900">Create a Meta app with WhatsApp</p>
                        <p>Open <a href="https://developers.facebook.com/apps" target="_blank" rel="noopener noreferrer" class="{{ $link }}">developers.facebook.com/apps</a> › <strong>Create app</strong>. Choose the use case <strong>Connect with customers through WhatsApp</strong> (or app type <strong>Business</strong>), and link it to the business portfolio from step 1.</p>
                    </div>
                </li>
                <li class="flex gap-3">
                    <span class="{{ $step }}">3</span>
                    <div class="flex flex-col gap-1">
                        <p class="font-semibold text-slate-900">Add your phone number and copy its IDs</p>
                        <p>In the app, open <strong>WhatsApp › API Setup</strong>. Click <strong>Add phone number</strong>, enter your gym's display name and number, and verify it with the code Meta sends.</p>
                        <p>Then copy the <strong>Phone number ID</strong> and <strong>WhatsApp Business Account ID</strong> shown on that page into the form.</p>
                        <p class="rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">The number must not be in use on the WhatsApp or WhatsApp Business app. Delete that account first, or use a new number.</p>
                    </div>
                </li>
                <li class="flex gap-3">
                    <span class="{{ $step }}">4</span>
                    <div class="flex flex-col gap-1">
                        <p class="font-semibold text-slate-900">Create a permanent access token</p>
                        <p>The token on the API Setup page expires in 24 hours, so create one that does not:</p>
                        <ol class="ml-4 list-[lower-alpha] space-y-0.5">
                            <li>Open <a href="https://business.facebook.com/settings/system-users" target="_blank" rel="noopener noreferrer" class="{{ $link }}">Business settings › Users › System users</a> and <strong>Add</strong> a system user with the <strong>Admin</strong> role.</li>
                            <li>Click <strong>Assign assets</strong>: give it <strong>Full control</strong> of your app and of your WhatsApp account.</li>
                            <li>Click <strong>Generate new token</strong>, pick your app, set expiry to <strong>Never</strong>, and tick <code class="rounded bg-slate-100 px-1 text-xs">whatsapp_business_messaging</code> and <code class="rounded bg-slate-100 px-1 text-xs">whatsapp_business_management</code>.</li>
                            <li>Copy the token straight away — Meta shows it only once — and paste it into <strong>Permanent Access Token</strong>.</li>
                        </ol>
                    </div>
                </li>
                <li class="flex gap-3">
                    <span class="{{ $step }}">5</span>
                    <div class="flex flex-col gap-1">
                        <p class="font-semibold text-slate-900">Add a payment method</p>
                        <p>In <a href="https://business.facebook.com/wa/manage/home/" target="_blank" rel="noopener noreferrer" class="{{ $link }}">WhatsApp Manager</a> › <strong>Payment methods</strong>, add a card. Meta charges per template message it delivers; see <a href="https://developers.facebook.com/docs/whatsapp/pricing" target="_blank" rel="noopener noreferrer" class="{{ $link }}">WhatsApp pricing</a>.</p>
                    </div>
                </li>
                <li class="flex gap-3">
                    <span class="{{ $step }}">6</span>
                    <div class="flex flex-col gap-1">
                        <p class="font-semibold text-slate-900">Save, verify and send a test</p>
                        <p>Click <strong>Save &amp; Verify</strong>. When the status turns <strong>Connected</strong>, send the <code class="rounded bg-slate-100 px-1 text-xs">hello_world</code> test to your own mobile.</p>
                    </div>
                </li>
                <li class="flex gap-3">
                    <span class="{{ $step }}">7</span>
                    <div class="flex flex-col gap-1">
                        <p class="font-semibold text-slate-900">Get your message templates approved</p>
                        <p>WhatsApp delivers a business-started message (birthday, expiry reminders, bills) only if it uses a template Meta has approved. Free text is allowed only within 24 hours of the customer messaging you.</p>
                        <p>Create a template for each message in <strong>WhatsApp Manager › Message templates</strong>, in the <strong>Utility</strong> category for reminders and bills. Approval usually takes minutes to a day.</p>
                    </div>
                </li>
            </ol>

            <div class="border-t border-slate-200 bg-slate-50 px-5 py-4 text-xs text-slate-600">
                <p class="font-semibold text-slate-800">Common errors</p>
                <ul class="mt-1 list-disc space-y-0.5 pl-4">
                    <li><strong>Invalid OAuth access token</strong> — the token expired or was copied incompletely. Repeat step 4.</li>
                    <li><strong>Unsupported get request / object does not exist</strong> — the phone number ID is wrong, or the token's system user is not assigned the WhatsApp account.</li>
                    <li><strong>Recipient phone number not in allowed list</strong> — you are still on Meta's test number; add your mobile under API Setup › To, or finish step 3 with your own number.</li>
                    <li><strong>Template name does not exist in the translation</strong> — check the template name and language code match WhatsApp Manager exactly.</li>
                </ul>
            </div>
        </section>
    </div>
</x-layouts.admin>
