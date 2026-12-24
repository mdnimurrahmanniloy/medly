<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\FamilyMember;
use App\Models\MedicalDocument;
use App\Models\Measurement;
use App\Models\Medication;
use App\Models\TestRequest;
use App\Models\VaccinationRecord;
use App\Models\Visit;
use Carbon\Carbon;

// Collects the data for the health summary PDF.
// Keeping this out of the controller and the view keeps both simple.
class HealthSummaryBuilder
{
    // The sections the user can choose, and their titles.
    public const SECTIONS = [
        'profile' => 'Details, allergies and conditions',
        'medicines' => 'Medicines',
        'vaccinations' => 'Vaccinations',
        'visits' => 'Doctor visits',
        'tests' => 'Test reports',
        'documents' => 'Documents list',
        'readings' => 'Health readings',
        'appointments' => 'Appointments',
    ];

    public static function build(FamilyMember $member, Carbon $from, Carbon $to, array $sections): array
    {
        $from = $from->copy()->startOfDay();
        $to = $to->copy()->endOfDay();
        $between = [$from->toDateString(), $to->toDateString()];

        $summary = [
            'member' => $member,
            'from' => $from,
            'to' => $to,
            'sections' => array_values(array_intersect(array_keys(self::SECTIONS), $sections)),
            'generatedAt' => now(),
        ];

        if (in_array('profile', $sections, true)) {
            $member->load(['healthProfile', 'allergies', 'conditions']);
        }

        if (in_array('medicines', $sections, true)) {
            $summary['medicines'] = Medication::where('family_member_id', $member->id)
                ->where('start_date', '<=', $to->toDateString())
                ->where(function ($query) use ($from) {
                    $query->whereNull('end_date')->orWhere('end_date', '>=', $from->toDateString());
                })
                ->where(function ($query) use ($from) {
                    $query->whereNull('stopped_at')->orWhere('stopped_at', '>=', $from->toDateString());
                })
                ->orderBy('name')
                ->get();
        }

        if (in_array('vaccinations', $sections, true)) {
            $summary['vaccinations'] = VaccinationRecord::where('family_member_id', $member->id)
                ->whereBetween('date_given', $between)
                ->with('vaccine')
                ->orderBy('date_given')
                ->get();
        }

        if (in_array('visits', $sections, true)) {
            $summary['visits'] = Visit::where('family_member_id', $member->id)
                ->whereBetween('visit_date', $between)
                ->orderBy('visit_date')
                ->get();
        }

        if (in_array('tests', $sections, true)) {
            $summary['tests'] = TestRequest::where('family_member_id', $member->id)
                ->whereBetween('ordered_date', $between)
                ->orderBy('ordered_date')
                ->get();
        }

        if (in_array('documents', $sections, true)) {
            $summary['documents'] = MedicalDocument::where('family_member_id', $member->id)
                ->whereBetween('document_date', $between)
                ->orderBy('document_date')
                ->get();
        }

        if (in_array('readings', $sections, true)) {
            $summary['readings'] = Measurement::where('family_member_id', $member->id)
                ->whereBetween('measured_at', [$from, $to])
                ->with('referenceRange')
                ->orderBy('measured_at')
                ->get();
        }

        if (in_array('appointments', $sections, true)) {
            $summary['appointments'] = Appointment::where('family_member_id', $member->id)
                ->whereBetween('appointment_at', [$from, $to])
                ->orderBy('appointment_at')
                ->get();
        }

        return $summary;
    }
}
