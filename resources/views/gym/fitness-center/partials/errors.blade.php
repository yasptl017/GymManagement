@if ($errors->any())
    <div class="rounded-lg border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700" role="alert">
        <p class="font-semibold">Please correct the following:</p>
        <ul class="mt-2 list-inside list-disc">
            @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
@endif
