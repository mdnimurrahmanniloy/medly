<?php

namespace App\Http\Controllers;

use App\Models\FamilyMember;
use App\Models\MedicalDocument;
use App\Models\TestRequest;
use App\Models\Visit;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class TestRequestController extends Controller
{
    public function index(Request $request)
    {
        $members = $this->members();
        $memberIds = $members->pluck('id');

        $query = TestRequest::whereIn('family_member_id', $memberIds)->with(['familyMember', 'visit', 'document']);

        if ($request->filled('family_member_id')) {
            $query->where('family_member_id', (int) $request->input('family_member_id'));
        }

        // Status filter: pending, overdue, received, dismissed.
        $status = $request->input('status');
        if ($status === 'overdue') {
            $query->where('status', 'pending')->whereDate('expected_date', '<', today());
        } elseif (in_array($status, ['pending', 'received', 'dismissed'], true)) {
            $query->where('status', $status);
        }

        $tests = $query->orderByRaw("status = 'pending' desc")->orderBy('expected_date')->get();

        $all = TestRequest::whereIn('family_member_id', $memberIds)->get();
        $counts = [
            'pending' => $all->where('status', 'pending')->count(),
            'overdue' => $all->filter(fn ($test) => $test->isOverdue())->count(),
            'received' => $all->where('status', 'received')->count(),
        ];

        return view('testreports.index', compact('tests', 'members', 'counts'));
    }

    public function create(Request $request)
    {
        return view('testreports.create', [
            'visits' => $this->openVisits(),
            'selectedVisit' => (int) $request->input('visit_id'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'visit_id' => ['required', 'integer', 'exists:visits,id'],
            'test_name' => ['required', 'string', 'max:150'],
            'ordered_date' => ['required', 'date', 'before_or_equal:today'],
            'expected_date' => ['required', 'date', 'after_or_equal:ordered_date'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $visit = Visit::findOrFail($data['visit_id']);
        abort_unless($visit->familyMember->isAccessibleBy(auth()->user()), 403);

        if ($visit->isClosed()) {
            throw ValidationException::withMessages([
                'visit_id' => 'This visit is closed. Reopen it on the Visits page before adding a test.',
            ]);
        }

        $test = TestRequest::create([
            'visit_id' => $visit->id,
            'family_member_id' => $visit->family_member_id,
            'test_name' => $data['test_name'],
            'ordered_date' => $data['ordered_date'],
            'expected_date' => $data['expected_date'],
            'notes' => $data['notes'] ?? null,
        ]);

        AuditLogger::record('test.ordered', $test->family_member_id, $test->test_name);

        return redirect()->route('tests.index')->with('status', 'Test added. It will show as overdue if the report is late.');
    }

    // The form where you say the report has arrived.
    public function receive(TestRequest $testRequest)
    {
        $this->authorizeOwner($testRequest);

        if (! $testRequest->isPending()) {
            return redirect()->route('tests.index')->with('error', 'This test is no longer pending.');
        }

        $documents = MedicalDocument::where('family_member_id', $testRequest->family_member_id)
            ->orderByRaw("type = 'Test report' desc")
            ->orderByDesc('document_date')
            ->get();

        return view('testreports.receive', ['test' => $testRequest, 'documents' => $documents]);
    }

    public function markReceived(Request $request, TestRequest $testRequest)
    {
        $this->authorizeOwner($testRequest);
        abort_unless($testRequest->isPending(), 422);

        $data = $request->validate([
            'medical_document_id' => ['nullable', 'integer'],
        ]);

        $documentId = null;
        if (! empty($data['medical_document_id'])) {
            // The document must belong to the same family member.
            $documentId = MedicalDocument::where('family_member_id', $testRequest->family_member_id)
                ->findOrFail($data['medical_document_id'])->id;
        }

        $testRequest->update([
            'status' => 'received',
            'received_at' => today(),
            'medical_document_id' => $documentId,
        ]);

        AuditLogger::record('test.received', $testRequest->family_member_id, $testRequest->test_name);

        return redirect()->route('tests.index')->with('status', 'Report marked as received.');
    }

    public function dismiss(TestRequest $testRequest)
    {
        $this->authorizeOwner($testRequest);
        abort_unless($testRequest->isPending(), 422);

        $testRequest->update(['status' => 'dismissed']);
        AuditLogger::record('test.dismissed', $testRequest->family_member_id, $testRequest->test_name);

        return redirect()->route('tests.index')->with('status', 'Test dismissed.');
    }

    public function destroy(TestRequest $testRequest)
    {
        $this->authorizeOwner($testRequest);
        $testRequest->delete();

        return redirect()->route('tests.index')->with('status', 'Test deleted.');
    }

    private function members()
    {
        return FamilyMember::where('user_id', auth()->id())->orderBy('name')->get();
    }

    // Open visits of the user's own family members, newest first.
    private function openVisits()
    {
        return Visit::whereHas('familyMember', function ($query) {
            $query->where('user_id', auth()->id());
        })
            ->where('status', '!=', 'closed')
            ->with('familyMember')
            ->orderByDesc('visit_date')
            ->get();
    }

    private function authorizeOwner(TestRequest $testRequest): void
    {
        abort_unless($testRequest->familyMember->isAccessibleBy(auth()->user()), 403);
    }
}
