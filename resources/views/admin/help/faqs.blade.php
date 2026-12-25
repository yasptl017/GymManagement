@php
    use App\Support\HelpOptions;

    $selectedModule = old('module', $editing?->module);
    $moduleOptions = $filters['product'] ?? null ? array_combine(HelpOptions::MODULES[$filters['product']], HelpOptions::MODULES[$filters['product']]) : array_combine(HelpOptions::allModules(), HelpOptions::allModules());
@endphp

<x-layouts.admin title="FAQs">
    <x-slot:header>
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">FAQs</h1>
            <p class="mt-1 text-sm text-slate-500">Questions and answers every gym sees under Tutorial & Help Videos, by product and module.</p>
        </div>
        <a href="#editor" class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-indigo-500">
            <x-admin.icon name="plus" class="size-4" /> Add FAQ
        </a>
    </x-slot:header>

    @include('gym.fitness-center.partials.errors')

    <form method="GET" class="flex flex-wrap items-end gap-3">
        <x-form.input name="search" label="Search" :value="$filters['search'] ?? null" placeholder="Question" />
        <x-form.select name="product" label="Product" :options="HelpOptions::PRODUCTS" :value="$filters['product'] ?? null" placeholder="All products" />
        <x-form.select name="module" label="Module" :options="$moduleOptions" :value="$filters['module'] ?? null" placeholder="All modules" />
        <button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Filter</button>
        <a class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50" href="{{ route('admin.faqs.index') }}">Reset</a>
    </form>

    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs text-slate-500 uppercase"><tr>
                <th scope="col" class="p-4">Question</th><th scope="col" class="p-4">Product</th><th scope="col" class="p-4">Module</th><th scope="col" class="p-4">Video</th><th scope="col" class="p-4">Status</th><th scope="col" class="p-4">Action</th>
            </tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($faqs as $faq)
                    <tr>
                        <td class="p-4 font-medium text-slate-900">{{ $faq->question }}</td>
                        <td class="p-4">{{ HelpOptions::PRODUCTS[$faq->product] ?? $faq->product }}</td>
                        <td class="p-4">{{ $faq->module }}</td>
                        <td class="p-4">{{ $faq->video_url ? 'Yes' : '—' }}</td>
                        <td class="p-4">{{ $faq->is_active ? 'Active' : 'Hidden' }}</td>
                        <td class="p-4"><div class="flex items-center gap-3">
                            <a class="font-medium text-indigo-600" href="{{ route('admin.faqs.index', [...request()->except('edit'), 'edit' => $faq->id]) }}#editor">Edit</a>
                            <form method="POST" action="{{ route('admin.faqs.destroy', $faq) }}">@csrf @method('DELETE')<button class="text-rose-600" data-confirm="Delete this FAQ?">Delete</button></form>
                        </div></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-10 text-center text-slate-500">No FAQs yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $faqs->links() }}

    <form id="editor" method="POST" action="{{ $editing ? route('admin.faqs.update', $editing) : route('admin.faqs.store') }}" class="flex flex-col gap-4">
        @csrf @if ($editing) @method('PUT') @endif
        <x-form.section :title="$editing ? 'Edit FAQ' : 'Add FAQ'" description="Pick the product, then one of its modules." icon="document">
            <x-form.select name="product" label="Product" :options="HelpOptions::PRODUCTS" :value="$editing?->product ?? ($filters['product'] ?? 'admin-dashboard')" :placeholder="null" required />
            <x-form.field name="module" label="Module" :required="true">
                <select id="module" name="module" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
                    @foreach (HelpOptions::MODULES as $product => $modules)
                        <optgroup label="{{ HelpOptions::PRODUCTS[$product] }}">
                            @foreach ($modules as $module)
                                <option value="{{ $module }}" @selected($selectedModule === $module && old('product', $editing?->product) === $product)>{{ $module }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
            </x-form.field>
            <x-form.input name="sort_order" label="Display Order" type="number" min="0" max="9999" :value="$editing?->sort_order ?? 0" />
            <x-form.input name="question" label="Question" :value="$editing?->question" maxlength="300" required class="sm:col-span-2" />
            <x-form.input name="video_url" label="Video Link" type="url" :value="$editing?->video_url" maxlength="500" placeholder="Optional YouTube, Google Drive or Vimeo link" />
            <x-form.textarea name="answer" label="Answer" :value="$editing?->answer" maxlength="5000" required rows="6" class="sm:col-span-2 xl:col-span-3" hint="Each line is shown as its own line, e.g. numbered steps." />
            <label class="flex items-center gap-2 text-sm text-slate-700"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $editing?->is_active ?? true)) class="size-4 rounded border-slate-300 accent-indigo-600"> Show to gyms</label>
        </x-form.section>
        <div class="flex gap-3"><button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Save FAQ</button>
            @if ($editing)<a class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50" href="{{ route('admin.faqs.index') }}">Cancel Edit</a>@endif
        </div>
    </form>
</x-layouts.admin>
