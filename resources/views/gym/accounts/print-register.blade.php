<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-white p-6 text-slate-900">
    <button data-accounts-print class="mb-4 rounded-lg bg-indigo-600 px-4 py-2 text-white print:hidden">Print / Save PDF</button>
    <h1 class="mb-2 text-2xl font-semibold">{{ $title }}</h1>
    <p class="mb-4 text-sm text-slate-500">{{ $subtitle ?? (request('from') && request('to') ? request('from').' to '.request('to') : 'All Data') }}</p>
    <table class="w-full border-collapse text-left text-xs">
        <thead>
            <tr>
                @foreach($columns as $column)
                    <th class="border border-slate-300 p-2">{{ $column }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                <tr>
                    @foreach($columns as $column)
                        <td class="border border-slate-200 p-2">{{ ($row['cells'][$column] ?? '') === '' ? '—' : $row['cells'][$column] }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($columns) }}" class="border border-slate-200 p-6 text-center text-slate-500">No records for this period.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
