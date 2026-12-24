<?php

namespace App\Http\Controllers;

use App\Models\DoseLog;
use App\Models\FamilyMember;
use App\Models\Medication;
use App\Models\Reminder;
use App\Services\AuditLogger;
use App\Services\DoseReminderService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ReminderController extends Controller
{
    public function index()
    {
        $memberIds = $this->members()->pluck('id');

        // Today's doses, earliest first.
        $doses = Reminder::forActiveMedicines()
            ->whereHas('medication', function ($medicine) use ($memberIds) {
                $medicine->whereIn('family_member_id', $memberIds);
            })
            ->with(['medication.familyMember', 'logs' => function ($query) {
                $query->whereDate('log_date', today());
            }])
            ->orderBy('dose_time')
            ->get();

        // Active medicines, each with its dose times.
        $medicines = Medication::whereIn('family_member_id', $memberIds)
            ->whereNull('stopped_at')
            ->with(['familyMember', 'reminders'])
            ->orderBy('name')
            ->get()
            ->filter(fn ($medicine) => $medicine->isActive());

        return view('reminders.index', compact('doses', 'medicines'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'medication_id' => ['required', 'integer', 'exists:medications,id'],
            'dose_time' => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
        ], [
            'dose_time.regex' => 'Enter a time such as 08:00 or 20:30.',
        ]);

        $medicine = Medication::with('familyMember')->findOrFail($data['medication_id']);
        abort_unless($medicine->familyMember->canEdit(auth()->user()), 403);

        if (! $medicine->isActive()) {
            throw ValidationException::withMessages(['medication_id' => 'This medicine is stopped or has ended.']);
        }

        if ($medicine->reminders()->where('dose_time', $data['dose_time'])->exists()) {
            throw ValidationException::withMessages(['dose_time' => 'That dose time is already set for this medicine.']);
        }

        $medicine->reminders()->create(['dose_time' => $data['dose_time']]);
        AuditLogger::record('reminder.added', $medicine->family_member_id, $medicine->name . ' at ' . $data['dose_time']);

        return redirect()->route('reminders.index')->with('status', 'Dose time added.');
    }

    public function destroy(Reminder $reminder)
    {
        $medicine = $reminder->medication;
        abort_unless($medicine->familyMember->canEdit(auth()->user()), 403);

        $reminder->delete();

        return redirect()->route('reminders.index')->with('status', 'Dose time removed.');
    }

    // F17: say whether today's dose was taken or missed.
    public function log(Request $request, Reminder $reminder)
    {
        $medicine = $reminder->medication;
        abort_unless($medicine->familyMember->canEdit(auth()->user()), 403);

        $data = $request->validate([
            'status' => ['required', Rule::in(['taken', 'missed'])],
        ]);

        if (! $medicine->isActive()) {
            throw ValidationException::withMessages(['status' => 'This medicine is stopped or has ended.']);
        }

        // One answer per dose per day. Answering again changes it.
        DoseLog::updateOrCreate(
            ['reminder_id' => $reminder->id, 'log_date' => today()->toDateString()],
            ['status' => $data['status'], 'logged_at' => now()]
        );

        AuditLogger::record('dose.' . $data['status'], $medicine->family_member_id, $medicine->name . ' at ' . $reminder->dose_time);

        return redirect()->route('reminders.index')->with('status', $data['status'] === 'taken' ? 'Dose marked as taken.' : 'Dose marked as missed.');
    }

    // Checks the doses now, for the logged-in user only.
    // (The scheduler does the same for everyone, every minute.)
    public function run()
    {
        $count = DoseReminderService::sendDue(auth()->id());

        return redirect()->route('reminders.index')->with(
            'status',
            $count > 0 ? "{$count} alert(s) created. See them under Alerts." : 'No doses are due right now.'
        );
    }

    private function members()
    {
        return FamilyMember::accessibleTo(auth()->user())->orderBy('name')->get();
    }
}
