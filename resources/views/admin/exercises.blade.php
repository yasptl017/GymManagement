@php
    use App\Support\CatalogOptions;
@endphp

<x-layouts.admin title="General Exercise List">
    <x-slot:header>
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">General Exercise List</h1>
            <p class="mt-1 text-sm text-slate-500">Active exercises are listed for every gym under Workouts & Diet › Exercise List.</p>
        </div>
        <a href="#editor" class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-indigo-500">
            <x-admin.icon name="plus" class="size-4" /> Add Exercise
        </a>
    </x-slot:header>

    @include('gym.fitness-center.partials.errors')

    <form method="GET" class="flex flex-wrap items-end gap-3">
        <x-form.input name="search" label="Search" :value="$filters['search'] ?? null" placeholder="Exercise name" />
        <x-form.select name="body_part" label="Body Part" :options="CatalogOptions::BODY_PARTS" :value="$filters['body_part'] ?? null" placeholder="All body parts" />
        <button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Filter</button>
        <a class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50" href="{{ route('admin.exercises.index') }}">Reset</a>
    </form>

    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs text-slate-500 uppercase"><tr>
                @foreach(['Id', 'Exercise Image', 'Exercise Name', 'Exercise Type', 'Body Part', 'Status', 'Action'] as $heading)<th scope="col" class="p-4">{{ $heading }}</th>@endforeach
            </tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($exercises as $exercise)
                    <tr>
                        <td class="p-4 tabular-nums">{{ $exercise->id }}</td>
                        <td class="p-4">@if($exercise->image_path)<img src="{{ route('admin.exercises.image', $exercise) }}" alt="" class="size-10 rounded object-cover">@else<span class="text-slate-400">—</span>@endif</td>
                        <td class="p-4 font-medium text-slate-900">{{ $exercise->name }}</td>
                        <td class="p-4">{{ CatalogOptions::cell($exercise, 'exercise_type') }}</td>
                        <td class="p-4">{{ CatalogOptions::cell($exercise, 'body_part') }}</td>
                        <td class="p-4">{{ $exercise->is_active ? 'Active' : 'Hidden' }}</td>
                        <td class="p-4"><div class="flex items-center gap-3">
                            <a class="font-medium text-indigo-600" href="{{ route('admin.exercises.index', ['edit' => $exercise->id]) }}#editor">Edit</a>
                            <form method="POST" action="{{ route('admin.exercises.destroy', $exercise) }}">@csrf @method('DELETE')<button class="text-rose-600" data-confirm="Delete this exercise?">Delete</button></form>
                        </div></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="p-10 text-center text-slate-500">No general exercises yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $exercises->links() }}

    <form id="editor" method="POST" enctype="multipart/form-data" action="{{ $editing ? route('admin.exercises.update', $editing) : route('admin.exercises.store') }}" class="flex flex-col gap-4">
        @csrf @if ($editing) @method('PUT') @endif
        <x-form.section :title="$editing ? 'Edit Exercise' : 'Add Exercise'" description="Shown to every gym while active." icon="dumbbell">
            <x-form.input name="name" label="Exercise Name" :value="$editing?->name" maxlength="200" required />
            <x-form.select name="exercise_type" label="Exercise Type" :options="CatalogOptions::EXERCISE_TYPES" :value="$editing?->data['exercise_type'] ?? null" required />
            <x-form.select name="body_part" label="Body Part" :options="CatalogOptions::BODY_PARTS" :value="$editing?->data['body_part'] ?? null" required />
            <x-form.input name="video_url" label="Video URL" type="url" :value="$editing?->data['video_url'] ?? null" maxlength="500" />
            <x-form.field name="image" label="Exercise Image" hint="JPG, PNG or WebP. Maximum 2 MB."><input id="image" type="file" name="image" accept="image/png,image/jpeg,image/webp" class="w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-4 file:py-2 file:text-indigo-600"></x-form.field>
            <label class="flex items-center gap-2 self-end pb-2 text-sm text-slate-700"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $editing?->is_active ?? true)) class="size-4 rounded border-slate-300 accent-indigo-600"> Show to gyms</label>
            <x-form.textarea name="instructions" label="Instructions" :value="$editing?->data['instructions'] ?? null" class="sm:col-span-2 xl:col-span-3" />
        </x-form.section>
        <div class="flex gap-3"><button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Save Exercise</button>
            @if ($editing)<a class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50" href="{{ route('admin.exercises.index') }}">Cancel Edit</a>@endif
        </div>
    </form>
</x-layouts.admin>
