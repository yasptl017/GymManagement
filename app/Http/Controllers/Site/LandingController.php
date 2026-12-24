<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\AppContent;
use App\Models\Branch;
use App\Models\TrainerProfile;
use App\Support\FitnessCenterOptions;
use App\Support\PublicLinks;
use App\Support\PublicSite;
use App\Support\WebLinks;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * A branch's public pages: the landing page (light or dark), packages, trainers, about,
 * rules and notices, the app download page and the Self Service QR page.
 */
class LandingController extends Controller
{
    public function home(Request $request, Branch $branch): View
    {
        $site = PublicSite::for($branch);

        return view('site.home', [
            ...$this->shared($request, $site),
            'offers' => $site->images('offer'),
            'gallery' => $site->images('gallery'),
            'video' => $site->social()['video_link'] ?? $site->social()['youtube_link'] ?? null,
        ]);
    }

    public function packages(Request $request, Branch $branch): View
    {
        $site = PublicSite::for($branch);

        return view('site.packages', [...$this->shared($request, $site), 'packages' => $site->packages()]);
    }

    public function trainers(Request $request, Branch $branch): View
    {
        $site = PublicSite::for($branch);

        return view('site.trainers', [...$this->shared($request, $site), 'trainers' => $site->trainers()]);
    }

    public function about(Request $request, Branch $branch): View
    {
        $site = PublicSite::for($branch);
        $profile = $branch->profile ?? [];

        return view('site.about', [
            ...$this->shared($request, $site),
            'description' => $profile['description'] ?? null,
            'facilities' => array_values(array_intersect(FitnessCenterOptions::FACILITIES, $profile['facilities'] ?? [])),
        ]);
    }

    public function announcements(Request $request, Branch $branch, string $kind): View
    {
        abort_unless(in_array($kind, ['rules', 'notices'], true), 404);
        $site = PublicSite::for($branch);

        return view('site.announcements', [
            ...$this->shared($request, $site),
            'heading' => FitnessCenterOptions::ANNOUNCEMENTS[$kind],
            'items' => $site->announcements($kind),
        ]);
    }

    public function app(Branch $branch): View
    {
        $site = PublicSite::for($branch);
        $stores = collect(['android' => 'Get it on Google Play', 'ios' => 'Download on the App Store'])
            ->map(fn (string $label, string $store): array => ['label' => $label, 'url' => PublicLinks::for($branch)[$store]['url']])
            ->filter(fn (array $store): bool => $store['url'] !== null)
            ->map(fn (array $store): array => [...$store, 'qr' => PublicLinks::inlineSvg($store['url'], 140)]);

        return view('site.app', ['site' => $site, 'branch' => $branch, 'stores' => $stores]);
    }

    public function selfService(Branch $branch): View
    {
        $site = PublicSite::for($branch);
        $links = collect(WebLinks::for($branch))
            ->reject(fn (array $link): bool => $link['visibility'] === 'PAID')
            ->map(fn (array $link): array => [...$link, 'href' => WebLinks::url($branch, $link, $site)])
            ->filter(fn (array $link): bool => $link['href'] !== null)
            ->values();

        return view('site.self-service', ['site' => $site, 'branch' => $branch, 'links' => $links]);
    }

    /**
     * A gallery or offer image of the branch.
     */
    public function image(Branch $branch, AppContent $image): StreamedResponse
    {
        PublicSite::for($branch);
        abort_unless($image->branch_id === $branch->id && $image->kind === 'gallery' && $image->image_path, 404);

        return $this->file($image->image_path);
    }

    /**
     * The photo of a trainer shown on the trainers page.
     */
    public function trainerPhoto(Branch $branch, TrainerProfile $trainer): StreamedResponse
    {
        PublicSite::for($branch);
        abort_unless($trainer->branch_id === $branch->id && $trainer->show_in_app && $trainer->isActive() && $trainer->photo_path, 404);

        return $this->file($trainer->photo_path);
    }

    /**
     * @return array<string, mixed>
     */
    private function shared(Request $request, PublicSite $site): array
    {
        return [
            'site' => $site,
            'branch' => $site->branch,
            'dark' => $request->query('mode') === 'dark',
            'contact' => $site->contact(),
            'timings' => $site->timings(),
        ];
    }

    private function file(string $path): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'public, max-age=3600']);
    }
}
