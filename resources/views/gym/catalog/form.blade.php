@php
    use App\Models\Enquiry;
    use App\Support\CatalogOptions;
    $data = $item->data ?? [];
    $title = $definition['singular'].($item->exists ? ' — '.$item->name : ' Basic Information');
    $value = function (string $key, array $field) use ($item, $data, $defaults): mixed {
        $column = $field['column'] ?? null;
        $stored = match (true) {
            ! $item->exists => $defaults[$key] ?? null,
            $field['type'] === 'client' => $item->enquiry_id ? Enquiry::codeFor($item->enquiry_id) : null,
            $field['type'] === 'date' && $column => $item->{$column}?->format('Y-m-d'),
            $column !== null => $item->{$column},
            default => $data[$key] ?? null,
        };

        return is_bool($stored) ? (int) $stored : $stored;
    };
    $wide = 'sm:col-span-2 xl:col-span-3';
@endphp
<x-layouts.admin :title="$title" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div><p class="mb-1 text-xs text-slate-500">{{ $definition['title'] }}</p><h1 class="text-2xl font-semibold text-slate-900">{{ $title }}</h1></div>
        <a href="{{ route('gym.catalog.index', $kind) }}" class="text-sm font-medium text-indigo-600">Back to listing</a>
    </x-slot:header>
    @include('gym.fitness-center.partials.errors')
    <form method="POST" enctype="multipart/form-data" action="{{ $item->exists ? route('gym.catalog.update', [$kind, $item]) : route('gym.catalog.store', $kind) }}" class="space-y-6">
        @csrf @if($item->exists)@method('PUT')@endif
        <x-form.section :title="$title" icon="document">
            <x-form.select name="branch_id" label="Fitness Center" :options="$branches->pluck('name', 'id')->all()" :value="$item->branch_id ?? $selectedBranch?->id ?? $branches->first()?->id" :placeholder="null" required />
            @foreach($definition['fields'] as $key => $field)
                @php($current = $value($key, $field))
                @switch($field['type'])
                    @case('textarea')
                        <x-form.textarea :name="$key" :label="$field['label']" :value="$current" :required="$field['required'] ?? false" :hint="$field['hint'] ?? null" :rows="isset($field['max']) ? 8 : 3" :class="$wide" />
                        @break
                    @case('select')
                        <x-form.select :name="$key" :label="$field['label']" :options="CatalogOptions::options($field)" :value="$current" :required="$field['required'] ?? false" :hint="$field['hint'] ?? null" />
                        @break
                    @case('trainer')
                        <x-form.select :name="$key" :label="$field['label']" :options="$trainers" :value="$current" :required="$field['required'] ?? false" placeholder="Select Trainer" />
                        @break
                    @case('parent')
                        <x-form.select :name="$key" :label="$field['label']" :options="$parents[$key] ?? []" :value="$current" :required="$field['required'] ?? false" :hint="($parents[$key] ?? []) === [] ? 'Nothing to choose yet: add a '.strtolower(CatalogOptions::KINDS[$field['parent']]['singular']).' first.' : null" />
                        @break
                    @case('multiselect')
                        <fieldset class="{{ $wide }}"><legend class="mb-2 text-sm font-medium text-slate-700">{{ $field['label'] }} @if($field['required'] ?? false)<span class="text-rose-500">*</span>@endif</legend>
                            <div class="flex flex-wrap gap-4">@foreach($branches as $branch)<label class="inline-flex items-center gap-2 text-sm"><input type="checkbox" name="{{ $key }}[]" value="{{ $branch->id }}" @checked(in_array($branch->id, array_map('intval', (array) old($key, $current ?? [])), true)) class="size-4 accent-indigo-600">{{ $branch->name }}</label>@endforeach</div>
                            <x-form.error :name="$key" />
                        </fieldset>
                        @break
                    @case('boolean')
                        <label class="flex items-center gap-2 self-end py-2 text-sm"><input type="hidden" name="{{ $key }}" value="0"><input type="checkbox" name="{{ $key }}" value="1" @checked(old($key, $current)) class="size-4 accent-indigo-600">{{ $field['label'] }}</label>
                        @break
                    @case('image')
                        <div class="space-y-2 {{ $wide }}">
                            <p class="text-sm font-medium text-slate-700">{{ $field['label'] }}</p>
                            @if($item->image_path)<img src="{{ route('gym.catalog.image', [$kind, $item]) }}" alt="{{ $field['label'] }}" class="max-h-40 rounded-lg border border-slate-200 object-contain">@endif
                            <input type="file" name="{{ $key }}" accept="image/png,image/jpeg,image/webp" aria-label="{{ $field['label'] }}" class="w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-4 file:py-2 file:text-indigo-600">
                            <p class="text-xs text-slate-500">JPG, PNG or WebP. Maximum 2 MB. @if($item->image_path)Leave empty to keep the existing image.@endif</p><x-form.error :name="$key" />
                        </div>
                        @break
                    @case('client')
                        <x-form.input :name="$key" :label="$field['label']" :value="$current" :required="$field['required'] ?? false" :hint="$field['hint'] ?? 'The client code, e.g. ENQ-000042. Find it in My Members or the Enquiry List.'" maxlength="32" />
                        @break
                    @default
                        <x-form.input :name="$key" :label="$field['label']" :value="$current" :required="$field['required'] ?? false" :hint="$field['hint'] ?? null"
                            :type="match ($field['type']) { 'number', 'integer' => 'number', 'date' => 'date', 'datetime' => 'datetime-local', 'url' => 'url', 'email' => 'email', 'tel' => 'tel', default => 'text' }"
                            :step="match ($field['type']) { 'number' => '0.01', 'integer' => '1', default => null }" :min="in_array($field['type'], ['number', 'integer'], true) ? '0' : null" :maxlength="in_array($field['type'], ['text', 'url', 'tel'], true) ? ($field['max'] ?? ($field['type'] === 'url' ? 500 : 200)) : null" />
                @endswitch
            @endforeach
        </x-form.section>
        <div class="flex gap-3">
            <button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Save</button>
            <a href="{{ route('gym.catalog.index', $kind) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Cancel</a>
        </div>
    </form>
</x-layouts.admin>
