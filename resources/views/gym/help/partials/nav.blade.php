{{-- Links between the help pages. --}}
<nav class="flex flex-wrap gap-2" aria-label="Help pages">
    @foreach ([route('gym.help.tutorials') => 'Tutorial Videos', ...collect(\App\Support\HelpOptions::PRODUCTS)->mapWithKeys(fn ($label, $key) => [route('gym.help.faqs', $key) => $label."'s FAQ's"])->all(), route('gym.help.faqs.all') => "All FAQ's"] as $url => $label)
        <a href="{{ $url }}" @class(['rounded-full px-3 py-1.5 text-sm font-medium', 'bg-indigo-600 text-white' => url()->current() === $url, 'bg-white text-slate-700 ring-1 ring-slate-200 hover:bg-slate-50' => url()->current() !== $url])>{{ $label }}</a>
    @endforeach
</nav>
