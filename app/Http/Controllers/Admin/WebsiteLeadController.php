<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WebsiteLead;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Demo requests sent from the public website, followed up by the super admin.
 */
class WebsiteLeadController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(array_keys(WebsiteLead::STATUSES))],
        ]);

        return view('admin.website.leads', [
            'leads' => WebsiteLead::query()
                ->when($filters['search'] ?? null, fn ($query, string $search) => $query->where(fn ($query) => $query
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('gym_name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%")))
                ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
                ->latest()->paginate(25)->withQueryString(),
            'counts' => WebsiteLead::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'filters' => $filters,
        ]);
    }

    public function update(Request $request, WebsiteLead $lead): RedirectResponse
    {
        $lead->update($request->validate([
            'status' => ['required', Rule::in(array_keys(WebsiteLead::STATUSES))],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]));

        return back()->with('status', "Demo request from {$lead->name} saved.");
    }

    public function destroy(WebsiteLead $lead): RedirectResponse
    {
        $lead->delete();

        return back()->with('status', 'Demo request deleted.');
    }
}
