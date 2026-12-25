@php
    use App\Support\HelpOptions;
@endphp

<x-layouts.admin title="Tutorial Videos">
    <x-slot:header>
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Tutorial Videos</h1>
            <p class="mt-1 text-sm text-slate-500">Videos every gym sees under Tutorial & Help Videos. Use YouTube, Google Drive or Vimeo links.</p>
        </div>
        <a href="#editor" class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-indigo-500">
            <x-admin.icon name="plus" class="size-4" /> Add Video
        </a>
    </x-slot:header>

    @include('gym.fitness-center.partials.errors')

    <form method="GET" class="flex flex-wrap items-end gap-3">
        <x-form.input name="search" label="Search" :value="$filters['search'] ?? null" placeholder="Video title" />
        <x-form.select name="category" label="Category" :options="HelpOptions::CATEGORIES" :value="$filters['category'] ?? null" placeholder="All categories" />
        <button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Filter</button>
        <a class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50" href="{{ route('admin.tutorials.index') }}">Reset</a>
    </form>

    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs text-slate-500 uppercase"><tr>
                <th scope="col" class="p-4">Order</th><th scope="col" class="p-4">Title</th><th scope="col" class="p-4">Category</th><th scope="col" class="p-4">Tags</th><th scope="col" class="p-4">Status</th><th scope="col" class="p-4">Action</th>
            </tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($videos as $video)
                    <tr>
                        <td class="p-4 tabular-nums">{{ $video->sort_order }}</td>
                        <td class="p-4"><a href="{{ $video->video_url }}" target="_blank" rel="noopener noreferrer" class="font-medium text-slate-900 hover:text-indigo-600">{{ $video->title }}</a><span class="block text-xs text-slate-500">{{ $video->description }}</span></td>
                        <td class="p-4">{{ HelpOptions::CATEGORIES[$video->category] ?? $video->category }}</td>
                        <td class="p-4">{{ implode(', ', $video->tags ?? []) ?: '—' }}</td>
                        <td class="p-4">{{ $video->is_active ? 'Active' : 'Hidden' }}</td>
                        <td class="p-4"><div class="flex items-center gap-3">
                            <a class="font-medium text-indigo-600" href="{{ route('admin.tutorials.index', ['edit' => $video->id]) }}#editor">Edit</a>
                            <form method="POST" action="{{ route('admin.tutorials.destroy', $video) }}">@csrf @method('DELETE')<button class="text-rose-600" data-confirm="Delete this tutorial video?">Delete</button></form>
                        </div></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-10 text-center text-slate-500">No tutorial videos yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $videos->links() }}

    <form id="editor" method="POST" action="{{ $editing ? route('admin.tutorials.update', $editing) : route('admin.tutorials.store') }}" class="flex flex-col gap-4">
        @csrf @if ($editing) @method('PUT') @endif
        <x-form.section :title="$editing ? 'Edit Tutorial Video' : 'Add Tutorial Video'" description="Shown to every gym while active." icon="document">
            <x-form.input name="title" label="Title" :value="$editing?->title" maxlength="200" required />
            <x-form.input name="video_url" label="Video Link" type="url" :value="$editing?->video_url" maxlength="500" placeholder="https://www.youtube.com/watch?v=..." required />
            <x-form.select name="category" label="Category" :options="HelpOptions::CATEGORIES" :value="$editing?->category ?? 'software'" :placeholder="null" required />
            <x-form.input name="tags" label="Tags" :value="implode(', ', $editing?->tags ?? ['Gym'])" hint="Separate tags with commas." />
            <x-form.input name="sort_order" label="Display Order" type="number" min="0" max="9999" :value="$editing?->sort_order ?? 0" />
            <label class="flex items-center gap-2 self-end pb-2 text-sm text-slate-700"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $editing?->is_active ?? true)) class="size-4 rounded border-slate-300 accent-indigo-600"> Show to gyms</label>
            <x-form.textarea name="description" label="Description" :value="$editing?->description" maxlength="1000" class="sm:col-span-2 xl:col-span-3" />
        </x-form.section>
        <div class="flex gap-3"><button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Save Video</button>
            @if ($editing)<a class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50" href="{{ route('admin.tutorials.index') }}">Cancel Edit</a>@endif
        </div>
    </form>
</x-layouts.admin>
