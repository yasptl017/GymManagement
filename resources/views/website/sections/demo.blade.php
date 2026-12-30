@php($demoErrors = $errors->getBag('demo'))
<section id="demo" class="scroll-mt-20 relative overflow-hidden bg-gradient-to-br from-indigo-700 via-indigo-600 to-violet-700 py-16 text-white sm:py-24">
    <div class="relative mx-auto grid max-w-7xl gap-10 px-4 sm:px-6 lg:grid-cols-2 lg:px-8">
        <div>
            <h2 class="text-3xl font-semibold tracking-tight text-balance sm:text-4xl">{{ $c['heading'] }}</h2>
            @if ($c['text'])
                <p class="mt-4 max-w-lg text-base leading-7 text-indigo-100">{{ $c['text'] }}</p>
            @endif
            @if ($c['points'])
                <ul class="mt-8 flex flex-col gap-3">
                    @foreach ($c['points'] as $point)
                        <li class="flex items-center gap-3 text-sm font-medium">
                            <span class="flex size-6 items-center justify-center rounded-full bg-white/15">✓</span>{{ $point }}
                        </li>
                    @endforeach
                </ul>
            @endif
            @if ($contact['phone'] || $contact['email'])
                <div class="mt-10 flex flex-col gap-3 text-sm sm:flex-row sm:gap-8">
                    @if ($contact['phone'])
                        <a href="tel:{{ preg_replace('/[^\d+]/', '', $contact['phone']) }}" class="flex items-center gap-2 hover:underline"><x-admin.icon name="phone" class="size-5" />{{ $contact['phone'] }}</a>
                    @endif
                    @if ($contact['email'])
                        <a href="mailto:{{ $contact['email'] }}" class="flex items-center gap-2 break-all hover:underline"><x-admin.icon name="chat" class="size-5" />{{ $contact['email'] }}</a>
                    @endif
                </div>
            @endif
        </div>

        <div class="rounded-2xl bg-white p-6 text-slate-900 shadow-2xl sm:p-8">
            @if (session('demo_sent'))
                <div class="flex flex-col items-center py-10 text-center" role="status">
                    <span class="flex size-14 items-center justify-center rounded-full bg-emerald-100 text-2xl text-emerald-600">✓</span>
                    <p class="mt-4 text-lg font-semibold">{{ $c['success'] }}</p>
                </div>
            @else
                <form method="POST" action="{{ route('website.leads.store') }}" class="grid gap-4 sm:grid-cols-2" novalidate>
                    @csrf
                    <div class="hidden" aria-hidden="true">
                        <label for="website">Leave this empty</label>
                        <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
                    </div>
                    @foreach ([
                        ['name', 'Your name', 'text', true, 'name'],
                        ['phone', 'Mobile number', 'tel', true, 'tel'],
                        ['gym_name', 'Gym name', 'text', false, 'organization'],
                        ['city', 'City', 'text', false, 'address-level2'],
                        ['email', 'Email', 'email', false, 'email'],
                        ['branches', 'Number of branches', 'number', false, 'off'],
                    ] as [$field, $label, $type, $required, $autocomplete])
                        <div>
                            <label for="demo-{{ $field }}" class="block text-sm font-medium text-slate-700">{{ $label }}@if ($required) <span class="text-rose-500">*</span>@endif</label>
                            <input id="demo-{{ $field }}" name="{{ $field }}" type="{{ $type }}" value="{{ old($field) }}" autocomplete="{{ $autocomplete }}" @if ($type === 'number') min="1" max="500" @endif @required($required)
                                @class(['mt-1 w-full rounded-lg border px-3 py-2.5 text-sm focus:ring-2 focus:outline-none', 'border-rose-300 focus:border-rose-500 focus:ring-rose-500/20' => $demoErrors->has($field), 'border-slate-300 focus:border-indigo-500 focus:ring-indigo-500/20' => ! $demoErrors->has($field)])
                                @if ($demoErrors->has($field)) aria-invalid="true" aria-describedby="demo-{{ $field }}-error" @endif>
                            @if ($demoErrors->has($field))
                                <p id="demo-{{ $field }}-error" class="mt-1 text-xs text-rose-600">{{ $demoErrors->first($field) }}</p>
                            @endif
                        </div>
                    @endforeach
                    <div class="sm:col-span-2">
                        <label for="demo-message" class="block text-sm font-medium text-slate-700">Message</label>
                        <textarea id="demo-message" name="message" rows="3" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none" placeholder="Tell us about your gym (optional)">{{ old('message') }}</textarea>
                        @if ($demoErrors->has('message'))
                            <p class="mt-1 text-xs text-rose-600">{{ $demoErrors->first('message') }}</p>
                        @endif
                    </div>
                    <button class="rounded-lg bg-indigo-600 px-5 py-3 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 sm:col-span-2">{{ $c['button_label'] }}</button>
                </form>
            @endif
        </div>
    </div>
</section>
