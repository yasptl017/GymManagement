@php
    use App\Support\CatalogOptions;
    $data = $item->data ?? [];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $item->name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="mx-auto max-w-3xl bg-white p-6 text-slate-900">
    <button data-accounts-print class="mb-4 rounded-lg bg-indigo-600 px-4 py-2 text-white print:hidden">Print / Save PDF</button>
    <p class="text-sm text-slate-500">{{ $item->branch->name }}</p>
    <h1 class="mb-4 text-2xl font-semibold">{{ $item->name }}</h1>
    <dl class="mb-6 grid grid-cols-2 gap-3 text-sm sm:grid-cols-3">
        @foreach(['Trainer' => 'trainer', 'Goal' => 'goal', 'Level' => 'level', 'Days of Weeks' => 'days', 'Calories per day' => 'calories'] as $label => $key)
            <div><dt class="text-xs text-slate-500">{{ $label }}</dt><dd class="font-medium">{{ CatalogOptions::cell($item, $key) }}</dd></div>
        @endforeach
    </dl>
    @if($data['description'] ?? null)<p class="mb-6 text-sm whitespace-pre-line">{{ $data['description'] }}</p>@endif
    <h2 class="mb-2 text-lg font-semibold">Meal plan</h2>
    <ol class="list-inside list-decimal space-y-1 text-sm">
        @forelse(array_filter(preg_split('/\R/', (string) ($data['schedule'] ?? ''))) as $line)
            <li>{{ $line }}</li>
        @empty
            <li class="list-none text-slate-500">No meals added to this plan yet.</li>
        @endforelse
    </ol>
</body>
</html>
