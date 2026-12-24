@php
    use App\Support\AppSettingOptions;
    $data = $content->data ?? [];
    $title = $kind === 'services' ? 'Edit — '.$content->name : $definition[0].' Basic Information';
    $listing = $kind === 'services' ? route('gym.app-settings.content.index', ['kind' => $kind, 'branch_id' => $content->branch_id]) : route('gym.app-settings.content.index', $kind);
    $current = fn (string $name, mixed $default = null): mixed => old($name, $data[$name] ?? $default);
    $inputClass = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm';
@endphp
<x-layouts.admin :title="$title" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header><div><p class="mb-1 text-xs text-slate-500">App Settings / {{ $definition[0] }}</p><h1 class="text-2xl font-semibold text-slate-900">{{ $title }}</h1></div><a href="{{ $listing }}" class="text-sm font-medium text-indigo-600">Back to listing</a></x-slot:header>
    @include('gym.fitness-center.partials.errors')
    <form method="POST" enctype="multipart/form-data" action="{{ $content->exists ? route('gym.app-settings.content.update', [$kind, $content]) : route('gym.app-settings.content.store', $kind) }}" class="space-y-6">
        @csrf @if($content->exists)@method('PUT')@endif
        <x-form.section :title="$title" icon="settings">
            @if($kind === 'services')
                <x-form.field name="service" label="Category"><p class="py-2 text-sm font-medium text-slate-900">{{ $content->name }} <span class="font-normal text-slate-500">· {{ $content->branch->name }}</span></p></x-form.field>
            @else
                <x-form.select name="branch_id" label="Fitness Center" :options="$branches->pluck('name', 'id')->all()" :value="$content->branch_id ?? $selectedBranch?->id ?? $branches->first()?->id" required />
            @endif
            @if(! in_array($kind, ['gallery', 'services'], true))
                <x-form.input name="name" :label="$definition[0].' Name'" :value="$content->name" required maxlength="255" />
            @endif
            @if(in_array($kind, ['actions', 'quick-actions']))
                <div class="flex items-end gap-3">
                    <x-form.select name="icon" label="Add Icon" :options="$kind === 'quick-actions' ? AppSettingOptions::QUICK_ICONS : AppSettingOptions::ICONS" :value="$current('icon')" required data-app-icon class="flex-1" />
                    <img data-app-icon-preview data-icon-base="{{ asset('images/app-icons') }}" src="{{ $current('icon') ? asset('images/app-icons/'.basename($current('icon'))) : '' }}" alt="Selected icon" @class(['mb-1 size-10 object-contain', 'hidden' => ! $current('icon')])>
                </div>
                <x-form.input name="color" label="Add Colour" type="color" :value="$current('color', '#000000')" required />
            @endif
            @if(in_array($kind, ['gallery', 'banners', 'services']))
                <div class="space-y-3 sm:col-span-2 xl:col-span-3">
                    <p class="text-sm font-medium text-slate-700">{{ $kind === 'banners' ? 'Upload Banner image' : ($kind === 'services' ? 'Banner Image' : 'Upload Image') }} @if($kind !== 'services')<span class="text-rose-500">*</span>@endif</p>
                    @if($kind !== 'services')<p class="text-xs text-slate-500">Note: Dimensions of the image should be {{ $kind === 'gallery' ? '750 pixels width and 350 pixels height' : '948 pixels width and 960 pixels height' }}.</p>@endif
                    <img id="app-image-preview" src="{{ $content->image_path ? route('gym.app-settings.content.image', [$kind, $content]) : '' }}" alt="Image preview" @class(['max-h-60 max-w-full rounded-lg border border-slate-200 object-contain', 'hidden' => ! $content->image_path])>
                    <input type="file" name="image" accept="image/png,image/jpeg,image/webp,image/gif" aria-label="Upload image" data-app-image @required(! $content->image_path && $kind !== 'services') class="w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-4 file:py-2 file:text-indigo-600">
                    <p class="text-xs text-slate-500">JPG, PNG, WebP or GIF. Maximum 5 MB. {{ $content->exists ? 'Leave empty to keep the existing image.' : '' }}</p><x-form.error name="image" />
                </div>
            @endif
            @if($kind === 'gallery')
                <fieldset><legend class="mb-2 text-sm font-medium">Image Type *</legend>
                    @foreach(['gallery' => 'Gallery Image', 'offer' => 'Offer Image'] as $value => $label)<label class="mr-4 inline-flex items-center gap-2 text-sm"><input type="checkbox" name="image_types[]" value="{{ $value }}" @checked(in_array($value, $current('image_types', ['gallery']))) class="accent-indigo-600">{{ $label }}</label>@endforeach
                </fieldset>
                <x-form.select name="login_type" label="Gallery Login Screen" :options="['NUMBER_LOGIN' => 'NUMBER LOGIN', 'SLIDER_LOGIN' => 'SLIDER LOGIN']" :value="$current('login_type')" placeholder="Select Login Type" />
            @elseif($kind === 'services')
                <x-form.input name="custom_name" label="Custom Name" :value="$current('custom_name')" maxlength="255" hint="Shown in the app instead of the category name. Leave empty to use the category name." />
                <x-form.select name="destination" label="Navigate To" :options="['CLASS_LISTING' => 'Class Listing', 'MEMBERSHIP' => 'Membership Plans']" :value="$current('destination')" placeholder="— Select destination —" hint="Which screen opens in the app when this card is tapped." />
                <x-form.input name="ordering" label="Order" type="number" :value="$content->ordering" min="0" max="9999" hint="Services are listed in the app from the lowest number." />
            @endif
            @if($kind !== 'gallery')
                <label class="flex items-center gap-2 self-end py-2 text-sm"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $content->is_active)) class="size-4 accent-indigo-600">{{ $kind === 'services' ? 'Show in App' : 'Is active' }}</label>
                @if($kind === 'services')<p class="text-xs text-slate-500 sm:col-span-2 xl:col-span-3">Toggle off to hide this category from the Customer app.</p>@endif
            @endif
            @if($kind === 'banners')
                <x-form.input name="website_url" label="Website URL" type="url" :value="$current('website_url')" />
                <label class="flex items-center gap-2 text-sm"><input type="hidden" name="is_external_link" value="0"><input type="checkbox" name="is_external_link" value="1" @checked($current('is_external_link', false)) class="size-4 accent-indigo-600">Is external link</label>
            @endif
            @if(in_array($kind, ['actions', 'quick-actions', 'banners']))
                <x-form.select name="link" :label="$kind === 'banners' ? 'Link' : 'Add Link Name'" :options="AppSettingOptions::LINKS" :value="$current('link')" :required="$kind !== 'banners'" />
                @if($kind === 'banners')
                    <div><label for="categories" class="mb-2 block text-sm font-medium">Category</label><select name="categories[]" id="categories" multiple class="{{ $inputClass }}">@foreach(AppSettingOptions::CATEGORIES as $value => $label)<option value="{{ $value }}" @selected(in_array($value, $current('categories', [])))>{{ $label }}</option>@endforeach</select><p class="mt-1 text-xs text-slate-500">Hold Control, or Command on a Mac, to select more than one.</p></div>
                @endif
                <fieldset class="space-y-2 sm:col-span-2 xl:col-span-3"><legend class="mb-2 text-sm font-medium">Show the {{ strtolower($definition[0]) }} to *</legend>
                    @foreach(AppSettingOptions::AUDIENCES as $value => $label)<label class="flex items-center gap-2 text-sm text-slate-700"><input type="radio" name="audience" value="{{ $value }}" @checked($current('audience', 'Both') === $value) required class="accent-indigo-600">{{ $label }}</label>@endforeach
                </fieldset>
                <details @if($errors->hasAny(['link_id', 'action_id']) || $current('link_id') || $current('action_id')) open @endif class="group sm:col-span-2 xl:col-span-3">
                    <summary class="inline-flex cursor-pointer list-none rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"><span class="group-open:hidden">Show Optional Fields</span><span class="hidden group-open:inline">Hide Optional Fields</span></summary>
                    <div class="mt-4 grid gap-5 sm:grid-cols-2">
                        <x-form.input name="link_id" :label="$kind === 'banners' ? 'Meta Link' : 'Add Link Id'" :value="$current('link_id')" hint="For a web link or video, enter the complete https:// URL." />
                        <x-form.input name="action_id" :label="$kind === 'banners' ? 'Meta Link Id' : ($kind === 'quick-actions' ? 'Add Quick Action Item Id' : 'Add Action Id')" :value="$current('action_id')" maxlength="150" />
                    </div>
                </details>
                <x-form.input name="ordering" label="Ordering" type="number" :value="$content->ordering" min="0" max="9999" />
            @endif
        </x-form.section>
        <div class="flex flex-wrap gap-3">
            <button name="after_save" value="close" class="rounded-lg bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500">{{ $kind === 'services' ? 'Save Changes' : 'Save' }}</button>
            @if($kind !== 'services')<button name="after_save" value="add_another" class="rounded-lg border border-indigo-200 bg-indigo-50 px-5 py-2.5 text-sm font-semibold text-indigo-700 hover:bg-indigo-100">Save &amp; add another</button>@endif
            <a href="{{ $listing }}" class="rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm">Cancel</a>
        </div>
    </form>
</x-layouts.admin>
