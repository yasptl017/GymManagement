{{-- "This v/s That" date ranges, with a client rep per side when $repOptions is given. Needs $sides. --}}
@foreach (['this' => 'This', 'that' => 'That'] as $side => $label)
    <fieldset class="flex flex-wrap items-end gap-2 rounded-lg border border-slate-200 px-3 pt-1 pb-3">
        <legend class="px-1 text-xs font-semibold text-slate-600">{{ $label }}</legend>
        <x-form.input :name="$side.'_from'" label="From" type="date" :value="$sides[$side]['from']->toDateString()" class="w-40" />
        <x-form.input :name="$side.'_to'" label="To" type="date" :value="$sides[$side]['to']->toDateString()" class="w-40" />
        @isset($repOptions)
            <x-form.select :name="$side.'_rep'" label="Client Rep" :options="$repOptions" :value="$sides[$side]['rep']" placeholder="All Staff" class="w-44" />
        @endisset
    </fieldset>
@endforeach
