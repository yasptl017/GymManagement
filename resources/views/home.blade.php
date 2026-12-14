<x-layouts.guest title="Home">
    <div class="flex min-h-screen items-center justify-center px-4 py-12">
        <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-sm">
            <span class="mx-auto flex size-12 items-center justify-center rounded-full bg-indigo-50 text-indigo-600">
                <x-admin.icon name="user" class="size-6" />
            </span>
            <h1 class="mt-4 text-xl font-semibold text-slate-900">Welcome, {{ $user->name }}</h1>
            <p class="mt-1 text-sm text-slate-500">Signed in as {{ $user->role->label() }}</p>
            <p class="mt-4 text-sm text-slate-600">Your dashboard is on its way. We'll let you know when it's ready.</p>

            <form method="POST" action="{{ route('logout') }}" class="mt-6">
                @csrf
                <button type="submit" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    <x-admin.icon name="logout" class="size-4" /> Sign out
                </button>
            </form>
        </div>
    </div>
</x-layouts.guest>
