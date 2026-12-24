<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Support\BranchContext;
use App\Support\PublicLinks;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * QR Codes & Links: the public links of a fitness center with their QR codes.
 */
class QrCodeController extends Controller
{
    public function index(Request $request, BranchContext $branchContext): View
    {
        $branch = $this->branch($request, $branchContext);
        $links = collect(PublicLinks::for($branch))
            ->map(fn (array $link): array => [...$link, 'svg' => $link['qr'] && $link['url'] !== null ? PublicLinks::inlineSvg($link['url']) : null]);

        return view('gym.qr-codes.index', [
            'branch' => $branch,
            'branches' => $branchContext->branches(),
            'links' => $links,
            'checkInUrl' => route('site.check-in.show', $branch->publicCode()),
        ]);
    }

    /**
     * Download the QR code of one link as an SVG image.
     */
    public function download(Request $request, BranchContext $branchContext, string $link): Response
    {
        $branch = $this->branch($request, $branchContext);
        $item = PublicLinks::for($branch)[$link] ?? null;
        abort_unless($item !== null && $item['qr'] && $item['url'] !== null, 404);

        return response(PublicLinks::svg($item['url'], 600), 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Disposition' => 'attachment; filename="'.Str::slug($branch->name.' '.$item['name']).'-qr.svg"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * The fitness center chosen on the page, else the selected one, else the first.
     */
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
