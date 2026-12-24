<?php

namespace App\Http\Controllers;

use App\Models\FamilyMember;
use App\Models\MedicalDocument;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class DocumentController extends Controller
{
    public function index(Request $request)
    {
        $members = $this->members();

        $query = MedicalDocument::whereIn('family_member_id', $members->pluck('id'))
            ->with('familyMember');

        // Filters: member, type, and a date range.
        if ($request->filled('family_member_id')) {
            $query->where('family_member_id', (int) $request->input('family_member_id'));
        }
        if ($request->filled('type')) {
            $query->where('type', $request->input('type'));
        }
        if ($request->filled('from')) {
            $query->whereDate('document_date', '>=', $request->input('from'));
        }
        if ($request->filled('to')) {
            $query->whereDate('document_date', '<=', $request->input('to'));
        }

        $documents = $query->orderByDesc('document_date')->get();

        return view('documents.index', [
            'documents' => $documents,
            'members' => $members,
            'types' => MedicalDocument::TYPES,
        ]);
    }

    public function create()
    {
        return view('documents.create', [
            'members' => $this->editableMembers(),
            'types' => MedicalDocument::TYPES,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'family_member_id' => ['required', 'integer'],
            'title' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::in(MedicalDocument::TYPES)],
            'document_date' => ['required', 'date', 'before_or_equal:today'],
            // Only PDF and images, up to 5 MB.
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $member = FamilyMember::findOrFail($data['family_member_id']);
        abort_unless($member->canEdit(auth()->user()), 403);

        $file = $request->file('file');

        // F6 finish: the same file must not be uploaded twice for the same person.
        $hash = hash_file('sha256', $file->getRealPath());
        $duplicate = MedicalDocument::where('family_member_id', $member->id)->where('file_hash', $hash)->first();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'file' => 'This file was already uploaded as "' . $duplicate->title . '" on '
                    . $duplicate->document_date->format('d M Y') . '.',
            ]);
        }

        // Stored in the private storage folder, never in the public folder.
        $path = $file->store('documents/' . $member->id);

        $document = MedicalDocument::create([
            'family_member_id' => $member->id,
            'title' => $data['title'],
            'type' => $data['type'],
            'document_date' => $data['document_date'],
            'file_path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getClientMimeType(),
            'size' => $file->getSize(),
            'file_hash' => $hash,
        ]);

        AuditLogger::record('document.uploaded', $member->id, $document->title);

        return redirect()->route('documents.index')->with('status', 'Document uploaded.');
    }

    // Open the file in the browser (PDF or image).
    public function view(MedicalDocument $document)
    {
        $this->authorizeView($document);
        abort_unless(Storage::exists($document->file_path), 404);

        AuditLogger::record('document.viewed', $document->family_member_id, $document->title);

        return Storage::response($document->file_path, $document->original_name);
    }

    public function download(MedicalDocument $document)
    {
        $this->authorizeView($document);
        abort_unless(Storage::exists($document->file_path), 404);

        AuditLogger::record('document.downloaded', $document->family_member_id, $document->title);

        return Storage::download($document->file_path, $document->original_name);
    }

    // Change the title, type and date. The file itself stays as it is.
    public function edit(MedicalDocument $document)
    {
        $this->authorizeEdit($document);

        return view('documents.edit', [
            'document' => $document,
            'types' => MedicalDocument::TYPES,
        ]);
    }

    public function update(Request $request, MedicalDocument $document)
    {
        $this->authorizeEdit($document);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::in(MedicalDocument::TYPES)],
            'document_date' => ['required', 'date', 'before_or_equal:today'],
        ]);

        $document->update($data);

        return redirect()->route('documents.index')->with('status', 'Document details updated.');
    }

    public function destroy(MedicalDocument $document)
    {
        $this->authorizeEdit($document);

        Storage::delete($document->file_path);
        AuditLogger::record('document.deleted', $document->family_member_id, $document->title);
        $document->delete();

        return redirect()->route('documents.index')->with('status', 'Document deleted.');
    }

    // Everyone this user may look at.
    private function members()
    {
        return FamilyMember::accessibleTo(auth()->user())->orderBy('name')->get();
    }

    // Everyone this user may upload for.
    private function editableMembers()
    {
        return FamilyMember::editableBy(auth()->user())->orderBy('name')->get();
    }

    // Looking at or downloading a file: owner and caregivers.
    private function authorizeView(MedicalDocument $document): void
    {
        abort_unless($document->familyMember->isAccessibleBy(auth()->user()), 403);
    }

    // Changing or deleting: owner and edit caregivers.
    private function authorizeEdit(MedicalDocument $document): void
    {
        abort_unless($document->familyMember->canEdit(auth()->user()), 403);
    }
}
