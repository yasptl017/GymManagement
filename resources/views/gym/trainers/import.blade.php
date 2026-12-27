<x-layouts.admin title="Import Trainer" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('gym.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <a href="{{ route('gym.trainers.index') }}" class="hover:text-slate-700">My Trainers</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <span class="text-slate-700">Import Trainer</span>
            </nav>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Import Trainer From Another Branch</h1>
        </div>
    </x-slot:header>

    <section class="max-w-2xl rounded-xl border border-slate-200 bg-white">
        <form method="POST" action="{{ route('gym.trainers.bulk') }}">
            @csrf
            <input type="hidden" name="action" value="import">
            <div class="border-b border-slate-200 px-5 py-4">
                <p class="text-sm text-slate-600">Pick the trainers who should also work at <span class="font-medium text-slate-900">{{ $selectedBranch->name }}</span>. They keep their own branch.</p>
                @error('ids')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
            </div>
            @if ($trainers->isEmpty())
                <p class="px-5 py-10 text-center text-sm text-slate-500">Every active trainer already works at this branch.</p>
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach ($trainers as $profile)
                        <li>
                            <label class="flex items-center gap-3 px-5 py-3 text-sm">
                                <input type="checkbox" name="ids[]" value="{{ $profile->user_id }}" class="size-4 rounded border-slate-300 accent-indigo-600">
                                <span class="font-medium text-slate-900">{{ $profile->user->name }}</span>
                                <span class="text-slate-500">{{ $profile->code }} · {{ $profile->branch?->name }} · {{ $profile->user->email }}</span>
                            </label>
                        </li>
                    @endforeach
                </ul>
            @endif
            <div class="flex justify-end gap-2 border-t border-slate-200 px-5 py-3">
                <a href="{{ route('gym.trainers.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Cancel</a>
                <button type="submit" @disabled($trainers->isEmpty()) class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500 disabled:opacity-50">Import</button>
            </div>
        </form>
    </section>
</x-layouts.admin>
