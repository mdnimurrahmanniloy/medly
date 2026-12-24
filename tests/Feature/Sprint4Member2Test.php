<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\CaregiverAccess;
use App\Models\FamilyMember;
use App\Models\MedicalDocument;
use App\Models\Measurement;
use App\Models\Medication;
use App\Models\ReferenceRange;
use App\Models\TestRequest;
use App\Models\User;
use App\Models\VaccinationRecord;
use App\Models\Vaccine;
use App\Models\Visit;
use App\Services\HealthSummaryBuilder;
use Database\Seeders\ReferenceRangeSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\MedlyTestCase;

// Sprint 4, Member 2: F8 Health Timeline, the F6 duplicate check, and the F5 rules in their pages.
class Sprint4Member2Test extends MedlyTestCase
{
    private function flatten($response): array
    {
        return $response->viewData('months')->flatten(1)->all();
    }

    private function caregiverFor(FamilyMember $member, string $permission): User
    {
        $caregiver = User::factory()->create(['role' => 'patient']);
        CaregiverAccess::create([
            'family_member_id' => $member->id, 'user_id' => $caregiver->id,
            'granted_by_user_id' => $member->user_id, 'permission' => $permission,
        ]);

        return $caregiver;
    }

    // ---------- F8 Health Timeline ----------

    private function fullHistory(FamilyMember $member): void
    {
        $this->seed(ReferenceRangeSeeder::class);
        $visit = Visit::create(['family_member_id' => $member->id, 'doctor_name' => 'Dr Rahman', 'visit_date' => now()->subDays(20)->toDateString(), 'diagnosis' => 'Asthma']);
        Visit::create(['family_member_id' => $member->id, 'doctor_name' => 'Dr Plain', 'visit_date' => now()->subDays(40)->toDateString()]);
        Medication::create(['family_member_id' => $member->id, 'name' => 'Inhaler', 'start_date' => now()->subDays(19)->toDateString(), 'stopped_at' => now()->subDays(5)->toDateString()]);
        TestRequest::create(['visit_id' => $visit->id, 'family_member_id' => $member->id, 'test_name' => 'Lung function', 'ordered_date' => now()->subDays(18)->toDateString(), 'expected_date' => now()->subDays(10)->toDateString(), 'status' => 'received', 'received_at' => now()->subDays(9)->toDateString()]);
        MedicalDocument::create(['family_member_id' => $member->id, 'title' => 'Chest report', 'type' => 'Test report', 'document_date' => now()->subDays(8)->toDateString(), 'file_path' => 'documents/a.pdf', 'original_name' => 'a.pdf', 'size' => 10]);
        Measurement::create(['family_member_id' => $member->id, 'reference_range_id' => ReferenceRange::where('type', 'Blood sugar (fasting)')->first()->id, 'value' => 180, 'measured_at' => now()->subDays(7), 'status' => 'high']);
        $vaccine = Vaccine::create(['name' => 'Flu shot', 'due_age_weeks' => 100]);
        VaccinationRecord::create(['family_member_id' => $member->id, 'vaccine_id' => $vaccine->id, 'date_given' => now()->subDays(6)->toDateString()]);
        Appointment::create(['family_member_id' => $member->id, 'title' => 'Follow-up', 'appointment_at' => now()->subDays(3)]);
    }

    public function test_f8_every_kind_of_event_appears_newest_first(): void
    {
        $user = $this->makeUser();
        $member = $this->makeMember($user);
        $this->fullHistory($member);

        $response = $this->actingAs($user)->get(route('timeline.index', ['family_member_id' => $member->id]))->assertOk();
        $titles = array_column($this->flatten($response), 'title');

        foreach (['Visit with Dr Rahman', 'Started Inhaler', 'Stopped Inhaler', 'Test ordered: Lung function', 'Report received: Lung function',
                  'Document: Chest report', 'Vaccine given: Flu shot', 'Appointment: Follow-up'] as $expected) {
            $this->assertContains($expected, $titles);
        }
        $this->assertTrue(collect($titles)->contains(fn ($t) => str_starts_with($t, 'Blood sugar (fasting): 180')));

        // Newest first.
        $dates = array_map(fn ($e) => $e['date']->timestamp, $this->flatten($response));
        $sorted = $dates;
        rsort($sorted);
        $this->assertSame($sorted, $dates);
        $this->assertSame('Appointment: Follow-up', $titles[0]);
    }

