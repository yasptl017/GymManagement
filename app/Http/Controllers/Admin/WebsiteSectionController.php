<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PlatformPlan;
use App\Models\WebsiteLead;
use App\Models\WebsiteSection;
use App\Support\WebsiteContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * The super admin's editor for the public marketing website: section content, order and visibility.
 */
class WebsiteSectionController extends Controller
{
    public function index(): View
    {
        return view('admin.website.index', [
            'sections' => WebsiteContent::all(),
            'newLeads' => WebsiteLead::query()->unhandled()->count(),
        ]);
    }

    public function edit(string $section): View
    {
        $definition = WebsiteContent::section($section);

        return view('admin.website.edit', [
            'key' => $section,
            'definition' => $definition,
            'content' => WebsiteContent::all()[$section]['content'],
            'icons' => WebsiteContent::ICONS,
            'plans' => PlatformPlan::query()->orderBy('price')->get(['id', 'name', 'is_active']),
        ]);
    }

    public function update(Request $request, string $section): RedirectResponse
    {
        $definition = WebsiteContent::section($section);
        $imageFields = collect($definition['fields'])->where('type', 'image')->keys()->all();
        if (is_array($request->input('items'))) {
            $request->merge(['items' => collect($request->input('items'))
                ->filter(fn (mixed $item): bool => is_array($item) && collect($item)->filter(fn (mixed $value): bool => filled($value))->isNotEmpty())
                ->values()
                ->all()]);
        }
        $data = $request->validate([
            ...WebsiteContent::rules($section),
            'remove_images' => ['nullable', 'array'],
            'remove_images.*' => [Rule::in($imageFields)],
        ]);

        $row = WebsiteSection::query()->firstOrNew(['key' => $section]);
        $current = WebsiteContent::all()[$section];
        $row->content = WebsiteContent::fromInput(
            $section,
            $data,
            $current['content'],
            collect($imageFields)->mapWithKeys(fn (string $field): array => [$field => $request->file($field)])->all(),
            $data['remove_images'] ?? [],
        );
        $row->is_visible ??= $current['visible'];
        $row->sort_order ??= $current['sort_order'];
        $row->save();

        return redirect()->route('admin.website.edit', $section)->with('status', "{$definition['label']} saved.");
    }

    /**
     * Save which sections are shown and in what order.
     */
    public function layout(Request $request): RedirectResponse
    {
        $movable = collect(WebsiteContent::sections())->reject(fn (array $section): bool => $section['fixed'] ?? false)->keys()->all();
        $data = $request->validate([
            'sections' => ['required', 'array'],
            'sections.*.sort_order' => ['required', 'integer', 'min:0', 'max:999'],
            'sections.*.visible' => ['nullable', 'boolean'],
        ]);

        foreach (collect($data['sections'])->only($movable) as $key => $values) {
            WebsiteSection::query()->updateOrCreate(['key' => $key], [
                'sort_order' => $values['sort_order'],
                'is_visible' => (bool) ($values['visible'] ?? false),
            ]);
        }

        return redirect()->route('admin.website.index')->with('status', 'Page layout saved.');
    }
}
