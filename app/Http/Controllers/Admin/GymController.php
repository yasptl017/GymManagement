<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\DemoGyms;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GymController extends Controller
{
    /**
     * List all registered gyms and fitness centers.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');

        $gyms = DemoGyms::all()
            ->when($search !== '', fn ($gyms) => $gyms->filter(
                fn (array $gym): bool => str_contains(strtolower($gym['name'].' '.$gym['owner'].' '.$gym['city']), strtolower($search))
            ))
            ->when($status !== '', fn ($gyms) => $gyms->where('status', $status))
            ->values();

        return view('admin.gyms.index', [
            'gyms' => $gyms,
            'search' => $search,
            'status' => $status,
        ]);
    }
}
