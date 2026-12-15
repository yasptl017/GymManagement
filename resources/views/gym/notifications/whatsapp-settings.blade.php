@php
    use App\Support\WhatsappOptions;

    $enabled = $errors->any() ? old('enabled_automations', []) : ($settings->enabled_automations ?? []);
    $isOn = fn (string $key): bool => in_array($key, $enabled, true);
    $salutation = old('salutation', $settings->salutation);
    $cardClass = 'flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-5';
@endphp

<x-layouts.admin title="WhatsApp Settings" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('gym.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <span>Notifications</span>
                <x-admin.icon name="chevron-right" class="size-3" />
                <span class="text-slate-700">WhatsApp Settings</span>
            </nav>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">WhatsApp Settings</h1>
            <p class="mt-1 text-sm text-slate-500">Manage automated WhatsApp triggers, templates, and delivery preferences.</p>
        </div>
    </x-slot:header>

    @if (! $settings->hasCredentials() || ! $settings->verified_at)
        <div class="flex flex-col gap-2 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 sm:flex-row sm:items-center sm:justify-between" role="alert">
            <span>WhatsApp is not connected yet, so these messages are not sent.</span>
            <a href="{{ route('gym.notifications.whatsapp-api.edit') }}" class="inline-flex items-center gap-1 font-semibold text-amber-900 hover:underline">Connect WhatsApp API <x-admin.icon name="chevron-right" class="size-4" /></a>
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700" role="alert">
            Please fix the {{ $errors->count() }} highlighted {{ Str::plural('field', $errors->count()) }} below.
        </div>
    @endif

    <form method="POST" action="{{ route('gym.notifications.whatsapp.update') }}" class="flex flex-col gap-6" autocomplete="off" novalidate>
        @csrf
        @method('PUT')

        <section class="{{ $cardClass }}">
            <h2 class="text-sm font-semibold tracking-wide text-slate-500 uppercase">Scheduled Automatic Messages</h2>
            <div class="flex flex-wrap gap-2">
                @foreach (WhatsappOptions::SCHEDULED as $key => $message)
                    @include('gym.notifications.partials.switch', ['name' => 'enabled_automations[]', 'value' => $key, 'label' => $message['label'], 'meta' => $message['time'], 'checked' => $isOn($key)])
                @endforeach
            </div>
            <x-form.error name="enabled_automations.*" />
        </section>

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-[2fr_3fr]">
            <section class="{{ $cardClass }}">
                <h2 class="text-sm font-semibold tracking-wide text-slate-500 uppercase">Event Triggered Messages</h2>
                <div class="flex flex-wrap gap-2">
                    @foreach (WhatsappOptions::EVENTS as $key => $label)
                        @include('gym.notifications.partials.switch', ['name' => 'enabled_automations[]', 'value' => $key, 'label' => $label, 'checked' => $isOn($key)])
                    @endforeach
                </div>
            </section>

            <section class="{{ $cardClass }}">
                <h2 class="text-sm font-semibold tracking-wide text-slate-500 uppercase">Important WhatsApp Settings</h2>
                <div class="flex flex-wrap gap-2">
                    @foreach (WhatsappOptions::PREFERENCES as $key => $label)
                        @include('gym.notifications.partials.switch', ['name' => 'enabled_automations[]', 'value' => $key, 'label' => $label, 'checked' => $isOn($key)])
                    @endforeach
                </div>
            </section>
        </div>

        <section class="{{ $cardClass }}">
            <h2 class="text-sm font-semibold tracking-wide text-slate-500 uppercase">Customer Salutation</h2>
            <div class="flex flex-wrap gap-2" role="radiogroup" aria-label="Customer salutation">
                @foreach (WhatsappOptions::SALUTATIONS as $option)
                    @include('gym.notifications.partials.switch', ['type' => 'radio', 'name' => 'salutation', 'value' => $option, 'label' => $option, 'checked' => $salutation === $option])
                @endforeach
            </div>
            <x-form.error name="salutation" />
            <p class="flex items-start gap-1.5 text-xs text-slate-500"><strong class="text-slate-700">Tip:</strong> This will be added to all templates.</p>
        </section>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            @foreach (WhatsappOptions::templates() as $field => $template)
                <section
                    class="{{ $cardClass }} @if ($field === 'customized_bill_template' && ! $isOn('customized_bill_creation')) hidden @endif"
                    @if ($field === 'customized_bill_template') data-show-if="enabled_automations[]=customized_bill_creation" @endif
                >
                    <h2 class="flex items-center gap-2 text-sm font-bold tracking-wide text-slate-900 uppercase">
                        <x-admin.icon :name="$template['icon']" class="size-4 text-indigo-500" /> {{ $template['title'] }}
                    </h2>
                    <dl class="grid grid-cols-[auto_1fr] gap-x-3 gap-y-0.5 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600">
                        @foreach ($template['variables'] as $variable => $meaning)
                            <dt class="font-mono text-indigo-700">{{ '{'.$variable.'}' }}</dt>
                            <dd>{{ $meaning }}</dd>
                        @endforeach
                    </dl>
                    <x-form.textarea :name="$field" :label="$template['title']" :value="$settings->{$field}" :rows="$template['rows']" :placeholder="$template['placeholder']" class="[&>label]:sr-only" />
                    <p class="text-xs text-slate-400 italic">* Variables inside { } will be replaced automatically during sending.</p>
                </section>
            @endforeach

            @foreach (WhatsappOptions::suffixMessages() as $field => $message)
                <section
                    class="{{ $cardClass }} @if ($field === 'suffix_bill_creation' && $isOn('customized_bill_creation')) hidden @endif"
                    @if ($field === 'suffix_bill_creation') data-show-if="!enabled_automations[]=customized_bill_creation" @endif
                >
                    <h2 class="flex items-center gap-2 text-sm font-bold tracking-wide text-slate-900 uppercase">
                        <x-admin.icon :name="$message['icon']" class="size-4 text-indigo-500" /> {{ $message['title'] }}
                    </h2>
                    <div>
                        <p class="mb-1 text-xs font-bold tracking-wide text-indigo-600 uppercase">Message Prefix</p>
                        <p class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm whitespace-pre-line text-slate-600">{{ str_replace(':salutation', $settings->salutation, $message['prefix']) }}</p>
                    </div>
                    <x-form.textarea :name="$field" label="Message Suffix" :value="$settings->{$field}" rows="3" :placeholder="$message['placeholder']" />
                    <p class="text-xs text-slate-500"><strong class="text-slate-700">Tip:</strong> The <strong>Suffix</strong> message will be appended immediately after the system prefix in the final WhatsApp message.</p>
                </section>
            @endforeach
        </div>

        <div class="sticky bottom-0 z-10 -mx-4 flex justify-end border-t border-slate-200 bg-white/95 px-4 py-3 backdrop-blur sm:-mx-6 sm:px-6">
            <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">Save WhatsApp Settings</button>
        </div>
    </form>
</x-layouts.admin>
