<x-layouts.guest title="Sign in">
    <div class="flex min-h-screen">
        {{-- Form column --}}
        <div class="flex flex-1 flex-col justify-center px-4 py-12 sm:px-6 lg:flex-none lg:px-20 xl:px-24">
            <div class="mx-auto w-full max-w-sm">
                <a href="{{ url('/') }}" class="flex items-center gap-3">
                    <span class="flex size-10 items-center justify-center rounded-lg bg-indigo-600 text-white">
                        <x-admin.icon name="dumbbell" class="size-6" stroke-width="2.25" />
                    </span>
                    <span class="text-lg font-semibold text-slate-900">{{ config('app.name') }}</span>
                </a>

                <h1 class="mt-8 text-2xl font-semibold tracking-tight text-slate-900">Sign in to your account</h1>
                <p class="mt-2 text-sm text-slate-500">Welcome back. Enter your details to continue.</p>

                @if (session('status'))
                    <div class="mt-6 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700" role="status">
                        {{ session('status') }}
                    </div>
                @endif

                <form method="POST" action="{{ route('login.store') }}" class="mt-8 flex flex-col gap-5" novalidate>
                    @csrf

                    <div class="flex flex-col gap-1.5">
                        <label for="email" class="text-sm font-medium text-slate-700">Email address</label>
                        <input
                            id="email"
                            type="email"
                            name="email"
                            value="{{ old('email') }}"
                            required
                            autofocus
                            autocomplete="username"
                            placeholder="you@example.com"
                            @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                            @class([
                                'w-full rounded-lg border bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:ring-2 focus:outline-none',
                                'border-rose-300 focus:border-rose-500 focus:ring-rose-500/20' => $errors->has('email'),
                                'border-slate-300 focus:border-indigo-500 focus:ring-indigo-500/20' => ! $errors->has('email'),
                            ])
                        >
                        @error('email')
                            <p id="email-error" class="text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label for="password" class="text-sm font-medium text-slate-700">Password</label>
                        <div class="relative">
                            <input
                                id="password"
                                type="password"
                                name="password"
                                required
                                autocomplete="current-password"
                                placeholder="••••••••"
                                @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                                @class([
                                    'w-full rounded-lg border bg-white py-2.5 pr-11 pl-3.5 text-sm text-slate-900 placeholder:text-slate-400 focus:ring-2 focus:outline-none',
                                    'border-rose-300 focus:border-rose-500 focus:ring-rose-500/20' => $errors->has('password'),
                                    'border-slate-300 focus:border-indigo-500 focus:ring-indigo-500/20' => ! $errors->has('password'),
                                ])
                            >
                            <button
                                type="button"
                                data-password-toggle="password"
                                aria-pressed="false"
                                class="group absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-slate-600"
                            >
                                <span class="sr-only">Show password</span>
                                <x-admin.icon name="eye" class="size-5 group-aria-pressed:hidden" />
                                <x-admin.icon name="eye-slash" class="hidden size-5 group-aria-pressed:block" />
                            </button>
                        </div>
                        @error('password')
                            <p id="password-error" class="text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <label class="flex items-center gap-2 text-sm text-slate-600">
                        <input type="checkbox" name="remember" value="1" @checked(old('remember')) class="size-4 rounded border-slate-300 accent-indigo-600">
                        Keep me signed in
                    </label>

                    <button type="submit" class="flex w-full items-center justify-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-indigo-500 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">
                        Sign in
                    </button>
                </form>

                <p class="mt-8 text-center text-sm text-slate-500">
                    Super admins, gym owners, trainers and members all sign in here.
                </p>
            </div>
        </div>

        {{-- Brand panel (desktop) --}}
        <div class="relative hidden flex-1 overflow-hidden bg-indigo-600 lg:flex lg:flex-col lg:justify-between lg:p-12 xl:p-16">
            <div class="absolute -top-24 -right-24 size-96 rounded-full bg-white/10"></div>
            <div class="absolute -bottom-32 -left-16 size-80 rounded-full bg-indigo-500/60"></div>

            <div class="relative flex items-center gap-2 text-sm font-medium text-indigo-100">
                <x-admin.icon name="shield" class="size-5" /> Secure sign-in
            </div>

            <div class="relative max-w-lg">
                <h2 class="text-3xl font-semibold tracking-tight text-white xl:text-4xl">Run every gym and fitness center from one place.</h2>
                <p class="mt-4 text-base text-indigo-100">Manage registrations, memberships, trainers and subscriptions with a single account.</p>

                <ul class="mt-10 grid grid-cols-2 gap-4">
                    @foreach ([['icon' => 'building', 'label' => 'Multi-gym management'], ['icon' => 'users', 'label' => 'Member tracking'], ['icon' => 'credit-card', 'label' => 'Subscription billing'], ['icon' => 'chart', 'label' => 'Growth reports']] as $feature)
                        <li class="flex items-center gap-3 rounded-xl bg-white/10 px-4 py-3 text-sm font-medium text-white">
                            <x-admin.icon :name="$feature['icon']" class="size-5 text-indigo-200" />
                            {{ $feature['label'] }}
                        </li>
                    @endforeach
                </ul>
            </div>

            <p class="relative text-xs text-indigo-200">&copy; {{ now()->year }} {{ config('app.name') }}</p>
        </div>
    </div>
</x-layouts.guest>
