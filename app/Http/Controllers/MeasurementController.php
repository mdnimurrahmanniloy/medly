<?php

namespace App\Http\Controllers;

use App\Models\FamilyMember;
use App\Models\Measurement;
use App\Models\Notification;
use App\Models\ReferenceRange;
use App\Services\AuditLogger;
use Illuminate\Http\Request;

class MeasurementController extends Controller
{
    public function index(Request $request)
    {
        $members = $this->members();

        $query = Measurement::whereIn('family_member_id', $members->pluck('id'))
            ->with(['familyMember', 'referenceRange']);

        if ($request->filled('family_member_id')) {
            $query->where('family_member_id', (int) $request->input('family_member_id'));
        }
        if ($request->filled('reference_range_id')) {
            $query->where('reference_range_id', (int) $request->input('reference_range_id'));
        }

        $measurements = $query->orderByDesc('measured_at')->get();
        $ranges = ReferenceRange::orderBy('type')->get();

        return view('measurements.index', compact('measurements', 'members', 'ranges'));
    }

    public function create()
    {
        return view('measurements.create', [
            'members' => $this->members(),
            'ranges' => ReferenceRange::orderBy('type')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'family_member_id' => ['required', 'integer'],
            'reference_range_id' => ['required', 'integer', 'exists:reference_ranges,id'],
            'value' => ['required', 'numeric', 'min:0', 'max:100000'],
            'measured_at' => ['required', 'date', 'before_or_equal:now'],
        ]);

        $member = FamilyMember::findOrFail($data['family_member_id']);
        abort_unless($member->isAccessibleBy(auth()->user()), 403);

        // F19: save the reading. F20: compare it with the normal range.
        $range = ReferenceRange::findOrFail($data['reference_range_id']);

        $measurement = Measurement::create([
            'family_member_id' => $member->id,
            'reference_range_id' => $range->id,
            'value' => $data['value'],
            'measured_at' => $data['measured_at'],
            'status' => $range->classify((float) $data['value']),
        ]);

        AuditLogger::record('measurement.added', $member->id, $range->type . ': ' . $measurement->value);

        $redirect = redirect()->route('measurements.index')->with('status', 'Reading saved.');

        // F20: an abnormal reading creates an alert for the account holder.
        if ($measurement->isAbnormal()) {
            $measurement->load(['familyMember', 'referenceRange']);

            Notification::create([
                'user_id' => auth()->id(),
                'family_member_id' => $member->id,
                'type' => 'abnormal_reading',
                'message' => $measurement->alertMessage(),
            ]);

            $redirect->with('warning', $measurement->alertMessage());
        }

        return $redirect;
    }

    public function destroy(Measurement $measurement)
    {
        abort_unless($measurement->familyMember->isAccessibleBy(auth()->user()), 403);

        $measurement->delete();

        return redirect()->route('measurements.index')->with('status', 'Reading deleted.');
    }

    private function members()
    {
        return FamilyMember::where('user_id', auth()->id())->orderBy('name')->get();
    }
}