    public function test_f8_key_events_are_marked(): void
    {
        $user = $this->makeUser();
        $member = $this->makeMember($user);
        $this->fullHistory($member);

        $response = $this->actingAs($user)->get(route('timeline.index', ['family_member_id' => $member->id]))->assertOk()->assertSee('Key event');
        $byTitle = collect($this->flatten($response))->keyBy('title');

        $this->assertTrue($byTitle['Visit with Dr Rahman']['key']);          // has a diagnosis
        $this->assertFalse($byTitle['Visit with Dr Plain']['key']);          // no diagnosis
        $this->assertTrue($byTitle['Started Inhaler']['key']);
        $this->assertTrue($byTitle['Stopped Inhaler']['key']);
        $this->assertTrue(collect($this->flatten($response))->first(fn ($e) => $e['type'] === 'reading')['key']);   // abnormal reading
        $this->assertFalse($byTitle['Document: Chest report']['key']);
    }

    public function test_f8_the_filters_work(): void
    {
        $user = $this->makeUser();
        $member = $this->makeMember($user);
        $this->fullHistory($member);

        $response = $this->actingAs($user)->get(route('timeline.index', ['family_member_id' => $member->id, 'types' => ['visit']]))->assertOk();
        $this->assertSame(['visit'], collect($this->flatten($response))->pluck('type')->unique()->values()->all());

        // Only the last 15 days: the visits 20 and 40 days ago drop out.
        $response = $this->actingAs($user)->get(route('timeline.index', [
            'family_member_id' => $member->id, 'from' => now()->subDays(15)->toDateString(), 'to' => now()->toDateString(),
        ]))->assertOk();
        $titles = array_column($this->flatten($response), 'title');
        $this->assertNotContains('Visit with Dr Rahman', $titles);
        $this->assertNotContains('Visit with Dr Plain', $titles);
        $this->assertContains('Stopped Inhaler', $titles);

        $this->actingAs($user)->get(route('timeline.index', ['family_member_id' => $member->id, 'from' => '2026-05-10', 'to' => '2026-05-01']))
            ->assertSessionHasErrors('to');
        $this->actingAs($user)->get(route('timeline.index', ['family_member_id' => $member->id, 'types' => ['nonsense']]))
            ->assertSessionHasErrors('types.0');
    }

    public function test_f8_an_empty_period_shows_a_message_and_privacy_is_kept(): void
    {
        $user = $this->makeUser();
        $member = $this->makeMember($user);
        $this->fullHistory($member);

        $this->actingAs($user)->get(route('timeline.index', ['family_member_id' => $member->id, 'from' => '2020-01-01', 'to' => '2020-01-31']))
            ->assertOk()->assertSee('Nothing in this period');

        // Another user asking for this member's id gets their own (empty) timeline, never this one.
        $stranger = $this->makeUser();
        $this->actingAs($stranger)->get(route('timeline.index', ['family_member_id' => $member->id]))
            ->assertOk()->assertDontSee('Dr Rahman')->assertSee('Add a family member first');
    }

    public function test_f8_a_view_only_caregiver_can_use_the_timeline(): void
    {
        $owner = $this->makeUser();
        $member = $this->makeMember($owner);
        $this->fullHistory($member);
        $caregiver = $this->caregiverFor($member, 'view');

        $this->actingAs($caregiver)->get(route('timeline.index', ['family_member_id' => $member->id]))
            ->assertOk()->assertSee('Visit with Dr Rahman');
    }

