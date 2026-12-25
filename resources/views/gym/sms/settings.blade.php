@php
    use App\Support\MessagingOptions;
@endphp
<x-layouts.admin title="SMS Settings" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">SMS Settings</h1>
            <p class="mt-1 text-sm text-slate-500">Manage automated SMS triggers, templates, and delivery preferences.</p>
        </div>
        <a href="{{ route('gym.sms.help') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Help Centre</a>
    </x-slot:header>
    @include('gym.fitness-center.partials.errors')
    <form method="POST" action="{{ route('gym.sms.settings.update') }}" class="flex flex-col gap-6">
        @csrf @method('PUT')
        <x-form.section title="MSG91 Account" description="SMS go out from your own MSG91 account with your DLT-registered sender ID." icon="settings">
            <x-form.input name="auth_key" label="Auth Key" type="password" autocomplete="off" :value="null" :placeholder="$account->masked('auth_key') ?? 'Paste your MSG91 auth key'" :hint="$account->credential('auth_key') ? 'Saved. Leave empty to keep it.' : 'MSG91 › Authkey.'" :required="! $account->credential('auth_key')" />
            <x-form.input name="sender_id" label="Sender ID (DLT Header)" :value="$account->setting('sender_id')" maxlength="6" required hint="6 letters, approved on your DLT portal." />
            <x-form.input name="dlt_entity_id" label="DLT Principal Entity ID" :value="$account->setting('dlt_entity_id')" maxlength="30" />
        </x-form.section>
        <x-form.section title="Scheduled Automatic Messages" description="Switch on the messages your clients should receive." icon="bell">
            @foreach (MessagingOptions::AUTOMATIONS as $key => $automation)
                <label class="flex items-center gap-2 text-sm text-slate-700"><input type="checkbox" name="automations[]" value="{{ $key }}" @checked(in_array($key, old('automations', $settings['automations']), true)) class="size-4 accent-indigo-600"> {{ $automation['label'] }} @if ($automation['time'])<span class="text-xs text-slate-500">{{ $automation['time'] }}</span>@else<span class="text-xs text-slate-500">Event triggered</span>@endif</label>
            @endforeach
        </x-form.section>
        <x-form.section title="Templates" description="The MSG91 template ID of each DLT-approved message. Bulk and Test are used on Send Bulk Messages and below." icon="document">
            @foreach ([...collect(MessagingOptions::AUTOMATIONS)->map(fn (array $automation): string => $automation['label'])->all(), 'bulk' => 'Bulk Message', 'test' => 'Test Message'] as $key => $label)
                <x-form.input :name="'templates['.$key.']'" :label="$label.' Template ID'" :value="old('templates.'.$key, $settings['templates'][$key] ?? null)" maxlength="40" />
            @endforeach
        </x-form.section>
        <div><button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Save SMS Settings</button></div>
    </form>
    <form method="POST" action="{{ route('gym.sms.test') }}" class="flex flex-col gap-4">
        @csrf
        <x-form.section title="Send Test SMS" description="Sends one template straight away to check your account." icon="chat">
            <x-form.input name="mobile" label="Mobile Number" type="tel" maxlength="16" required />
            <x-form.input name="template_id" label="Template ID" :value="$settings['templates']['test'] ?? null" maxlength="40" required />
        </x-form.section>
        <div><button class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Send Test SMS</button></div>
    </form>
</x-layouts.admin>
