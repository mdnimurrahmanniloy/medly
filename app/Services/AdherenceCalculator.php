<?php

namespace App\Services;

use App\Models\FamilyMember;
use App\Models\Medication;
use App\Models\Reminder;
use Carbon\Carbon;
use Illuminate\Support\Collection;

// Works out how many scheduled doses were taken, for one family member.
//
// A dose is "scheduled" for every day a medicine was in use, for every
// dose time that existed, up to now. A dose counts as taken only if the
// person marked it taken. A dose with no answer counts as missed.
class AdherenceCalculator
{
    public static function forMember(FamilyMember $member, Carbon $from, Carbon $to): array
    {
        $today = today();
        $from = $from->copy()->startOfDay();
        $to = $to->copy()->startOfDay();
        if ($to->gt($today)) {
            $to = $today->copy();
        }

        $nowMinutes = (int) now()->format('G') * 60 + (int) now()->format('i');

        $medicines = Medication::where('family_member_id', $member->id)
            ->with('reminders.logs')
            ->orderBy('name')
            ->get();

        $rows = [];
        $missedDoses = collect();
        $totalScheduled = 0;
        $totalTaken = 0;

        foreach ($medicines as $medicine) {
            if ($medicine->reminders->isEmpty()) {
                continue;
            }

            // The days this medicine was in use inside the period.
            $start = $medicine->start_date->copy()->startOfDay();
            if ($start->lt($from)) {
                $start = $from->copy();
            }

            $end = $to->copy();
            $lastDay = $medicine->stopped_at ?? $medicine->end_date;
            if ($lastDay && $lastDay->copy()->startOfDay()->lt($end)) {
                $end = $lastDay->copy()->startOfDay();
            }

            $scheduled = 0;
            $taken = 0;

            foreach ($medicine->reminders as $reminder) {
                $logs = $reminder->logs->keyBy('log_date');

                // A dose time added later does not count for the days before it existed.
                $first = $start->copy();
                $added = $reminder->created_at->copy()->startOfDay();
                if ($added->gt($first)) {
                    $first = $added;
                }

                for ($day = $first->copy(); $day->lte($end); $day->addDay()) {
                    // A dose later today has not happened yet.
                    if ($day->isSameDay($today) && Reminder::minutesOfDay($reminder->dose_time) > $nowMinutes) {
                        continue;
                    }

                    $scheduled++;
                    $log = $logs->get($day->toDateString());

                    if ($log && $log->status === 'taken') {
                        $taken++;
                        continue;
                    }

                    $missedDoses->push([
                        'when' => $day->copy()->setTimeFromTimeString($reminder->dose_time),
                        'medicine' => $medicine->name,
                        'reason' => $log ? 'Marked as missed' : 'No answer recorded',
                    ]);
                }
            }

            if ($scheduled > 0) {
                $rows[] = [
                    'medicine' => $medicine->name,
                    'scheduled' => $scheduled,
                    'taken' => $taken,
                    'missed' => $scheduled - $taken,
                    'percent' => self::percent($taken, $scheduled),
                ];
            }

            $totalScheduled += $scheduled;
            $totalTaken += $taken;
        }

        return [
            'scheduled' => $totalScheduled,
            'taken' => $totalTaken,
            'missed' => $totalScheduled - $totalTaken,
            'percent' => self::percent($totalTaken, $totalScheduled),
            'medicines' => $rows,
            'missedDoses' => $missedDoses->sortByDesc(fn ($dose) => $dose['when']->timestamp)->values(),
        ];
    }

    // 8 of 10 is 80. Null when there was nothing to take.
    public static function percent(int $taken, int $scheduled): ?int
    {
        return $scheduled > 0 ? (int) round($taken / $scheduled * 100) : null;
    }
}
