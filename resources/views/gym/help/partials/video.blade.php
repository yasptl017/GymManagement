{{-- A video player for a help item. Needs $src and $title. --}}
<div class="aspect-video overflow-hidden rounded-lg bg-slate-100">
    <iframe src="{{ $src }}" title="{{ $title }}" class="size-full" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" allow="accelerometer; encrypted-media; gyroscope; picture-in-picture; fullscreen" allowfullscreen></iframe>
</div>
