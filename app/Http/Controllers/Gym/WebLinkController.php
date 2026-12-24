<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Support\AppSettingOptions;
use App\Support\BranchContext;
use App\Support\WebLinks;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Page Settings: the buttons of a fitness center's Self Service QR page.
 */
class WebLinkController extends Controller
{
    public function edit(Request $request, BranchContext $branchContext): View
    {
        $branch = $this->branch($request, $branchContext);

        return view('gym.qr-codes.page-settings', [
            'branch' => $branch,
            'branches' => $branchContext->branches(),
            'links' => WebLinks::for($branch),
            'types' => WebLinks::TYPES,
            'icons' => AppSettingOptions::QUICK_ICONS,
            'visibility' => WebLinks::VISIBILITY,
        ]);
    }

    /**
     * Save the buttons in the order shown, leaving out the selected ones when deleting.
     */
    public function update(Request $request, BranchContext $branchContext): RedirectResponse
    {
        $branch = $this->branch($request, $branchContext);
        $data = $request->validate([
            'action' => ['required', Rule::in(['save', 'delete'])],
            'links' => ['present', 'array', 'max:'.WebLinks::MAX_LINKS],
            'links.*.selected' => ['sometimes', 'boolean'],
            'links.*.name' => ['required', 'string', 'max:100'],
            'links.*.type' => ['required', Rule::in(array_keys(WebLinks::TYPES))],
            'links.*.icon' => ['required', Rule::in(array_keys(AppSettingOptions::QUICK_ICONS))],
            'links.*.url' => ['nullable', 'url:http,https', 'max:2048'],
            'links.*.visibility' => ['required', Rule::in(array_keys(WebLinks::VISIBILITY))],
        ], [
            'links.*.name.required' => 'Enter a name for every link.',
            'links.*.url.url' => 'Enter a full web address starting with https://.',
        ]);

        $links = collect($data['links'] ?? [])
            ->reject(fn (array $link): bool => $data['action'] === 'delete' && ! empty($link['selected']))
            ->map(fn (array $link): array => [
                'name' => $link['name'],
                'type' => $link['type'],
                'icon' => $link['icon'],
                'url' => $link['url'] ?? null,
                'visibility' => $link['visibility'],
            ])
            ->values()
            ->all();

        if ($data['action'] === 'delete' && count($links) === count($data['links'] ?? [])) {
            return back()->withInput()->withErrors(['links' => 'Select the links to delete.']);
        }

        WebLinks::save($branch, $links);

        return redirect()->route('gym.qr-codes.page-settings.edit', ['branch_id' => $branch->id])
            ->with('status', $data['action'] === 'delete' ? 'Selected links deleted.' : 'Page settings saved.');
    }

    private function branch(Request $request, BranchContext $branchContext): Branch
    {
        $branchContext->gymOrFail();
        $branches = $branchContext->branches();
        $branch = $request->filled('branch_id')
            ? $branches->firstWhere('id', $request->integer('branch_id'))
            : ($branchContext->selected() ?? $branches->first());

        abort_if($branch === null, 404);

        return $branch;
    }
}
