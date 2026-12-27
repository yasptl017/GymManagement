<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Models\ClientDocument;
use App\Models\Enquiry;
use App\Support\BranchContext;
use App\Support\MemberProfileOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Files kept on a member's profile (Client Document tab). Stored privately and served only to the gym's staff.
 */
class MemberDocumentController extends Controller
{
    public function store(Request $request, Enquiry $member, BranchContext $context): RedirectResponse
    {
        $context->ensureClient($member);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'document_type' => ['required', Rule::in(array_keys(MemberProfileOptions::DOCUMENT_TYPES))],
            'document' => ['required', 'file', 'mimes:'.MemberProfileOptions::DOCUMENT_MIMES, 'max:'.MemberProfileOptions::DOCUMENT_MAX_KB],
        ]);

        $file = $request->file('document');
        $document = new ClientDocument(['title' => $data['title'], 'document_type' => $data['document_type']]);
        $document->branch_id = $member->branch_id;
        $document->enquiry_id = $member->id;
        $document->uploaded_by = $request->user()->id;
        $document->path = $file->store('client-documents', ClientDocument::DISK);
        $document->original_name = mb_substr($file->getClientOriginalName(), 0, 255);
        $document->mime_type = (string) $file->getMimeType();
        $document->size = (int) $file->getSize();
        $document->save();

        return redirect()->route('gym.members.show', [$member, 'tab' => 'documents'])->with('status', 'Document uploaded.');
    }

    public function show(Enquiry $member, ClientDocument $document, BranchContext $context): StreamedResponse
    {
        $this->ensureDocument($member, $document, $context);
        abort_unless(Storage::disk(ClientDocument::DISK)->exists($document->path), 404);

        return Storage::disk(ClientDocument::DISK)->download($document->path, $document->original_name);
    }

    public function destroy(Enquiry $member, ClientDocument $document, BranchContext $context): RedirectResponse
    {
        $this->ensureDocument($member, $document, $context);
        Storage::disk(ClientDocument::DISK)->delete($document->path);
        $document->delete();

        return redirect()->route('gym.members.show', [$member, 'tab' => 'documents'])->with('status', 'Document deleted.');
    }

    private function ensureDocument(Enquiry $member, ClientDocument $document, BranchContext $context): void
    {
        $context->ensureClient($member);
        abort_unless($document->enquiry_id === $member->id, 404);
    }
}
