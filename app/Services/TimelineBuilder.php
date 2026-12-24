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
use Illuminate\Support\Collection;

// Collects everything that happened to one family member into one list
// of events, newest first. The page only has to draw the list.
class TimelineBuilder
{
    // The kinds of event the user can show or hide.
    public const TYPES = [
        'visit' => 'Visits',
        'medicine' => 'Medicines',
        'test' => 'Test reports',
        'document' => 'Documents',
        'reading' => 'Readings',
        'vaccination' => 'Vaccinations',
        'appointment' => 'Appointments',
    ];

    // Never draw more than this many events on one page.
    public const LIMIT = 300;

    public static function build(FamilyMember $member, array $types, Carbon $from, Carbon $to): Collection
    {
        $from = $from->copy()->startOfDay();
        $to = $to->copy()->endOfDay();
        $between = [$from->toDateString(), $to->toDateString()];
        $id = $member->id;
        $events = collect();

        if (in_array('visit', $types, true)) {
            foreach (Visit::where('family_member_id', $id)->whereBetween('visit_date', $between)->get() as $visit) {
                // A visit with a diagnosis is a key event.
                $events->push(self::event(
                    $visit->visit_date, 'visit', 'Visit with ' . $visit->doctor_name,
                    $visit->diagnosis ? 'Diagnosis: ' . $visit->diagnosis : null,
                    filled($visit->diagnosis), null, route('visits.index')
                ));
            }
        }

        if (in_array('medicine', $types, true)) {
            foreach (Medication::where('family_member_id', $id)->get() as $medicine) {
                // Starting and stopping a medicine are key events.
                if ($medicine->start_date->between($from, $to)) {
                    $events->push(self::event($medicine->start_date, 'medicine', 'Started ' . $medicine->name, $medicine->dose, true, null, route('medications.index')));
                }
                if ($medicine->stopped_at && $medicine->stopped_at->between($from, $to)) {
                    $events->push(self::event($medicine->stopped_at, 'medicine', 'Stopped ' . $medicine->name, null, true, null, route('medications.index')));
                }
            }
        }

        if (in_array('test', $types, true)) {
            foreach (TestRequest::where('family_member_id', $id)->get() as $test) {
                if ($test->ordered_date->between($from, $to)) {
                    $events->push(self::event($test->ordered_date, 'test', 'Test ordered: ' . $test->test_name, null, false, null, route('tests.index')));
                }
                if ($test->received_at && $test->received_at->between($from, $to)) {
                    $events->push(self::event($test->received_at, 'test', 'Report received: ' . $test->test_name, null, false, null, route('tests.index')));
                }
            }
        }

        if (in_array('document', $types, true)) {
            foreach (MedicalDocument::where('family_member_id', $id)->whereBetween('document_date', $between)->get() as $document) {
                $events->push(self::event($document->document_date, 'document', 'Document: ' . $document->title, $document->type, false, null, route('documents.index', ['family_member_id' => $id])));
            }
        }

        if (in_array('reading', $types, true)) {
            $readings = Measurement::where('family_member_id', $id)->whereBetween('measured_at', [$from, $to])->with('referenceRange')->get();

            foreach ($readings as $reading) {
                // A reading outside the normal range is a key event.
                $events->push(self::event(
                    $reading->measured_at, 'reading',
                    $reading->referenceRange->type . ': ' . $reading->value . ' ' . $reading->referenceRange->unit,
                    null, $reading->isAbnormal(), $reading->status, route('measurements.index', ['family_member_id' => $id])
                ));
            }
        }

        if (in_array('vaccination', $types, true)) {
            foreach (VaccinationRecord::where('family_member_id', $id)->whereBetween('date_given', $between)->with('vaccine')->get() as $record) {
                $events->push(self::event($record->date_given, 'vaccination', 'Vaccine given: ' . $record->vaccine->name, $record->notes, false, null, route('vaccinations.index', ['family_member_id' => $id])));
            }
        }

        if (in_array('appointment', $types, true)) {
            foreach (Appointment::where('family_member_id', $id)->whereBetween('appointment_at', [$from, $to])->get() as $appointment) {
                $events->push(self::event($appointment->appointment_at, 'appointment', 'Appointment: ' . $appointment->title, $appointment->location, false, null, route('appointments.index')));
            }
        }

        return $events->sortByDesc(fn ($event) => $event['date']->timestamp)->values()->take(self::LIMIT);
    }

    private static function event(Carbon $date, string $type, string $title, ?string $detail, bool $key, ?string $status, string $url): array
    {
        return compact('date', 'type', 'title', 'detail', 'key', 'status', 'url');
    }
}
