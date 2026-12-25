{{-- One FAQ: question, module, answer lines and optional video. Needs $faq. --}}
<details class="group rounded-xl border border-slate-200 bg-white">
    <summary class="flex cursor-pointer items-start justify-between gap-3 px-5 py-4">
        <span class="font-medium text-slate-900">{{ $faq->question }} <span class="text-sm font-normal text-slate-500">(From Module <span class="text-rose-600">{{ $faq->module }}</span>)</span></span>
        <x-admin.icon name="chevron-down" class="mt-0.5 size-4 shrink-0 text-slate-400 group-open:rotate-180" />
    </summary>
    <div class="flex flex-col gap-4 border-t border-slate-100 px-5 py-4 text-sm text-slate-700">
        <p>{!! nl2br(e($faq->answer)) !!}</p>
        @if ($faq->embed_url)
            <div class="max-w-md">@include('gym.help.partials.video', ['src' => $faq->embed_url, 'title' => $faq->question])</div>
        @endif
    </div>
</details>
