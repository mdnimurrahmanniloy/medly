<?php

namespace App\Http\Controllers;

use App\Models\FamilyMember;
use App\Models\Measurement;
use App\Models\Notification;
use App\Models\ReferenceRange;
use App\Services\AuditLogger;
use App\Services\ChartBuilder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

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
            'members' => $this->editableMembers(),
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
        abort_unless($member->canEdit(auth()->user()), 403);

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

        // F20: an abnormal reading creates an alert for the account holder (the owner).
        if ($measurement->isAbnormal()) {
            $measurement->load(['familyMember', 'referenceRange']);

            Notification::create([
                'user_id' => $member->user_id,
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
        abort_unless($measurement->familyMember->canEdit(auth()->user()), 403);

        $measurement->delete();

        return redirect()->route('measurements.index')->with('status', 'Reading deleted.');
    }

    // F19: a line chart of one kind of reading for one person.
    public function chart(Request $request)
    {
        $request->validate([
            'days' => ['nullable', 'integer', Rule::in([30, 90, 365])],
        ]);

        $members = $this->members();
        $ranges = ReferenceRange::orderBy('type')->get();

        $member = $members->firstWhere('id', $request->integer('family_member_id') ?: optional($members->first())->id);
        $range = $request->filled('reference_range_id')
            ? $ranges->firstWhere('id', (int) $request->input('reference_range_id'))
            : $ranges->first();
        $days = (int) $request->input('days', 90);

        $points = collect();
        $chart = null;
        $stats = null;

        if ($member && $range) {
            $readings = Measurement::where('family_member_id', $member->id)
                ->where('reference_range_id', $range->id)
                ->where('measured_at', '>=', now()->subDays($days)->startOfDay())
                ->orderBy('measured_at')
                ->get();

            $points = $readings->map(fn ($reading) => [
                'time' => $reading->measured_at,
                'value' => $reading->value,
                'status' => $reading->status,
            ]);

            if ($points->isNotEmpty()) {
                $chart = ChartBuilder::line($points, $range->min_value, $range->max_value);

                $stats = [
                    'count' => $readings->count(),
                    'lowest' => $readings->min('value'),
                    'highest' => $readings->max('value'),
                    'average' => round($readings->avg('value'), 1),
                    'latest' => $readings->last()->value,
                    'abnormal' => $readings->where('status', '!=', 'normal')->count(),
                ];
            }
        }

        return view('measurements.chart', [
            'members' => $members,
            'member' => $member,
            'ranges' => $ranges,
            'range' => $range,
            'days' => $days,
            'chart' => $chart,
            'stats' => $stats,
            'points' => $points,
        ]);
    }

    // Everyone this user may look at (the list, filters and chart).
    private function members()
    {
        return FamilyMember::accessibleTo(auth()->user())->orderBy('name')->get();
    }

    // Everyone this user may add readings for (the form).
    private function editableMembers()
    {
        return FamilyMember::editableBy(auth()->user())->orderBy('name')->get();
    }
}
