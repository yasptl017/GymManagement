@if ($c['items'])
    <section class="border-b border-slate-200 bg-white" aria-label="Highlights">
        <dl @class(['mx-auto grid max-w-7xl grid-cols-2 gap-6 px-4 py-10 sm:px-6 lg:px-8', 'md:grid-cols-3' => count($c['items']) === 3, 'md:grid-cols-4' => count($c['items']) >= 4])>
            @foreach ($c['items'] as $item)
                <div class="flex flex-col text-center">
                    <dt class="order-2 mt-1 text-sm text-slate-500">{{ $item['label'] }}</dt>
                    <dd class="text-3xl font-semibold tracking-tight text-indigo-600">{{ $item['value'] }}</dd>
                </div>
            @endforeach
        </dl>
    </section>
@endif
