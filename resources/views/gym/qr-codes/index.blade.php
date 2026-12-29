<x-layouts.admin title="QR Codes & Links" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('gym.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <span class="text-slate-700">QR Codes &amp; Links</span>
            </nav>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">{{ $branch->name }}</h1>
            <p class="mt-1 text-sm text-slate-500">Share these links or print their QR codes so visitors can enquire, enroll, see your gym and mark their attendance.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if ($branches->count() > 1)
                <form method="GET" action="{{ route('gym.qr-codes.index') }}" class="flex items-center gap-2">
                    <label for="branch_id" class="sr-only">Fitness center</label>
                    <select id="branch_id" name="branch_id" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach ($branches as $item)
                            <option value="{{ $item->id }}" @selected($item->is($branch))>{{ $item->name }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Show</button>
                </form>
            @endif
            <a href="{{ $checkInUrl }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-indigo-500">
                <x-admin.icon name="clock" class="size-4" /> Check(In/Out)
            </a>
        </div>
    </x-slot:header>

    <p class="text-sm text-slate-600">Click here to Mark your Attendance: the Check(In/Out) button opens the page members use to check in.</p>

    @if (\App\Support\PublicUrl::isLocal($checkInUrl))
        <div class="mt-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800" role="alert">
            <p class="font-medium">These links use a local address ({{ parse_url($checkInUrl, PHP_URL_HOST) }}), so they only open on this computer and the QR codes will not work on phones.</p>
            <p class="mt-1">On the live server, put your website address in the <code>.env</code> file, for example <code>APP_URL=https://yourgym.com</code>, then run <code>php artisan config:clear</code>. The links and QR codes then use your domain.</p>
        </div>
    @endif

    <section class="mt-4 overflow-hidden rounded-xl border border-slate-200 bg-white">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs font-medium tracking-wide text-slate-500 uppercase">
                    <tr>
                        <th scope="col" class="px-4 py-3">Link Name</th>
                        <th scope="col" class="px-4 py-3">Link</th>
                        <th scope="col" class="px-4 py-3">QR Code</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($links as $key => $link)
                        <tr>
                            <th scope="row" class="px-4 py-3 align-top font-medium text-slate-900">{{ $link['name'] }}</th>
                            <td class="px-4 py-3 align-top">
                                @if ($link['url'] === null)
                                    <p class="text-slate-500">{{ $link['missing'] ?? 'Not available.' }}</p>
                                    <a href="{{ route('gym.fitness-center.settings.edit', ['page' => 'settings', 'branch_id' => $branch->id]) }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-500">Add it in Fitness Center Settings</a>
                                @else
                                    <a href="{{ $link['url'] }}" target="_blank" rel="noopener" class="break-all text-indigo-600 hover:text-indigo-500">{{ $link['url'] }}</a>
                                    <div class="mt-2 flex flex-wrap gap-2">
                                        <button type="button" data-copy="{{ $link['url'] }}" class="inline-flex items-center gap-1 rounded-md border border-slate-300 px-2 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50">
                                            <x-admin.icon name="copy" class="size-3.5" /> <span data-copy-label>Copy Link</span>
                                        </button>
                                        @isset($link['settings'])
                                            <a href="{{ $link['settings'] }}" class="inline-flex items-center gap-1 rounded-md border border-slate-300 px-2 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50">
                                                <x-admin.icon name="settings" class="size-3.5" /> Page Settings
                                            </a>
                                        @endisset
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3 align-top">
                                @if ($link['svg'])
                                    <div class="flex items-end gap-3">
                                        <div class="size-24 shrink-0 [&>svg]:size-full" aria-hidden="true">{!! $link['svg'] !!}</div>
                                        <a href="{{ route('gym.qr-codes.download', ['link' => $key, 'branch_id' => $branch->id]) }}" class="inline-flex items-center gap-1 rounded-md bg-slate-900 px-2.5 py-1.5 text-xs font-medium text-white hover:bg-slate-700">Download QR</a>
                                    </div>
                                @elseif ($link['qr'])
                                    <span class="text-slate-500">Link not Available</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</x-layouts.admin>
