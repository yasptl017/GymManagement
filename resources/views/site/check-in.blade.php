@php($label = \App\Support\MemberCheckIn::SEARCH_BY[$searchBy])

<x-layouts.site title="Attendance" :site="$site">
    <div class="mx-auto max-w-md rounded-2xl border border-slate-200 bg-white p-6 text-center shadow-sm">
        <h1 class="text-xl font-semibold">Mark your Attendance</h1>

        @if ($member === null)
            <p class="mt-1 text-sm text-slate-500">Enter your {{ mb_strtolower($label) }} to check in or check out.</p>

            <form method="POST" action="{{ route('site.check-in.store', $branch->publicCode()) }}" class="mt-5 flex flex-col gap-3 text-left">
                @csrf
                <x-form.input name="search_query" :label="$label" :type="$searchBy === 'email' ? 'email' : ($searchBy === 'mobile' ? 'tel' : 'text')" maxlength="120" autocomplete="off" required autofocus />
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">Search</button>
            </form>
        @else
            <p class="mt-3 text-lg">Hi <span class="font-semibold">{{ $member->customer_first_name }}</span>!</p>
            @unless ($running)
                <p class="mt-2 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-800">Your membership is not active. Please renew it at the front desk.</p>
            @endunless
            <p class="mt-2 text-sm text-slate-500">{{ $checkedIn ? 'You are checked in. Leaving now?' : 'You are not checked in yet.' }}</p>

            <form method="POST" action="{{ route('site.check-in.store', $branch->publicCode()) }}" class="mt-5 grid grid-cols-2 gap-3">
                @csrf
                <input type="hidden" name="search_query" value="{{ $value }}">
                <button type="submit" name="action" value="in" @disabled($checkedIn) class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-500 disabled:opacity-40">Check In</button>
                <button type="submit" name="action" value="out" @disabled(! $checkedIn) class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700 disabled:opacity-40">Check Out</button>
            </form>
            <a href="{{ route('site.check-in.show', $branch->publicCode()) }}" class="mt-4 inline-block text-sm text-indigo-600 hover:text-indigo-500">Not you? Search again</a>
        @endif
    </div>
</x-layouts.site>
