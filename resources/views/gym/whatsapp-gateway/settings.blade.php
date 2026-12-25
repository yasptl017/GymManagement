@php
    use App\Support\MessagingOptions;
@endphp
<x-layouts.admin title="WhatsApp (Third Party) Settings" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div><h1 class="text-2xl font-semibold tracking-tight text-slate-900">WhatsApp Settings</h1><p class="mt-1 text-sm text-slate-500">Automatic messages sent through the QR-linked WhatsApp number.</p></div>
        <a href="{{ route('gym.whatsapp-gateway.manager') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">QR Manager</a>
    </x-slot:header>
    @include('gym.fitness-center.partials.errors')
    <form method="POST" action="{{ route('gym.whatsapp-gateway.settings.update') }}" class="flex flex-col gap-6">
        @csrf @method('PUT')
        <x-form.section title="Automatic Messages" description="{name}, {plan}, {end_date}, {balance} and {gym} are filled in for each client." icon="bell">
            @foreach (MessagingOptions::AUTOMATIONS as $key => $automation)
                <div class="flex flex-col gap-2 sm:col-span-2 xl:col-span-3">
                    <label class="flex items-center gap-2 text-sm font-medium text-slate-700"><input type="checkbox" name="automations[]" value="{{ $key }}" @checked(in_array($key, old('automations', $settings['automations']), true)) class="size-4 accent-indigo-600"> {{ $automation['label'] }} <span class="text-xs font-normal text-slate-500">{{ $automation['time'] ?? 'Event triggered' }}</span></label>
                    <textarea name="templates[{{ $key }}]" rows="2" maxlength="1000" required aria-label="{{ $automation['label'] }} message" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">{{ old('templates.'.$key, $settings['templates'][$key]) }}</textarea>
                </div>
            @endforeach
        </x-form.section>
        <div><button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Save WhatsApp Settings</button></div>
    </form>
</x-layouts.admin>
