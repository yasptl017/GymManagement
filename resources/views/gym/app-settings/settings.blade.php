@php
    use App\Support\AppSettingOptions;
    $current = fn (string $key, mixed $default = null): mixed => old($key, $values[$key] ?? $default);
@endphp
<x-layouts.admin :title="$title" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header><div><p class="mb-1 text-xs text-slate-500">App Settings</p><h1 class="text-2xl font-semibold text-slate-900">{{ $title }}</h1></div></x-slot:header>
    @include('gym.fitness-center.partials.errors')
    <form method="GET" class="flex flex-wrap items-end gap-3">
        <x-form.select name="branch_id" label="Fitness Center" :options="$branches->pluck('name', 'id')->all()" :value="$branch?->id" required />
        <button class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium">Load Settings</button>
    </form>
    @if($branch)
    <form method="POST" action="{{ route('gym.app-settings.settings.update', $page) }}" enctype="multipart/form-data" class="space-y-5">
        @csrf @method('PUT')<input type="hidden" name="branch_id" value="{{ $branch->id }}">
        @if($page === 'measurements')
            <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                <div class="border-b border-slate-200 bg-slate-50 px-5 py-3 text-sm font-semibold">Operations</div>
                <div class="grid md:grid-cols-2">
                    @php
                        $additionalFrom = array_search(AppSettingOptions::ADDITIONAL_MEASUREMENTS_FROM, array_keys(AppSettingOptions::MEASUREMENTS), true);
                        $offFrom = array_search(AppSettingOptions::MEASUREMENTS_OFF_FROM, array_keys(AppSettingOptions::MEASUREMENTS), true);
                    @endphp
                    @foreach(AppSettingOptions::MEASUREMENTS as $name => $label)
                        @if($loop->index === $additionalFrom)
                            <p class="border-b border-slate-200 bg-slate-50 px-5 py-3 text-sm font-medium text-slate-600 md:col-span-2">Below fields will be displayed under Additional Details according to respective orders.</p>
                        @endif
                        <div class="flex items-center gap-4 border-b border-slate-100 px-5 py-3">
                            <label for="measurement-{{ $name }}" class="flex-1 text-sm font-medium text-slate-700">{{ $label }}</label>
                            <input type="number" name="measurements[{{ $name }}][order]" min="0" max="9999" value="{{ old('measurements.'.$name.'.order', $values[$name]['order'] ?? ($loop->index < $additionalFrom ? $loop->iteration : $loop->index - $additionalFrom + 1)) }}" aria-label="{{ $label }} order" class="w-20 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <input type="hidden" name="measurements[{{ $name }}][enabled]" value="0">
                            <input id="measurement-{{ $name }}" type="checkbox" name="measurements[{{ $name }}][enabled]" value="1" @checked(old('measurements.'.$name.'.enabled', $values[$name]['enabled'] ?? $loop->index < $offFrom)) class="size-4 accent-indigo-600">
                        </div>
                    @endforeach
                </div>
            </section>
        @elseif($page === 'permissions')
            <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-slate-500"><tr><th scope="col" class="w-3/5 px-5 py-3">Operations</th><th scope="col" class="px-5 py-3">Permissions</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach(collect($fields)->reject(fn (array $field): bool => ($field['group'] ?? null) === 'terms') as $name => $field)
                            <tr><th scope="row" class="px-5 py-4 font-medium text-slate-700">{{ $field['label'] }}@if(($field['hint'] ?? null) && ! in_array($field['type'], ['select', 'textarea'], true))<p class="mt-1 text-xs font-normal text-slate-500">{{ $field['hint'] }}</p>@endif</th><td class="px-5 py-4">
                                @include('gym.app-settings.setting-field')
                            </td></tr>
                        @endforeach
                        <tr>
                            <th scope="row" class="px-5 py-4 align-top font-medium text-slate-700">Show Customized Terms And Conditions (Visible in Customer App)</th>
                            <td class="space-y-4 px-5 py-4">
                                <p @class(['text-xs font-medium', 'text-emerald-600' => $current('show_terms_and_condition'), 'text-slate-500' => ! $current('show_terms_and_condition')])>Status: {{ $current('show_terms_and_condition') ? 'Customers will see your customized terms and conditions' : 'Turn on "Show Terms And Condition in Customer App (After Login)?" above to show these to customers' }}</p>
                                @foreach(collect($fields)->filter(fn (array $field): bool => ($field['group'] ?? null) === 'terms') as $name => $field)
                                    <div><p class="mb-1 text-sm font-medium text-slate-700">{{ $field['label'] }}:</p>@include('gym.app-settings.setting-field')</div>
                                @endforeach
                            </td>
                        </tr>
                    </tbody>
                </table>
            </section>
        @else
            <x-form.section title="Social Media And Video Link" icon="settings">
                @foreach($fields as $name => $field)
                    <x-form.input :name="$name" :label="$field['label']" :type="$field['type']" :value="$values[$name] ?? null" :maxlength="$field['type'] === 'tel' ? 25 : 2048" />
                @endforeach
            </x-form.section>
        @endif
        <button class="rounded-lg bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500">Save</button>
    </form>
    @else
        <p class="rounded-xl border border-slate-200 bg-white p-6 text-sm text-slate-500">Add a fitness center before configuring App Settings.</p>
    @endif
</x-layouts.admin>
