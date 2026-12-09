<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\FamilyMember;
use App\Models\Medication;
use App\Models\Notification;
use App\Models\Reminder;
use App\Services\DoseReminderService;
use Tests\MedlyTestCase;

// Sprint 3, Member 4: F16 Medicine Reminder Scheduling and the F18 clash check.
class Sprint3Member4Test extends MedlyTestCase
{
    private function medicine($user, array $overrides = [], ?FamilyMember $member = null): Medication
    {
        $member ??= $this->makeMember($user);

        return Medication::create($overrides + [
            'family_member_id' => $member->id, 'name' => 'Paracetamol', 'dose' => '500 mg',
            'start_date' => now()->subDay()->toDateString(),
        ]);
    }

    private function at(string $time): void
    {
        $this->travelTo(now()->setTimeFromTimeString($time));
    }

    // ---------- F16 dose times ----------

    public function test_f16_dose_times_can_be_added_and_removed(): void
    {
        $user = $this->makeUser();
        $medicine = $this->medicine($user);

        $this->actingAs($user)->post(route('reminders.store'), ['medication_id' => $medicine->id, 'dose_time' => '08:00'])
            ->assertRedirect(route('reminders.index'));
        $this->actingAs($user)->post(route('reminders.store'), ['medication_id' => $medicine->id, 'dose_time' => '20:30']);

        $this->assertSame(2, Reminder::count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'reminder.added']);

        $this->actingAs($user)->get(route('reminders.index'))->assertOk()->assertSee('8:00 AM')->assertSee('8:30 PM');

