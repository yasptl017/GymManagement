<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveTutorialVideoRequest;
use App\Models\TutorialVideo;
use App\Support\HelpOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * The super admin's tutorial videos, shown on every gym's Tutorial Videos page.
 */
class TutorialVideoController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:200'],
            'category' => ['nullable', Rule::in(array_keys(HelpOptions::CATEGORIES))],
            'edit' => ['nullable', 'integer'],
        ]);

        return view('admin.help.tutorials', [
            'videos' => TutorialVideo::query()
                ->when($filters['search'] ?? null, fn ($query, string $search) => $query->where('title', 'like', "%{$search}%"))
                ->when($filters['category'] ?? null, fn ($query, string $category) => $query->where('category', $category))
                ->orderBy('sort_order')->orderBy('id')->paginate(20)->withQueryString(),
            'editing' => $request->filled('edit') ? TutorialVideo::query()->findOrFail($request->integer('edit')) : null,
            'filters' => $filters,
        ]);
    }

    public function store(SaveTutorialVideoRequest $request): RedirectResponse
    {
        TutorialVideo::query()->create([...$request->validated(), 'sort_order' => $request->integer('sort_order')]);

        return redirect()->route('admin.tutorials.index')->with('status', 'Tutorial video added.');
    }

    public function update(SaveTutorialVideoRequest $request, TutorialVideo $tutorial): RedirectResponse
    {
        $tutorial->update([...$request->validated(), 'sort_order' => $request->integer('sort_order')]);

        return redirect()->route('admin.tutorials.index')->with('status', 'Tutorial video saved.');
    }

    public function destroy(TutorialVideo $tutorial): RedirectResponse
    {
        $tutorial->delete();

        return redirect()->route('admin.tutorials.index')->with('status', 'Tutorial video deleted.');
    }
}
