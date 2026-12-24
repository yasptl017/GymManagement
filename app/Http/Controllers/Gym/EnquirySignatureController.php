<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use App\Support\BranchContext;
use App\Support\PublicEnquiries;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The signature a client gave on the public enrollment form.
 */
class EnquirySignatureController extends Controller
{
    public function __invoke(Enquiry $enquiry, BranchContext $branchContext): StreamedResponse
    {
        abort_unless($branchContext->branches()->contains('id', $enquiry->branch_id), 404);
        $disk = Storage::disk(PublicEnquiries::SIGNATURE_DISK);
        abort_unless($enquiry->signature_path && $disk->exists($enquiry->signature_path), 404);

        return $disk->response($enquiry->signature_path, $enquiry->code.'-signature.png', ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }
}