        $this->actingAs($user)->delete(route('reminders.destroy', Reminder::where('dose_time', '08:00')->first()))
            ->assertRedirect(route('reminders.index'));
        $this->assertSame(1, Reminder::count());
    }

    public function test_f16_bad_times_duplicates_and_stopped_medicines_are_rejected(): void
    {
        $user = $this->makeUser();
        $medicine = $this->medicine($user);

        foreach (['25:00', '8am', '08:60', ''] as $bad) {
            $this->actingAs($user)->post(route('reminders.store'), ['medication_id' => $medicine->id, 'dose_time' => $bad])
                ->assertSessionHasErrors('dose_time');
        }

        $this->actingAs($user)->post(route('reminders.store'), ['medication_id' => $medicine->id, 'dose_time' => '08:00']);
        $this->actingAs($user)->post(route('reminders.store'), ['medication_id' => $medicine->id, 'dose_time' => '08:00'])
            ->assertSessionHasErrors('dose_time');

        $stopped = $this->medicine($user, ['name' => 'Old pills', 'stopped_at' => now()->toDateString()]);
        $this->actingAs($user)->post(route('reminders.store'), ['medication_id' => $stopped->id, 'dose_time' => '09:00'])
            ->assertSessionHasErrors('medication_id');

        $this->assertSame(1, Reminder::count());
    }

    public function test_f16_privacy(): void
    {
        $owner = $this->makeUser();
        $medicine = $this->medicine($owner);
        $stranger = $this->makeUser();

        $this->actingAs($stranger)->post(route('reminders.store'), ['medication_id' => $medicine->id, 'dose_time' => '08:00'])->assertForbidden();

        $reminder = Reminder::create(['medication_id' => $medicine->id, 'dose_time' => '08:00']);
        $this->actingAs($stranger)->delete(route('reminders.destroy', $reminder))->assertForbidden();
        $this->actingAs($stranger)->get(route('reminders.index'))->assertOk()->assertDontSee('Paracetamol');
    }

    // ---------- F16 today's doses ----------

    public function test_f16_todays_doses_only_include_active_medicines_and_show_their_state(): void
    {
        $user = $this->makeUser();
        $active = $this->medicine($user);
        $stopped = $this->medicine($user, ['name' => 'Stopped syrup', 'stopped_at' => now()->toDateString()]);
        $ended = $this->medicine($user, ['name' => 'Ended tablets', 'end_date' => now()->subDay()->toDateString()]);

        foreach ([$active, $stopped, $ended] as $medicine) {
            Reminder::create(['medication_id' => $medicine->id, 'dose_time' => '08:00']);
        }

        $this->actingAs($user)->get(route('reminders.index'))
            ->assertOk()->assertSee('Paracetamol')->assertDontSee('Stopped syrup')->assertDontSee('Ended tablets');
    }

    public function test_f16_the_dose_state_depends_on_the_time_of_day(): void
    {
        $user = $this->makeUser();
        $medicine = $this->medicine($user);
        $morning = Reminder::create(['medication_id' => $medicine->id, 'dose_time' => '08:00']);
        $ten = Reminder::create(['medication_id' => $medicine->id, 'dose_time' => '10:00']);
        $noon = Reminder::create(['medication_id' => $medicine->id, 'dose_time' => '12:00']);

        $this->at('10:30');

        $this->assertSame('passed', $morning->todayStatus());
        $this->assertSame('due', $ten->todayStatus());
        $this->assertSame('upcoming', $noon->todayStatus());
    }

    // ---------- F16 the alerts ----------

    public function test_f16_an_alert_is_created_when_a_dose_is_due_and_only_once_a_day(): void
    {
        $user = $this->makeUser();
        $medicine = $this->medicine($user);
        $reminder = Reminder::create(['medication_id' => $medicine->id, 'dose_time' => '08:00']);

        $this->at('07:59');
        $this->assertSame(0, DoseReminderService::sendDue());

        $this->at('08:05');
        $this->assertSame(1, DoseReminderService::sendDue());

        $alert = Notification::firstOrFail();
        $this->assertSame($user->id, $alert->user_id);
        $this->assertSame('dose_due', $alert->type);
        $this->assertStringContainsString('Rahim', $alert->message);
        $this->assertStringContainsString('Paracetamol', $alert->message);
        $this->assertStringContainsString('8:00 AM', $alert->message);
        $this->assertTrue($reminder->fresh()->last_notified_on->isToday());

        // Running again, even many times, does not create a duplicate.
        $this->assertSame(0, DoseReminderService::sendDue());
        $this->assertSame(0, DoseReminderService::sendDue());
        $this->assertSame(1, Notification::count());
    }

    public function test_f16_late_doses_and_inactive_medicines_get_no_alert(): void
    {
        $user = $this->makeUser();
        $member = $this->makeMember($user);
        $late = Reminder::create(['medication_id' => $this->medicine($user, ['name' => 'Late'], $member)->id, 'dose_time' => '06:00']);
        $stopped = Reminder::create(['medication_id' => $this->medicine($user, ['name' => 'Stopped', 'stopped_at' => now()->toDateString()], $member)->id, 'dose_time' => '08:00']);

        $this->at('08:30');

        // 06:00 is more than two hours ago, and the other medicine is stopped.
        $this->assertSame(0, DoseReminderService::sendDue());
        $this->assertSame(0, Notification::count());
    }

    public function test_f16_the_command_and_the_check_now_button_create_alerts(): void
    {
        $user = $this->makeUser();
        $stranger = $this->makeUser();
        $mine = $this->medicine($user);
        $theirs = $this->medicine($stranger, ['name' => 'Their pills']);
        Reminder::create(['medication_id' => $mine->id, 'dose_time' => '08:00']);
        Reminder::create(['medication_id' => $theirs->id, 'dose_time' => '08:00']);

        $this->at('08:10');

        // The button only creates alerts for the person who pressed it.
        $this->actingAs($user)->post(route('reminders.run'))->assertRedirect(route('reminders.index'))->assertSessionHas('status');
        $this->assertSame(1, Notification::where('user_id', $user->id)->count());
        $this->assertSame(0, Notification::where('user_id', $stranger->id)->count());

        // The scheduled command covers everyone else.
        $this->artisan('reminders:send')->assertExitCode(0);
        $this->assertSame(1, Notification::where('user_id', $stranger->id)->count());
        $this->assertSame(2, Notification::count());
    }

    // ---------- F18 finish: clash check ----------

    private function appointment($user, string $title, string $when, ?FamilyMember $member = null): Appointment
    {
        $member ??= FamilyMember::where('user_id', $user->id)->first() ?? $this->makeMember($user);

        return Appointment::create([
            'family_member_id' => $member->id, 'title' => $title, 'appointment_at' => $when,
        ]);
    }

    private function day(): string
    {
        return now()->addDays(5)->toDateString();
    }

    public function test_f18_appointments_closer_than_30_minutes_are_rejected(): void
    {
        $user = $this->makeUser();
        $member = $this->makeMember($user);
        $this->appointment($user, 'Dentist', $this->day() . ' 10:00:00', $member);
        $post = fn (string $time) => $this->actingAs($user)->post(route('appointments.store'), [
            'family_member_id' => $member->id, 'title' => 'New one', 'appointment_at' => $this->day() . 'T' . $time,
        ]);

        $post('10:15')->assertSessionHasErrors('appointment_at');
        $this->assertStringContainsString('Dentist', session('errors')->first('appointment_at'));
        $post('10:00')->assertSessionHasErrors('appointment_at');
        $post('09:31')->assertSessionHasErrors('appointment_at');
        $post('10:29')->assertSessionHasErrors('appointment_at');
        $this->assertSame(1, Appointment::count());

        // Exactly 30 minutes apart is fine, on either side.
        $post('10:30')->assertSessionHasNoErrors();
        $post('09:30')->assertSessionHasNoErrors();
        $this->assertSame(3, Appointment::count());
    }

    public function test_f18_other_people_and_other_days_do_not_clash(): void
    {
        $user = $this->makeUser();
        $first = $this->makeMember($user, 'Rahim');
        $second = $this->makeMember($user, 'Karima');
        $this->appointment($user, 'Dentist', $this->day() . ' 10:00:00', $first);

        $this->actingAs($user)->post(route('appointments.store'), [
            'family_member_id' => $second->id, 'title' => 'Eye test', 'appointment_at' => $this->day() . 'T10:00',
        ])->assertSessionHasNoErrors();

        $this->actingAs($user)->post(route('appointments.store'), [
            'family_member_id' => $first->id, 'title' => 'Next day', 'appointment_at' => now()->addDays(6)->toDateString() . 'T10:00',
        ])->assertSessionHasNoErrors();

        $this->assertSame(3, Appointment::count());
    }

    public function test_f18_editing_an_appointment_does_not_clash_with_itself(): void
    {
        $user = $this->makeUser();
        $member = $this->makeMember($user);
        $mine = $this->appointment($user, 'Check-up', $this->day() . ' 10:00:00', $member);
        $other = $this->appointment($user, 'Blood draw', $this->day() . ' 14:00:00', $member);

        // Saving the same time again is fine.
        $this->actingAs($user)->put(route('appointments.update', $mine), [
            'family_member_id' => $member->id, 'title' => 'Check-up (renamed)', 'appointment_at' => $this->day() . 'T10:00',
        ])->assertSessionHasNoErrors();
        $this->assertSame('Check-up (renamed)', $mine->fresh()->title);

        // Moving it next to the other one is not.
        $this->actingAs($user)->put(route('appointments.update', $mine), [
            'family_member_id' => $member->id, 'title' => 'Check-up (renamed)', 'appointment_at' => $this->day() . 'T14:10',
        ])->assertSessionHasErrors('appointment_at');
        $this->assertStringContainsString('Blood draw', session('errors')->first('appointment_at'));
        $this->assertSame('10:00', $mine->fresh()->appointment_at->format('H:i'));
    }

    public function test_f18_the_clash_helper_finds_the_nearest_appointment(): void
    {
        $user = $this->makeUser();
        $member = $this->makeMember($user);
        $existing = $this->appointment($user, 'Dentist', $this->day() . ' 10:00:00', $member);

        $at = now()->addDays(5)->setTime(10, 20);

        $this->assertSame($existing->id, Appointment::clashingWith($member->id, $at)->id);
        $this->assertNull(Appointment::clashingWith($member->id, $at, $existing->id));
        $this->assertNull(Appointment::clashingWith($member->id, now()->addDays(5)->setTime(11, 0)));
    }
}
