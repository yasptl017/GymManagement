<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\TutorialVideo;
use App\Support\HelpOptions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * The Tutorial & Help Videos pages: the super admin's tutorial videos and FAQs, read-only.
 */
class HelpController extends Controller
{
    /**
     * Tutorial videos, searchable and filtered by category.
     */
    public function tutorials(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:200'],
            'category' => ['nullable', Rule::in(array_keys(HelpOptions::CATEGORIES))],
        ]);

        return view('gym.help.tutorials', [
            'videos' => TutorialVideo::query()->published()
                ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $query->where(fn (Builder $query) => $query
                    ->where('title', 'like', "%{$search}%")->orWhere('description', 'like', "%{$search}%")))
                ->when($filters['category'] ?? null, fn (Builder $query, string $category) => $query->where('category', $category))
                ->get(),
            'filters' => $filters,
        ]);
    }

    /**
     * One product's FAQs: its modules as cards, then the chosen module's questions.
     */
    public function faqs(Request $request, string $product): View
    {
        abort_unless(array_key_exists($product, HelpOptions::PRODUCTS), 404);
        $filters = $request->validate([
            'module' => ['nullable', Rule::in(HelpOptions::MODULES[$product])],
            'search' => ['nullable', 'string', 'max:200'],
        ]);
        $published = Faq::query()->published()->where('product', $product);

        return view('gym.help.faqs', [
            'product' => $product,
            'counts' => (clone $published)->toBase()->selectRaw('module, count(*) as total')->groupBy('module')->pluck('total', 'module'),
            'faqs' => ($filters['module'] ?? null) || ($filters['search'] ?? null)
                ? $this->search($published, $filters['search'] ?? null)->when($filters['module'] ?? null, fn (Builder $query, string $module) => $query->where('module', $module))->get()
                : collect(),
            'filters' => $filters,
        ]);
    }

    /**
     * Every FAQ, grouped by product, searchable by product, question or module.
     */
    public function allFaqs(Request $request): View
    {
        $search = $request->validate(['search' => ['nullable', 'string', 'max:200']])['search'] ?? null;

        return view('gym.help.all-faqs', [
            'groups' => $this->search(Faq::query()->published(), $search)->get()
                ->sortBy(fn (Faq $faq): int => (int) array_search($faq->product, array_keys(HelpOptions::PRODUCTS), true))
                ->groupBy('product'),
            'search' => $search,
        ]);
    }

    /**
     * @param  Builder<Faq>  $query
     * @return Builder<Faq>
     */
    private function search(Builder $query, ?string $search): Builder
    {
        if ($search === null || $search === '') {
            return $query;
        }

        $products = collect(HelpOptions::PRODUCTS)->filter(fn (string $label): bool => str_contains(mb_strtolower($label), mb_strtolower($search)))->keys()->all();

        return $query->where(fn (Builder $query) => $query->where('question', 'like', "%{$search}%")
            ->orWhere('answer', 'like', "%{$search}%")
            ->orWhere('module', 'like', "%{$search}%")
            ->orWhereIn('product', $products));
    }
}
