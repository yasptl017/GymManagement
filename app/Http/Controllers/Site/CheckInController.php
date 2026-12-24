<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Support\MemberCheckIn;
use App\Support\PublicSite;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * The attendance QR code: a member finds themselves by the fitness center's chosen detail and
 * checks in or out. Only an exact match is shown, and only by first name.
 */
class CheckInController extends Controller
{
    public function show(Branch $branch): View
    {
        $site = PublicSite::for($branch);

        return view('site.check-in', ['site' => $site, 'branch' => $branch, 'searchBy' => $this->searchBy($site), 'member' => null, 'value' => '']);
    }

    public function store(Request $request, Branch $branch): View|RedirectResponse
    {
        $site = PublicSite::for($branch);
        $searchBy = $this->searchBy($site);
        $data = $request->validate([
            'search_query' => ['required', 'string', 'max:120'],
            'action' => ['nullable', Rule::in(['in', 'out'])],
        ], ['search_query.required' => 'Enter your '.mb_strtolower(MemberCheckIn::SEARCH_BY[$searchBy]).'.']);

        $branchIds = $site->setting('multi_center_sessions') ? $branch->gym->branches()->pluck('id')->all() : [$branch->id];
        $matches = MemberCheckIn::find($branchIds, $searchBy, $data['search_query'], 2);

        if ($matches->count() !== 1) {
            return back()->withInput()->withErrors(['search_query' => $matches->isEmpty()
                ? 'No membership was found with this '.mb_strtolower(MemberCheckIn::SEARCH_BY[$searchBy]).'. Please contact the front desk.'
                : 'More than one membership matches. Please contact the front desk.']);
        }

        $member = $matches->first();

        if (isset($data['action'])) {
            $result = MemberCheckIn::record($member, $branch, $data['action']);

            return redirect()->route('site.check-in.show', $branch->publicCode())
                ->with($result['ok'] ? 'status' : 'warning', $result['message']);
        }

        return view('site.check-in', [
            'site' => $site,
            'branch' => $branch,
            'searchBy' => $searchBy,
            'member' => $member,
            'value' => $data['search_query'],
            'checkedIn' => MemberCheckIn::openVisit($member) !== null,
            'running' => MemberCheckIn::hasRunningMembership($member),
        ]);
    }

    private function searchBy(PublicSite $site): string
    {
        $searchBy = $site->setting('checkin_search', 'mobile');

        return isset(MemberCheckIn::SEARCH_BY[$searchBy]) ? $searchBy : 'mobile';
    }
}
