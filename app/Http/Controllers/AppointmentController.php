<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\FamilyMember;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AppointmentController extends Controller
{
    public function index()
    {
        $all = Appointment::whereHas('familyMember', function ($query) {
            $query->accessibleTo(auth()->user());
        })
            ->with('familyMember')
            ->orderBy('appointment_at')
            ->get();

        // Split into future and past appointments for the page.
        [$upcoming, $past] = $all->partition(fn ($a) => $a->appointment_at->isFuture());

        return view('appointments.index', [
            'upcoming' => $upcoming,
            'past' => $past->reverse(),
        ]);
    }

    public function create()
    {
        return view('appointments.create', ['members' => $this->members()]);
    }

    public function store(Request $request)
    {
        Appointment::create($this->validated($request));

        return redirect()->route('appointments.index')->with('status', 'Appointment saved.');
    }

    public function edit(Appointment $appointment)
    {
        $this->authorizeOwner($appointment);

        return view('appointments.edit', [
            'appointment' => $appointment,
            'members' => $this->members(),
        ]);
    }

    public function update(Request $request, Appointment $appointment)
    {
        $this->authorizeOwner($appointment);
        $appointment->update($this->validated($request, $appointment));

        return redirect()->route('appointments.index')->with('status', 'Appointment updated.');
    }

    public function destroy(Appointment $appointment)
    {
        $this->authorizeOwner($appointment);
        $appointment->delete();

        return redirect()->route('appointments.index')->with('status', 'Appointment deleted.');
    }

    // The family members this user may add appointments for (owner, or a caregiver with edit rights).
    private function members()
    {
        return FamilyMember::editableBy(auth()->user())->orderBy('name')->get();
    }

    // $current is the appointment being edited, so it does not clash with itself.
    private function validated(Request $request, ?Appointment $current = null): array
    {
        $data = $request->validate([
            'family_member_id' => ['required', 'integer'],
            'title' => ['required', 'string', 'max:150'],
            'appointment_at' => ['required', 'date'],
            'location' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        abort_unless($this->members()->contains('id', $data['family_member_id']), 403);

        // F18 rule: no two appointments for the same person within 30 minutes.
        $clash = Appointment::clashingWith(
            (int) $data['family_member_id'],
            Carbon::parse($data['appointment_at']),
            $current?->id
        );

        if ($clash) {
            throw ValidationException::withMessages([
                'appointment_at' => 'This clashes with "' . $clash->title . '" on '
                    . $clash->appointment_at->format('d M, H:i')
                    . '. Appointments for the same person must be at least '
                    . Appointment::CLASH_MINUTES . ' minutes apart.',
            ]);
        }

        return $data;
    }

    private function authorizeOwner(Appointment $appointment): void
    {
        abort_unless($appointment->familyMember->canEdit(auth()->user()), 403);
    }
}
