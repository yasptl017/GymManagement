@php
    $listUrl = route('gym.transformations.index', $trainerId ? ['trainer' => $trainerId] : []);
    $formErrors = $errors->hasAny(['branch_id', 'trainer_id', 'client_name', 'period', 'unit', 'title', 'description', 'image', 'remove_image']);
    $inputClass = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none';
@endphp

<x-layouts.admin title="Client Transformations" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('gym.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <span class="text-slate-700">Client Transformations</span>
            </nav>
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Manage Client Transformations</h1>
                <x-admin.branch-scope :branch="$selectedBranch" />
            </div>
            <p class="mt-1 text-sm text-slate-500">Share your clients' progress and the trainers behind their results.</p>
        </div>
        @if ($editing)
            <a href="{{ route('gym.transformations.index', ['create' => 1]) }}" class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-indigo-500"><x-admin.icon name="plus" class="size-4" /> Add Transformation</a>
        @else
            <button type="button" data-dialog-open="transformation-dialog" class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-indigo-500"><x-admin.icon name="plus" class="size-4" /> Add Transformation</button>
        @endif
    </x-slot:header>

    @if ($errors->any())
        <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700" role="alert">{{ $errors->first() }}</div>
    @endif

    <section class="rounded-xl border border-slate-200 bg-white">
        <form method="GET" action="{{ route('gym.transformations.index') }}" class="flex flex-wrap items-end gap-3 border-b border-slate-200 p-4">
            <div class="w-full sm:w-80">
                <label for="filter-trainer" class="mb-1 block text-xs font-medium text-slate-500">Select Trainer</label>
                <select id="filter-trainer" name="trainer" class="{{ $inputClass }}" data-submit-unless="never">
                    <option value="">All Trainers</option>
                    @foreach ($trainers as $trainer)
                        <option value="{{ $trainer->id }}" @selected($trainerId === $trainer->id)>{{ $trainer->name }} ({{ $trainer->trainerProfile->code }})</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Filter</button>
            @if ($trainerId)
                <a href="{{ route('gym.transformations.index') }}" class="px-2 py-2 text-sm font-medium text-indigo-600 hover:text-indigo-500">Reset</a>
            @endif
        </form>

        <form id="transformation-bulk-form" method="POST" action="{{ route('gym.transformations.destroy') }}" class="flex items-center justify-between gap-3 border-b border-slate-200 bg-slate-50 px-4 py-2.5">
            @csrf
            @method('DELETE')
            <span class="text-sm text-slate-500"><span data-selected-count>0</span> selected</span>
            <button type="submit" data-requires-selection disabled data-confirm="Delete the selected transformations and their images? This cannot be undone." class="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 bg-white px-3 py-1.5 text-sm font-medium text-rose-600 hover:bg-rose-50 disabled:cursor-not-allowed disabled:opacity-50"><x-admin.icon name="trash" class="size-4" /> Delete</button>
        </form>

        @if ($transformations->isEmpty())
            <div class="flex flex-col items-center gap-2 px-6 py-16 text-center">
                <x-admin.icon name="dumbbell" class="size-10 text-slate-300" />
                <p class="text-sm font-medium text-slate-900">No client transformations found</p>
                <p class="text-sm text-slate-500">{{ $trainerId ? 'Try a different trainer or branch.' : 'Add a transformation to showcase your clients\' progress.' }}</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-medium tracking-wide text-slate-500 uppercase">
                        <tr>
                            <th scope="col" class="w-10 px-4 py-3"><input type="checkbox" data-select-all aria-label="Select all transformations" class="size-4 rounded border-slate-300 accent-indigo-600"></th>
                            <th scope="col" class="px-4 py-3">Transformation Image</th>
                            <th scope="col" class="px-4 py-3">Client Name</th>
                            <th scope="col" class="px-4 py-3">Duration</th>
                            <th scope="col" class="px-4 py-3">Description</th>
                            <th scope="col" class="px-4 py-3">Trainer Details</th>
                            <th scope="col" class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($transformations as $transformation)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-4"><input type="checkbox" name="ids[]" value="{{ $transformation->id }}" form="transformation-bulk-form" data-select-row aria-label="Select {{ $transformation->client_name }}" class="size-4 rounded border-slate-300 accent-indigo-600"></td>
                                <td class="px-4 py-4">
                                    @if ($transformation->image_path)
                                        <a href="{{ route('gym.transformations.image', $transformation) }}" target="_blank" rel="noopener" aria-label="View transformation image for {{ $transformation->client_name }}">
                                            <img src="{{ route('gym.transformations.image', $transformation) }}" alt="{{ $transformation->client_name }} transformation" loading="lazy" class="h-24 w-32 rounded-lg border border-slate-200 bg-slate-50 object-contain">
                                        </a>
                                    @else
                                        <span class="flex h-24 w-32 items-center justify-center rounded-lg border border-dashed border-slate-200 bg-slate-50 text-xs text-slate-400">No image</span>
                                    @endif
                                </td>
                                <td class="min-w-40 px-4 py-4">
                                    <p class="font-medium text-slate-900">{{ $transformation->client_name }}</p>
                                    @if ($selectedBranch === null)<p class="mt-1 text-xs text-slate-500">{{ $transformation->branch->name }}</p>@endif
                                </td>
                                <td class="px-4 py-4 whitespace-nowrap text-slate-600">{{ $transformation->period }} {{ $transformation->unit }}</td>
                                <td class="min-w-64 max-w-sm px-4 py-4">
                                    <p class="font-medium break-words text-slate-900">{{ $transformation->title }}</p>
                                    <p class="mt-1 whitespace-pre-line break-words text-slate-500">{{ $transformation->description }}</p>
                                </td>
                                <td class="px-4 py-4">
                                    <p class="font-medium whitespace-nowrap text-slate-900">{{ $transformation->trainer?->name ?? 'Trainer unavailable' }}</p>
                                    <p class="mt-1 text-xs text-slate-500">{{ $transformation->trainer?->email }}</p>
                                    <p class="mt-1 text-xs whitespace-nowrap text-slate-500">{{ $transformation->trainer?->trainerProfile?->phone }}</p>
                                </td>
                                <td class="px-4 py-4 text-right"><a href="{{ route('gym.transformations.index', array_filter(['trainer' => $trainerId, 'edit' => $transformation->id])) }}" class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50"><x-admin.icon name="pencil" class="size-3.5" /> Edit</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <div class="flex flex-col gap-3 border-t border-slate-200 px-5 py-3 text-sm text-slate-500">
            <p>Total Transformations: {{ $transformations->total() }}</p>
            @if ($transformations->hasPages()){{ $transformations->links() }}@endif
        </div>
    </section>

    @include('gym.transformations.partials.form')
</x-layouts.admin>
