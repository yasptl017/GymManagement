<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Http\Requests\Site\StoreEnrollmentRequest;
use App\Http\Requests\Site\StorePublicEnquiryRequest;
use App\Models\Branch;
use App\Support\EnquiryOptions;
use App\Support\PublicEnquiries;
use App\Support\PublicSite;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * The public enquiry forms (Enroll Now, with or without a client rep) and the enrollment form with signature.
 */
class EnquiryFormController extends Controller
{
    /**
     * Form names, as the follow-up and the page title show them.
     *
     * @var array<string, string>
     */
    private const array FORMS = [
        '' => 'Enroll Now form',
        'client-rep' => 'Add Enquiry (Client Rep) form',
        'client-rep-optional' => 'Enroll Now form',
    ];

    public function create(Branch $branch, ?string $variant = null): View
    {
        $site = PublicSite::for($branch);

        return view('site.enquiry', [
            'site' => $site,
            'branch' => $branch,
            'variant' => $variant,
            'employees' => $variant === null ? collect() : $site->employees(),
            'sources' => EnquiryOptions::for('source_promotion'),
        ]);
    }

    public function store(StorePublicEnquiryRequest $request, Branch $branch, ?string $variant = null): RedirectResponse
    {
        PublicEnquiries::save($branch, $request->enquiryAttributes(), self::FORMS[$variant ?? '']);

        return redirect()->route('site.enquiry.create', [$branch->publicCode(), $variant])
            ->with('status', 'Thank you! Your details have been sent to '.$branch->name.'. We will get in touch with you soon.');
    }

    public function createEnrollment(Branch $branch): View
    {
        $site = PublicSite::for($branch);

        return view('site.enrollment', [
            'site' => $site,
            'branch' => $branch,
            'employees' => $site->employees(),
            'sources' => EnquiryOptions::for('source_promotion'),
            'terms' => $site->setting('enrollment_terms'),
        ]);
    }

    public function storeEnrollment(StoreEnrollmentRequest $request, Branch $branch): RedirectResponse
    {
        PublicEnquiries::save($branch, $request->enquiryAttributes(), 'enrollment form', $request->signatureImage());

        return redirect()->route('site.enrollment.create', $branch->publicCode())
            ->with('status', 'Thank you! Your enrollment form has been sent to '.$branch->name.'.');
    }
}
