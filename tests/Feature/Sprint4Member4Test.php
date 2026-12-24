<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\CaregiverAccess;
use App\Models\DoseLog;
use App\Models\FamilyMember;
use App\Models\Measurement;
use App\Models\Medication;
use App\Models\Notification;
use App\Models\ReferenceRange;
use App\Models\Reminder;
use App\Models\User;
use App\Services\AdherenceCalculator;
use App\Services\ChartBuilder;
use Carbon\Carbon;
use Database\Seeders\ReferenceRangeSeeder;
use Illuminate\Support\Facades\DB;
use Tests\MedlyTestCase;

// Sprint 4, Member 4: F17 Adherence Tracking, the F19 trend chart, and the F5 rules in their pages.
class Sprint4Member4Test extends MedlyTestCase
{
    private function caregiverFor(FamilyMember $member, string $permission): User
    {
        $caregiver = User::factory()->create(['role' => 'patient']);
        CaregiverAccess::create([
            'family_member_id' => $member->id, 'user_id' => $caregiver->id,
            'granted_by_user_id' => $member->user_id, 'permission' => $permission,
        ]);

        return $caregiver;
    }

    // A medicine started $daysAgo days ago, with a dose time that also "existed" since then.
    private function scheduled(FamilyMember $member, int $daysAgo, string $time = '08:00', array $medicine = []): Reminder
    {
        $medication = Medication::create($medicine + [
            'family_member_id' => $member->id, 'name' => 'Metformin', 'dose' => '500 mg',
            'start_date' => now()->subDays($daysAgo)->toDateString(),
        ]);
        $reminder = Reminder::create(['medication_id' => $medication->id, 'dose_time' => $time]);
        DB::table('reminders')->where('id', $reminder->id)->update(['created_at' => now()->subDays($daysAgo)->startOfDay()]);

        return $reminder->fresh();
    }

    private function log(Reminder $reminder, int $daysAgo, string $status): void
    {
        DoseLog::create(['reminder_id' => $reminder->id, 'log_date' => now()->subDays($daysAgo)->toDateString(), 'status' => $status]);
    }

    private function atNoon(): void
    {
        $this->travelTo(now()->setTime(12, 0));
    }

    // ---------- F17 marking doses ----------

    public function test_f17_a_dose_can_be_marked_taken_or_missed_once_a_day(): void
    {
        $user = $this->makeUser();
        $reminder = $this->scheduled($this->makeMember($user), 1);

        $this->actingAs($user)->post(route('reminders.log', $reminder), ['status' => 'taken'])->assertRedirect(route('reminders.index'));
        $this->assertDatabaseHas('dose_logs', ['reminder_id' => $reminder->id, 'status' => 'taken']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'dose.taken']);

        // Changing the answer updates the same row.
        $this->actingAs($user)->post(route('reminders.log', $reminder), ['status' => 'missed']);
        $this->assertSame(1, DoseLog::count());
        $this->assertSame('missed', DoseLog::first()->status);

