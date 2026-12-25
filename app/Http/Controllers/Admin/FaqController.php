<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveFaqRequest;
use App\Models\Faq;
use App\Support\HelpOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * The super admin's FAQs, shown on every gym's FAQ pages.
 */
class FaqController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:200'],
            'product' => ['nullable', Rule::in(array_keys(HelpOptions::PRODUCTS))],
            'module' => ['nullable', 'string', 'max:60'],
            'edit' => ['nullable', 'integer'],
        ]);

        return view('admin.help.faqs', [
            'faqs' => Faq::query()
                ->when($filters['search'] ?? null, fn ($query, string $search) => $query->where('question', 'like', "%{$search}%"))
                ->when($filters['product'] ?? null, fn ($query, string $product) => $query->where('product', $product))
                ->when($filters['module'] ?? null, fn ($query, string $module) => $query->where('module', $module))
                ->orderBy('product')->orderBy('module')->orderBy('sort_order')->orderBy('id')->paginate(25)->withQueryString(),
            'editing' => $request->filled('edit') ? Faq::query()->findOrFail($request->integer('edit')) : null,
            'filters' => $filters,
        ]);
    }

    public function store(SaveFaqRequest $request): RedirectResponse
    {
        Faq::query()->create([...$request->validated(), 'sort_order' => $request->integer('sort_order')]);

        return redirect()->route('admin.faqs.index', ['product' => $request->validated('product')])->with('status', 'FAQ added.');
    }

    public function update(SaveFaqRequest $request, Faq $faq): RedirectResponse
    {
        $faq->update([...$request->validated(), 'sort_order' => $request->integer('sort_order')]);

        return redirect()->route('admin.faqs.index', ['product' => $faq->product])->with('status', 'FAQ saved.');
    }

    public function destroy(Faq $faq): RedirectResponse
    {
        $faq->delete();

        return redirect()->route('admin.faqs.index')->with('status', 'FAQ deleted.');
    }
}
