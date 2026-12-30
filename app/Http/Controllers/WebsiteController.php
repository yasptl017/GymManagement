<?php

namespace App\Http\Controllers;

use App\Models\PlatformPlan;
use App\Models\WebsiteLead;
use App\Support\WebsiteContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The public one-page website that promotes the software, managed from the super admin panel.
 */
class WebsiteController extends Controller
{
    public function home(): View
    {
        $sections = WebsiteContent::all();

        return view('website.home', [
            'sections' => $sections->filter(fn (array $section): bool => ! $section['fixed'] && $section['visible']),
            'brand' => $sections['brand']['content'],
            'contact' => $sections['contact']['content'],
            'footer' => $sections['footer']['content'],
            'seo' => $sections['seo']['content'],
            'plans' => PlatformPlan::query()->where('is_active', true)->orderBy('price')->get(),
        ]);
    }

    public function storeLead(Request $request): RedirectResponse
    {
        if (filled($request->input('website'))) {
            return redirect()->to(route('website.home').'#demo');
        }

        $data = $request->validateWithBag('demo', [
            'name' => ['required', 'string', 'max:120'],
            'gym_name' => ['nullable', 'string', 'max:150'],
            'phone' => ['required', 'string', 'regex:/^\+?[0-9\s-]{8,18}$/'],
            'email' => ['nullable', 'email', 'max:150'],
            'city' => ['nullable', 'string', 'max:100'],
            'branches' => ['nullable', 'integer', 'min:1', 'max:500'],
            'message' => ['nullable', 'string', 'max:1000'],
        ], ['phone.regex' => 'Enter a valid mobile number.']);

        $lead = new WebsiteLead([...$data, 'status' => 'new']);
        $lead->ip_address = $request->ip();
        $lead->save();

        return redirect()->to(route('website.home').'#demo')->with('demo_sent', true);
    }

    public function image(string $file): StreamedResponse
    {
        $path = WebsiteContent::IMAGE_FOLDER.'/'.$file;
        abort_unless(preg_match('/^[A-Za-z0-9]+\.(jpe?g|png|webp)$/', $file) && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'public, max-age=86400']);
    }
}