    // ---------- F6 finish: the same file twice ----------

    private function upload($user, FamilyMember $member, string $content, string $title = 'Report')
    {
        return $this->actingAs($user)->post(route('documents.store'), [
            'family_member_id' => $member->id, 'title' => $title, 'type' => 'Test report',
            'document_date' => now()->subDay()->toDateString(),
            'file' => UploadedFile::fake()->createWithContent('scan.pdf', $content),
        ]);
    }

    public function test_f6_the_same_file_cannot_be_uploaded_twice_for_the_same_person(): void
    {
        Storage::fake('local');
        $user = $this->makeUser();
        $member = $this->makeMember($user);

        $this->upload($user, $member, 'identical bytes', 'First copy')->assertRedirect(route('documents.index'));
        $this->assertSame(hash('sha256', 'identical bytes'), MedicalDocument::firstOrFail()->file_hash);

        $this->upload($user, $member, 'identical bytes', 'Second copy')->assertSessionHasErrors('file');
        $this->assertStringContainsString('First copy', session('errors')->first('file'));
        $this->assertSame(1, MedicalDocument::count());
        $this->assertCount(1, Storage::disk('local')->allFiles('documents'));   // the second file was not stored
    }

    public function test_f6_other_people_and_other_files_are_not_duplicates(): void
    {
        Storage::fake('local');
        $user = $this->makeUser();
        $first = $this->makeMember($user, 'Rahim');
        $second = $this->makeMember($user, 'Karima');

        $this->upload($user, $first, 'file one');
        $this->upload($user, $first, 'file two')->assertSessionHasNoErrors();      // different content
        $this->upload($user, $second, 'file one')->assertSessionHasNoErrors();     // same content, different person

        $this->assertSame(3, MedicalDocument::count());
    }

    public function test_f6_the_backfill_command_fills_in_missing_fingerprints(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('documents/1/old.pdf', 'old file content');
        $user = $this->makeUser();
        $member = $this->makeMember($user);
        $old = MedicalDocument::create([
            'family_member_id' => $member->id, 'title' => 'Old upload', 'type' => 'Other', 'document_date' => now()->toDateString(),
            'file_path' => 'documents/1/old.pdf', 'original_name' => 'old.pdf', 'size' => 16,
        ]);
        $this->assertNull($old->file_hash);

        $this->artisan('documents:hash')->assertExitCode(0);

        $this->assertSame(hash('sha256', 'old file content'), $old->fresh()->file_hash);

        // The old file now counts for duplicate detection.
        $this->upload($user, $member, 'old file content')->assertSessionHasErrors('file');
    }

    // ---------- F10 finish: vaccinations in the summary ----------

    public function test_f10_the_summary_can_include_vaccinations(): void
    {
        $user = $this->makeUser();
        $member = $this->makeMember($user);
        $vaccine = Vaccine::create(['name' => 'BCG', 'due_age_weeks' => 0]);
        VaccinationRecord::create(['family_member_id' => $member->id, 'vaccine_id' => $vaccine->id, 'date_given' => now()->subDays(10)->toDateString()]);
        VaccinationRecord::create(['family_member_id' => $member->id, 'vaccine_id' => Vaccine::create(['name' => 'MR', 'due_age_weeks' => 39])->id, 'date_given' => now()->subYears(2)->toDateString()]);

        $summary = HealthSummaryBuilder::build($member, now()->subMonth(), now(), ['vaccinations']);

        $this->assertArrayHasKey('vaccinations', $summary);
        $this->assertSame(['BCG'], $summary['vaccinations']->pluck('vaccine.name')->all());
        $this->assertArrayHasKey('vaccinations', HealthSummaryBuilder::SECTIONS);

        $this->actingAs($user)->get(route('export.create'))->assertOk()->assertSee('Vaccinations');
    }

    // ---------- F5 in Member 2's pages ----------