        $this->actingAs($user)->get(route('reminders.index'))->assertOk()->assertSee('Missed');
    }

    public function test_f17_bad_answers_and_stopped_medicines_are_rejected(): void
    {
        $user = $this->makeUser();
        $member = $this->makeMember($user);
        $reminder = $this->scheduled($member, 1);
        $stopped = $this->scheduled($member, 1, '09:00', ['name' => 'Old', 'stopped_at' => now()->toDateString()]);

        $this->actingAs($user)->post(route('reminders.log', $reminder), ['status' => 'maybe'])->assertSessionHasErrors('status');
        $this->actingAs($user)->post(route('reminders.log', $stopped), ['status' => 'taken'])->assertSessionHasErrors('status');
        $this->assertSame(0, DoseLog::count());
    }

    // ---------- F17 the calculation ----------

    public function test_f17_adherence_counts_taken_and_missed_doses(): void
    {
        $this->atNoon();
        $user = $this->makeUser();
        $member = $this->makeMember($user);
        $reminder = $this->scheduled($member, 4);          // 08:00 every day, for 5 days including today (already passed at 12:00)

        $this->log($reminder, 4, 'taken');
        $this->log($reminder, 3, 'taken');
        $this->log($reminder, 2, 'taken');
        $this->log($reminder, 1, 'missed');                 // marked missed
        // today: no answer, so it counts as missed

        $result = AdherenceCalculator::forMember($member, today()->subDays(4), today());

        $this->assertSame(5, $result['scheduled']);
        $this->assertSame(3, $result['taken']);
        $this->assertSame(2, $result['missed']);
        $this->assertSame(60, $result['percent']);
        $this->assertCount(1, $result['medicines']);
        $this->assertSame(60, $result['medicines'][0]['percent']);

        $this->assertSame(['No answer recorded', 'Marked as missed'], $result['missedDoses']->pluck('reason')->all());   // newest first
    }

    public function test_f17_doses_later_today_and_the_period_are_respected(): void
    {
        $this->atNoon();
        $user = $this->makeUser();
        $member = $this->makeMember($user);
        $evening = $this->scheduled($member, 2, '20:00');

        // 20:00 today has not happened yet at 12:00, so only the two earlier days count.
        $result = AdherenceCalculator::forMember($member, today()->subDays(2), today());
        $this->assertSame(2, $result['scheduled']);

        // A shorter period counts fewer doses.
        $result = AdherenceCalculator::forMember($member, today()->subDays(1), today());
        $this->assertSame(1, $result['scheduled']);

        // A period that ends in the future is cut off at today.
        $result = AdherenceCalculator::forMember($member, today()->subDays(2), today()->addDays(10));
        $this->assertSame(2, $result['scheduled']);
    }

    public function test_f17_stopped_medicines_and_late_dose_times_only_count_while_they_existed(): void
    {
        $this->atNoon();
        $user = $this->makeUser();
        $member = $this->makeMember($user);

        // Stopped two days ago: the days after that are not scheduled.
        $stopped = $this->scheduled($member, 5, '08:00', ['name' => 'Stopped one', 'stopped_at' => now()->subDays(2)->toDateString()]);
        $result = AdherenceCalculator::forMember($member, today()->subDays(5), today());
        $this->assertSame(4, $result['scheduled']);   // days -5, -4, -3, -2

        // A dose time added today does not create a history of missed doses.
        $fresh = Reminder::create(['medication_id' => Medication::create(['family_member_id' => $member->id, 'name' => 'New plan', 'start_date' => now()->subDays(5)->toDateString()])->id, 'dose_time' => '08:00']);
        $result = AdherenceCalculator::forMember($member, today()->subDays(5), today());
        $newPlan = collect($result['medicines'])->firstWhere('medicine', 'New plan');
        $this->assertSame(1, $newPlan['scheduled']);   // only today
    }

    public function test_f17_nothing_scheduled_means_no_percentage(): void
    {
        $user = $this->makeUser();
        $member = $this->makeMember($user);
        Medication::create(['family_member_id' => $member->id, 'name' => 'No times', 'start_date' => now()->subDays(3)->toDateString()]);

        $result = AdherenceCalculator::forMember($member, today()->subDays(6), today());

        $this->assertSame(0, $result['scheduled']);
        $this->assertNull($result['percent']);
        $this->assertSame([], $result['medicines']);
        $this->assertNull(AdherenceCalculator::percent(0, 0));
        $this->assertSame(80, AdherenceCalculator::percent(8, 10));
    }

    // ---------- F17 the page ----------

    public function test_f17_the_adherence_page_shows_the_numbers_and_the_missed_list(): void
    {
        $this->atNoon();
        $user = $this->makeUser();
        $member = $this->makeMember($user);
        $reminder = $this->scheduled($member, 4);
        foreach ([4, 3, 2] as $daysAgo) {
            $this->log($reminder, $daysAgo, 'taken');
        }
        $this->log($reminder, 1, 'missed');

        $this->actingAs($user)->get(route('adherence.index', ['family_member_id' => $member->id, 'days' => 7]))
            ->assertOk()->assertSee('60%')->assertSee('3 of 5 doses taken')->assertSee('Metformin')
            ->assertSee('Marked as missed')->assertSee('No answer recorded');
    }

    public function test_f17_the_page_validates_the_period_and_keeps_privacy(): void
    {
        $user = $this->makeUser();
        $member = $this->makeMember($user);
        $this->scheduled($member, 3);

        $this->actingAs($user)->get(route('adherence.index', ['days' => 5]))->assertSessionHasErrors('days');

        $this->actingAs($this->makeUser())->get(route('adherence.index', ['family_member_id' => $member->id]))
            ->assertOk()->assertDontSee('Metformin')->assertSee('Add a family member first');

        $this->actingAs($user)->get(route('adherence.index'))->assertOk();   // no data yet is fine
    }

    // ---------- F19 the chart ----------

    private function points(array $values, string $status = 'normal'): \Illuminate\Support\Collection
    {
        $start = Carbon::parse('2026-06-01 08:00');

        return collect($values)->map(fn ($value, $i) => [
            'time' => $start->copy()->addDays($i), 'value' => (float) $value, 'status' => $status,
        ]);
    }

    public function test_f19_the_chart_builder_positions_every_point_inside_the_plot(): void
    {
        $chart = ChartBuilder::line($this->points([90, 150, 70, 110]), 70.0, 100.0);

        $this->assertCount(4, $chart['points']);
        $this->assertSame(4, count(explode(' ', $chart['polyline'])));

        foreach ($chart['points'] as $dot) {
            $this->assertGreaterThanOrEqual($chart['left'], $dot['x']);
            $this->assertLessThanOrEqual($chart['right'], $dot['x']);
            $this->assertGreaterThanOrEqual(0, $dot['y']);
            $this->assertLessThanOrEqual($chart['bottom'], $dot['y']);
        }

        // Later readings are further right. A higher value is higher up (smaller y).
        $this->assertLessThan($chart['points'][3]['x'], $chart['points'][0]['x']);
        $this->assertLessThan($chart['points'][0]['y'], $chart['points'][1]['y']);     // 150 above 90
        $this->assertGreaterThan($chart['points'][0]['y'], $chart['points'][2]['y']);  // 70 below 90

        // The normal range band sits between its two limits.
        $this->assertNotNull($chart['band']);
        $this->assertGreaterThan(0, $chart['band']['height']);
        $this->assertCount(5, $chart['yTicks']);
        $this->assertCount(3, $chart['xTicks']);
    }

    public function test_f19_the_chart_builder_handles_one_point_flat_values_and_no_range(): void
    {
        $single = ChartBuilder::line($this->points([80]), null, null);
        $this->assertCount(1, $single['points']);
        $this->assertNull($single['band']);
        $this->assertEqualsWithDelta(($single['left'] + $single['right']) / 2, $single['points'][0]['x'], 1);
        $this->assertCount(1, $single['xTicks']);

        $flat = ChartBuilder::line($this->points([80, 80, 80]), 70.0, 100.0);
        $this->assertCount(3, $flat['points']);
        $this->assertSame($flat['points'][0]['y'], $flat['points'][2]['y']);

        $colors = ChartBuilder::line(collect([
            ['time' => Carbon::parse('2026-06-01'), 'value' => 180.0, 'status' => 'high'],
            ['time' => Carbon::parse('2026-06-02'), 'value' => 50.0, 'status' => 'low'],
        ]), 70.0, 100.0)['points'];
        $this->assertSame('#dc2626', $colors[0]['color']);
        $this->assertSame('#0284c7', $colors[1]['color']);
    }

    public function test_f19_the_chart_page_draws_the_readings(): void
    {
        $this->seed(ReferenceRangeSeeder::class);
        $user = $this->makeUser();
        $member = $this->makeMember($user);
        $sugar = ReferenceRange::where('type', 'Blood sugar (fasting)')->firstOrFail();

        foreach ([[10, 90, 'normal'], [6, 180, 'high'], [2, 60, 'low']] as [$daysAgo, $value, $status]) {
            Measurement::create(['family_member_id' => $member->id, 'reference_range_id' => $sugar->id, 'value' => $value, 'measured_at' => now()->subDays($daysAgo), 'status' => $status]);
        }

        $this->actingAs($user)->get(route('measurements.chart', ['family_member_id' => $member->id, 'reference_range_id' => $sugar->id, 'days' => 30]))
            ->assertOk()
            ->assertSee('<polyline', false)->assertSee('<circle', false)
            ->assertSee('Outside normal range')->assertSee('Normal range')
            ->assertSee('180');

        $this->actingAs($user)->get(route('measurements.index'))->assertOk()->assertSee('View chart');
    }

    public function test_f19_empty_period_invalid_period_and_privacy(): void
    {
        $this->seed(ReferenceRangeSeeder::class);
        $user = $this->makeUser();
        $member = $this->makeMember($user);

        $this->actingAs($user)->get(route('measurements.chart', ['family_member_id' => $member->id]))->assertOk()->assertSee('No readings to draw');
        $this->actingAs($user)->get(route('measurements.chart', ['days' => 7]))->assertSessionHasErrors('days');

        $sugar = ReferenceRange::where('type', 'Blood sugar (fasting)')->firstOrFail();
        Measurement::create(['family_member_id' => $member->id, 'reference_range_id' => $sugar->id, 'value' => 95, 'measured_at' => now()->subDay(), 'status' => 'normal']);

        $this->actingAs($this->makeUser())->get(route('measurements.chart', ['family_member_id' => $member->id, 'reference_range_id' => $sugar->id]))
            ->assertOk()->assertDontSee('<polyline', false);

        // Readings older than the period are left out.
        Measurement::query()->update(['measured_at' => now()->subDays(100)]);
        $this->actingAs($user)->get(route('measurements.chart', ['family_member_id' => $member->id, 'reference_range_id' => $sugar->id, 'days' => 30]))
            ->assertOk()->assertSee('No readings to draw');
    }

    // ---------- F5 in Member 4's pages ----------

    public function test_f5_appointments_for_caregivers(): void
    {
        $owner = $this->makeUser();
        $member = $this->makeMember($owner);
        Appointment::create(['family_member_id' => $member->id, 'title' => 'Shared checkup', 'appointment_at' => now()->addDays(3)]);
        $viewer = $this->caregiverFor($member, 'view');
        $data = ['family_member_id' => $member->id, 'title' => 'New one', 'appointment_at' => now()->addDays(9)->format('Y-m-d\TH:i')];

        $this->actingAs($viewer)->get(route('appointments.index'))->assertOk()->assertSee('Shared checkup');
        $this->actingAs($viewer)->post(route('appointments.store'), $data)->assertForbidden();
        $this->actingAs($viewer)->delete(route('appointments.destroy', Appointment::first()))->assertForbidden();

        $editor = $this->caregiverFor($member, 'edit');
        $this->actingAs($editor)->post(route('appointments.store'), $data)->assertRedirect(route('appointments.index'));
    }

    public function test_f5_readings_for_caregivers_and_the_alert_goes_to_the_owner(): void
    {
        $this->seed(ReferenceRangeSeeder::class);
        $owner = $this->makeUser();
        $member = $this->makeMember($owner);
        $sugar = ReferenceRange::where('type', 'Blood sugar (fasting)')->firstOrFail();
        Measurement::create(['family_member_id' => $member->id, 'reference_range_id' => $sugar->id, 'value' => 90, 'measured_at' => now()->subDay(), 'status' => 'normal']);
        $viewer = $this->caregiverFor($member, 'view');
        $data = ['family_member_id' => $member->id, 'reference_range_id' => $sugar->id, 'value' => 200, 'measured_at' => now()->subHour()->format('Y-m-d\TH:i')];

        $this->actingAs($viewer)->get(route('measurements.index'))->assertOk()->assertSee('Blood sugar');
        $this->actingAs($viewer)->post(route('measurements.store'), $data)->assertForbidden();

        $editor = $this->caregiverFor($member, 'edit');
        $this->actingAs($editor)->post(route('measurements.store'), $data)->assertRedirect(route('measurements.index'))->assertSessionHas('warning');

        // The alert is for the person who owns the family member, not the caregiver.
        $alert = Notification::where('type', 'abnormal_reading')->firstOrFail();
        $this->assertSame($owner->id, $alert->user_id);
    }

    public function test_f5_reminders_and_dose_marking_for_caregivers(): void
    {
        $owner = $this->makeUser();
        $member = $this->makeMember($owner);
        $reminder = $this->scheduled($member, 1, '08:00');
        $viewer = $this->caregiverFor($member, 'view');

        $this->actingAs($viewer)->get(route('reminders.index'))->assertOk()->assertSee('Metformin');
        $this->actingAs($viewer)->post(route('reminders.store'), ['medication_id' => $reminder->medication_id, 'dose_time' => '20:00'])->assertForbidden();
        $this->actingAs($viewer)->post(route('reminders.log', $reminder), ['status' => 'taken'])->assertForbidden();
        $this->actingAs($viewer)->get(route('adherence.index', ['family_member_id' => $member->id]))->assertOk();

        $editor = $this->caregiverFor($member, 'edit');
        $this->actingAs($editor)->post(route('reminders.log', $reminder), ['status' => 'taken'])->assertRedirect(route('reminders.index'));
        $this->assertDatabaseHas('dose_logs', ['reminder_id' => $reminder->id, 'status' => 'taken']);
    }
}
