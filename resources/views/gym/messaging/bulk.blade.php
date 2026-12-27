@php
    use App\Support\MessageCenter;
    $sms = $channel === 'sms';
    $title = $sms ? 'Send Bulk Messages' : 'Extended WhatsApp';
    $action = $sms ? route('gym.sms.bulk.send') : route('gym.whatsapp-gateway.bulk.send');
    $setup = $sms ? route('gym.sms.settings') : route('gym.whatsapp-gateway.manager');
@endphp
<x-layouts.admin :title="$title" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div class="flex flex-wrap items-center gap-3"><h1 class="text-2xl font-semibold tracking-tight text-slate-900">{{ $title }}</h1><x-admin.branch-scope :branch="$selectedBranch" /></div>
        <a href="{{ $sms ? route('gym.sms.campaigns') : route('gym.whatsapp-gateway.history') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">{{ $sms ? 'Bulk Campaigns History' : 'Messages History' }}</a>
    </x-slot:header>
    @include('gym.fitness-center.partials.errors')
    @unless ($configured)
        <p class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800" role="alert">{{ $sms ? 'Add your MSG91 account in SMS Settings before sending.' : 'Link WhatsApp in the QR Manager before sending.' }} <a href="{{ $setup }}" class="font-medium underline">Set it up</a></p>
    @endunless
    <form method="POST" action="{{ $action }}" class="flex flex-col gap-4">
        @csrf
        <x-form.section :title="$sms ? 'Bulk SMS' : 'Bulk WhatsApp Messages'" :description="$sms ? 'Sends a DLT-approved MSG91 template to everyone in the group with a mobile number.' : 'Sends one message to everyone in the group, '.MessageCenter::WHATSAPP_GAP_SECONDS.' seconds apart.'" icon="chat">
            <fieldset class="flex flex-col gap-1.5 sm:col-span-2 xl:col-span-3">
                <legend class="mb-1.5 text-sm font-medium text-slate-700">Select Data Input Method</legend>
                <div class="flex flex-wrap gap-4 text-sm">
                    <label class="flex items-center gap-2"><input type="radio" name="input_method" value="selection" @checked(old('input_method', 'selection') === 'selection') class="accent-indigo-600"> Group Selection</label>
                    <label class="flex items-center gap-2"><input type="radio" name="input_method" value="manual" @checked(old('input_method') === 'manual') class="accent-indigo-600"> Manual Input</label>
                </div>
            </fieldset>
            <div data-show-if="input_method=selection" @class(['hidden' => old('input_method') === 'manual'])>
                <x-form.select name="audience" label="Send To" :options="$audiences" :value="old('audience')" placeholder="Select a group" />
            </div>
            <div data-show-if="input_method=manual" @class(['sm:col-span-2', 'hidden' => old('input_method') !== 'manual'])>
                <x-form.textarea name="mobiles" label="Mobile Numbers" :value="old('mobiles')" rows="3" maxlength="20000" hint="One per line or separated by commas. Ten-digit numbers get your default country code." />
            </div>
            @if ($sms)
                @if (($library ?? []) !== [])
                    <div class="flex flex-col gap-1.5">
                        <label for="sms_template" class="text-sm font-medium text-slate-700">SMS Template</label>
                        <select id="sms_template" data-fill-fields class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
                            <option value="">Select Template</option>
                            @foreach ($library as $saved)
                                <option data-fill="{{ json_encode(['template_id' => $saved['template_id'], 'body' => $saved['body']]) }}">{{ \App\Http\Controllers\Gym\SmsController::TEMPLATE_ROUTES[$saved['route']] ?? '' }} - {{ $saved['name'] }}</option>
                            @endforeach
                        </select>
                        <p class="text-xs text-slate-500">Fills in the template ID and message. Promotional SMS skip DND numbers and go out 10 AM to 9 PM only.</p>
                    </div>
                @endif
                <x-form.input name="template_id" label="MSG91 Template ID" :value="old('template_id', $defaultTemplate)" maxlength="40" required />
                @foreach (['var1', 'var2', 'var3'] as $variable)
                    <x-form.input :name="'variables['.$variable.']'" :label="'##'.$variable.'## value'" :value="old('variables.'.$variable)" maxlength="100" />
                @endforeach
            @endif
            <x-form.textarea name="body" :label="$sms ? 'Message Body (as approved on DLT)' : 'Message Body'" :value="old('body')" rows="5" :maxlength="$sms ? 1000 : 4000" required class="sm:col-span-2 xl:col-span-3" :hint="$sms ? 'Kept in the history and used to count credits. ##name## is each client\'s first name.' : '{name} becomes each person\'s first name and {gym} your gym\'s name.'" />
            @if ($sms)
                <p class="text-xs text-slate-500 sm:col-span-2 xl:col-span-3" data-char-count="body" data-char-limit="160" aria-live="polite"></p>
            @endif
        </x-form.section>
        <section class="rounded-xl border border-slate-200 bg-white p-5 text-sm text-slate-600">
            <h2 class="mb-2 font-semibold text-slate-900">{{ $sms ? 'Send Bulk SMS' : 'Send Bulk WhatsApp' }} : Terms & Conditions</h2>
            <ol class="list-inside list-decimal space-y-1">
                <li>Do not press the send button more than once; each press sends the whole group again.</li>
                @if ($sms)
                    <li>SMS reach only numbers that are not on DND, and credits are deducted for every SMS the operator processes.</li>
                    <li>The message must match the DLT template, or operators will reject it.</li>
                @else
                    <li>Messages leave {{ MessageCenter::WHATSAPP_GAP_SECONDS }} seconds apart to keep your number from being blocked by WhatsApp. Do not send to several groups at once.</li>
                    <li>Keep the linked phone online until every message has gone. Failed messages can be resent from Messages History.</li>
                @endif
            </ol>
            <label class="mt-3 flex items-center gap-2 font-medium text-slate-800"><input type="checkbox" name="accept_terms" value="1" class="size-4 accent-indigo-600" required> I have read the terms above.</label>
        </section>
        <div><button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500" data-confirm="Send this message to everyone selected?">{{ $sms ? 'Send SMS' : 'Send WhatsApp' }}</button></div>
    </form>
</x-layouts.admin>