    public function test_f5_visits_for_caregivers(): void
    {
        $owner = $this->makeUser();
        $member = $this->makeMember($owner);
        $visit = Visit::create(['family_member_id' => $member->id, 'doctor_name' => 'Dr Shared', 'visit_date' => now()->subDay()->toDateString()]);
        $viewer = $this->caregiverFor($member, 'view');
        $data = ['family_member_id' => $member->id, 'doctor_name' => 'Dr New', 'visit_date' => now()->subDay()->toDateString()];

        $this->actingAs($viewer)->get(route('visits.index'))->assertOk()->assertSee('Dr Shared');
        $this->actingAs($viewer)->post(route('visits.store'), $data)->assertForbidden();
        $this->actingAs($viewer)->patch(route('visits.close', $visit))->assertForbidden();
        $this->actingAs($viewer)->delete(route('visits.destroy', $visit))->assertForbidden();

        $editor = $this->caregiverFor($this->makeMember($owner, 'Second'), 'edit');
        $second = FamilyMember::where('name', 'Second')->first();
        $this->actingAs($editor)->post(route('visits.store'), ['family_member_id' => $second->id] + $data)->assertRedirect(route('visits.index'));
    }

    public function test_f5_test_reports_for_caregivers(): void
    {
        $owner = $this->makeUser();
        $member = $this->makeMember($owner);
        $visit = Visit::create(['family_member_id' => $member->id, 'doctor_name' => 'Dr Shared', 'visit_date' => now()->subDay()->toDateString()]);
        $test = TestRequest::create(['visit_id' => $visit->id, 'family_member_id' => $member->id, 'test_name' => 'Shared test', 'ordered_date' => now()->toDateString(), 'expected_date' => now()->addDays(3)->toDateString()]);
        $viewer = $this->caregiverFor($member, 'view');

        $this->actingAs($viewer)->get(route('tests.index'))->assertOk()->assertSee('Shared test');
        $this->actingAs($viewer)->post(route('tests.store'), [
            'visit_id' => $visit->id, 'test_name' => 'Sneaky', 'ordered_date' => now()->toDateString(), 'expected_date' => now()->addDay()->toDateString(),
        ])->assertForbidden();
        $this->actingAs($viewer)->patch(route('tests.dismiss', $test))->assertForbidden();
        $this->assertSame('pending', $test->fresh()->status);
    }

    public function test_f5_documents_for_caregivers(): void
    {
        Storage::fake('local');
        $owner = $this->makeUser();
        $member = $this->makeMember($owner);
        $this->upload($owner, $member, 'owner file', 'Owner document');
        $document = MedicalDocument::firstOrFail();
        $viewer = $this->caregiverFor($member, 'view');

        // Looking and downloading: yes.
        $this->actingAs($viewer)->get(route('documents.index'))->assertOk()->assertSee('Owner document');
        $this->actingAs($viewer)->get(route('documents.download', $document))->assertOk();
        $this->actingAs($viewer)->get(route('documents.view', $document))->assertOk();

        // Uploading, changing, deleting: no.
        $this->upload($viewer, $member, 'viewer file', 'Viewer document')->assertForbidden();
        $this->actingAs($viewer)->put(route('documents.update', $document), ['title' => 'Hacked', 'type' => 'Other', 'document_date' => now()->toDateString()])->assertForbidden();
        $this->actingAs($viewer)->delete(route('documents.destroy', $document))->assertForbidden();
        $this->assertSame('Owner document', $document->fresh()->title);

        // An edit caregiver can upload.
        $editor = $this->caregiverFor($member, 'edit');
        $this->upload($editor, $member, 'editor file', 'Editor document')->assertRedirect(route('documents.index'));
    }

    public function test_f5_the_summary_page_lists_shared_members(): void
    {
        $owner = $this->makeUser();
        $member = $this->makeMember($owner, 'Shared Rahim');
        $viewer = $this->caregiverFor($member, 'view');

        $this->actingAs($viewer)->get(route('export.create'))->assertOk()->assertSee('Shared Rahim');
    }
}
