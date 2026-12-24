<?php

namespace Tests\Feature;

use App\Models\CaregiverAccess;
use App\Models\DoctorProfile;
use App\Models\FamilyMember;
use App\Models\MedicalDocument;
use App\Models\Medication;
use App\Models\ShareConsent;
use App\Models\ShareSession;
use App\Models\User;
use App\Models\Visit;
use App\Services\ShareableRecords;
use Illuminate\Support\Facades\Storage;
use Tests\MedlyTestCase;

// Sprint 4, Member 3: F12 Selective Sharing and Revocation, F13 Doctor Access Portal.
class Sprint4Member3Test extends MedlyTestCase
{
    // An owner with a family member, two documents, a visit and a medicine, and an active session.
    private function setUpSharing(): array
    {
        $owner = $this->makeUser();
        $member = $this->makeMember($owner);

        $shared = $this->document($member, 'Shared report');
        $private = $this->document($member, 'Private report');
        $visit = Visit::create(['family_member_id' => $member->id, 'doctor_name' => 'Dr Shared Visit', 'visit_date' => now()->subDays(2)->toDateString(), 'diagnosis' => 'Flu']);
        $medicine = Medication::create(['family_member_id' => $member->id, 'name' => 'Private medicine', 'start_date' => now()->toDateString()]);

        $session = ShareSession::create([
            'family_member_id' => $member->id, 'user_id' => $owner->id, 'token' => ShareSession::newToken(),
            'expires_at' => now()->addHours(3), 'status' => 'active',
        ]);

        return compact('owner', 'member', 'shared', 'private', 'visit', 'medicine', 'session');
    }

    private function document(FamilyMember $member, string $title, string $path = 'documents/x.pdf'): MedicalDocument
    {
        return MedicalDocument::create([
            'family_member_id' => $member->id, 'title' => $title, 'type' => 'Test report', 'document_date' => now()->subDay()->toDateString(),
            'file_path' => $path, 'original_name' => 'x.pdf', 'size' => 10,
        ]);
    }

    private function chooseRecords(array $ctx, array $records, bool $consent = true)
    {
        return $this->actingAs($ctx['owner'])->put(route('sharing.saveRecords', $ctx['session']), ['records' => $records] + ($consent ? ['consent' => '1'] : []));
    }

    private function doctor(string $status = 'approved', string $name = 'Doctor Strange'): User
    {
        $doctor = User::factory()->create(['role' => 'doctor', 'name' => $name]);
        DoctorProfile::create(['user_id' => $doctor->id, 'license_number' => 'BMDC-' . $doctor->id, 'status' => $status]);

        return $doctor;
    }

    // ---------- F12 choosing records ----------

    public function test_f12_creating_a_session_leads_to_the_choose_records_page(): void
    {
        $owner = $this->makeUser();
        $member = $this->makeMember($owner);

        $response = $this->actingAs($owner)->post(route('sharing.store'), ['family_member_id' => $member->id, 'duration' => '24h']);

        $session = ShareSession::firstOrFail();
        $response->assertRedirect(route('sharing.records', $session));
    }

    public function test_f12_the_owner_picks_records_and_gives_consent(): void
    {
        $ctx = $this->setUpSharing();

        $this->actingAs($ctx['owner'])->get(route('sharing.records', $ctx['session']))
            ->assertOk()->assertSee('Shared report')->assertSee('Private report')->assertSee('Dr Shared Visit')->assertSee('Private medicine');

        $this->chooseRecords($ctx, ['document' => [$ctx['shared']->id], 'visit' => [$ctx['visit']->id]])
            ->assertRedirect(route('sharing.show', $ctx['session']));

        $session = $ctx['session']->fresh();
        $this->assertSame(2, $session->records()->count());
        $this->assertTrue($session->includesRecord('document', $ctx['shared']->id));
        $this->assertFalse($session->includesRecord('document', $ctx['private']->id));
        $this->assertTrue($session->hasConsent());
        $this->assertDatabaseHas('audit_logs', ['action' => 'share.records_updated', 'family_member_id' => $ctx['member']->id]);

        $this->actingAs($ctx['owner'])->get(route('sharing.records', $ctx['session']))->assertOk();   // the page remembers the choice
    }

    public function test_f12_consent_is_required_when_records_are_selected(): void
    {
        $ctx = $this->setUpSharing();

        $this->chooseRecords($ctx, ['document' => [$ctx['shared']->id]], consent: false)->assertSessionHasErrors('consent');

        $this->assertSame(0, $ctx['session']->records()->count());
        $this->assertFalse($ctx['session']->hasConsent());
    }

    public function test_f12_records_of_other_people_cannot_be_added_by_changing_ids(): void
    {
        $ctx = $this->setUpSharing();
        $strangerMember = $this->makeMember($this->makeUser(), 'Stranger Kid');
        $foreignDocument = $this->document($strangerMember, 'Foreign report');

        $this->chooseRecords($ctx, ['document' => [$ctx['shared']->id, $foreignDocument->id], 'visit' => [999999]]);

        $session = $ctx['session']->fresh();
        $this->assertTrue($session->includesRecord('document', $ctx['shared']->id));
        $this->assertFalse($session->includesRecord('document', $foreignDocument->id));
        $this->assertSame(1, $session->records()->count());
    }

    public function test_f12_changing_the_choice_replaces_it_and_clearing_it_removes_consent(): void
    {
        $ctx = $this->setUpSharing();

        $this->chooseRecords($ctx, ['document' => [$ctx['shared']->id]]);
        $this->chooseRecords($ctx, ['medication' => [$ctx['medicine']->id]]);

        $session = $ctx['session']->fresh();
        $this->assertFalse($session->includesRecord('document', $ctx['shared']->id));
        $this->assertTrue($session->includesRecord('medication', $ctx['medicine']->id));

        $this->chooseRecords($ctx, [], consent: false)->assertSessionHasNoErrors();
        $this->assertSame(0, $session->records()->count());
        $this->assertFalse($session->hasConsent());
    }

    public function test_f12_only_the_owner_can_choose_and_only_for_active_sessions(): void
    {
        $ctx = $this->setUpSharing();
        $caregiver = User::factory()->create(['role' => 'patient']);
        CaregiverAccess::create(['family_member_id' => $ctx['member']->id, 'user_id' => $caregiver->id, 'granted_by_user_id' => $ctx['owner']->id, 'permission' => 'edit']);

        foreach ([$this->makeUser(), $caregiver] as $outsider) {
            $this->actingAs($outsider)->get(route('sharing.records', $ctx['session']))->assertForbidden();
            $this->actingAs($outsider)->put(route('sharing.saveRecords', $ctx['session']), ['records' => ['document' => [$ctx['shared']->id]], 'consent' => '1'])->assertForbidden();
        }

        // A revoked session cannot be changed.
        $this->actingAs($ctx['owner'])->patch(route('sharing.revoke', $ctx['session']));
        $this->actingAs($ctx['owner'])->get(route('sharing.records', $ctx['session']))->assertRedirect(route('sharing.show', $ctx['session']))->assertSessionHas('error');
    }

    public function test_f12_the_link_page_summarises_what_is_shared(): void
    {
        if (! class_exists(\BaconQrCode\Writer::class)) {
            $this->markTestSkipped('Install the QR library first: composer require bacon/bacon-qr-code');
        }
        $ctx = $this->setUpSharing();
        $this->chooseRecords($ctx, ['document' => [$ctx['shared']->id], 'visit' => [$ctx['visit']->id]]);

        $this->actingAs($ctx['owner'])->get(route('sharing.show', $ctx['session']))
            ->assertOk()->assertSee('Consent given')->assertSee('Documents: 1')->assertSee('Doctor visits: 1');
        $this->actingAs($ctx['owner'])->get(route('sharing.index'))->assertOk();
    }

    // ---------- F13 the doctor portal ----------

    public function test_f13_a_verified_doctor_sees_only_the_chosen_records_read_only(): void
    {
        $ctx = $this->setUpSharing();
        $this->chooseRecords($ctx, ['document' => [$ctx['shared']->id], 'visit' => [$ctx['visit']->id]]);
        $doctor = $this->doctor();

        $this->actingAs($doctor)->get(route('share.open', $ctx['session']->token))
            ->assertOk()
            ->assertSee($ctx['member']->name)
            ->assertSee('Shared report')->assertSee('Dr Shared Visit')
            ->assertDontSee('Private report')->assertDontSee('Private medicine')
            ->assertSee('Access ends in')
            ->assertDontSee('Delete')->assertDontSee('name="records', false);    // nothing to change
    }

    public function test_f13_without_consent_nothing_is_shown(): void
    {
        $ctx = $this->setUpSharing();
        // Records exist in the session but the owner never agreed.
        $ctx['session']->records()->create(['record_type' => 'document', 'record_id' => $ctx['shared']->id]);

        $this->actingAs($this->doctor())->get(route('share.open', $ctx['session']->token))
            ->assertOk()->assertSee('No records have been shared yet')->assertDontSee('Shared report');
    }

    public function test_f13_only_verified_doctors_may_enter(): void
    {
        $ctx = $this->setUpSharing();
        $this->chooseRecords($ctx, ['document' => [$ctx['shared']->id]]);
        $url = route('share.open', $ctx['session']->token);

        auth()->logout();
        $this->get($url)->assertRedirect(route('login'));                                           // not logged in
        $this->actingAs($ctx['owner'])->get($url)->assertForbidden()->assertSee('Doctor accounts only');   // a patient
        $this->actingAs($this->doctor('pending'))->get($url)->assertForbidden()->assertSee('not verified');
        $this->actingAs($this->doctor('rejected'))->get($url)->assertForbidden()->assertSee('not verified');
        $this->actingAs($this->doctor())->get($url)->assertOk();
    }

    public function test_f13_expired_revoked_and_unknown_links_are_denied(): void
    {
        $ctx = $this->setUpSharing();
        $this->chooseRecords($ctx, ['document' => [$ctx['shared']->id]]);
        $doctor = $this->doctor();

        $expired = ShareSession::create(['family_member_id' => $ctx['member']->id, 'user_id' => $ctx['owner']->id, 'token' => ShareSession::newToken(), 'expires_at' => now()->subMinute(), 'status' => 'active']);
        $this->actingAs($doctor)->get(route('share.open', $expired->token))->assertStatus(410)->assertSee('expired');

        $this->actingAs($doctor)->get(route('share.open', 'made-up-token'))->assertNotFound()->assertSee('not found');

        // Revoking cuts access on the very next request.
        $this->actingAs($doctor)->get(route('share.open', $ctx['session']->token))->assertOk();
        $this->actingAs($ctx['owner'])->patch(route('sharing.revoke', $ctx['session']));
        $this->actingAs($doctor)->get(route('share.open', $ctx['session']->token))->assertStatus(410)->assertSee('cancelled');
    }

    public function test_f13_an_expiry_in_the_middle_of_a_session_denies_access(): void
    {
        $ctx = $this->setUpSharing();
        $this->chooseRecords($ctx, ['document' => [$ctx['shared']->id]]);
        $doctor = $this->doctor();

        $this->actingAs($doctor)->get(route('share.open', $ctx['session']->token))->assertOk();

        $this->travel(4)->hours();   // the session lasted 3 hours

        $this->actingAs($doctor)->get(route('share.open', $ctx['session']->token))->assertStatus(410);
    }

    public function test_f13_a_shared_file_can_be_opened_but_an_unshared_one_cannot(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('documents/a.pdf', 'shared file');
        Storage::disk('local')->put('documents/b.pdf', 'private file');
        $ctx = $this->setUpSharing();
        $ctx['shared']->update(['file_path' => 'documents/a.pdf']);
        $ctx['private']->update(['file_path' => 'documents/b.pdf']);
        $this->chooseRecords($ctx, ['document' => [$ctx['shared']->id]]);
        $doctor = $this->doctor();
        $token = $ctx['session']->token;

        $this->actingAs($doctor)->get(route('share.document', [$token, $ctx['shared']]))->assertOk();
        $this->actingAs($doctor)->get(route('share.document', [$token, $ctx['private']]))->assertNotFound();
        $this->actingAs($ctx['owner'])->get(route('share.document', [$token, $ctx['shared']]))->assertForbidden();   // not a doctor
        $this->actingAs($this->doctor('pending', 'Pending Doc'))->get(route('share.document', [$token, $ctx['shared']]))->assertForbidden();

        $this->actingAs($ctx['owner'])->patch(route('sharing.revoke', $ctx['session']));
        $this->actingAs($doctor)->get(route('share.document', [$token, $ctx['shared']]))->assertStatus(410);
    }

    public function test_f13_every_doctor_view_is_in_the_owners_activity_log(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('documents/a.pdf', 'shared file');
        $ctx = $this->setUpSharing();
        $ctx['shared']->update(['file_path' => 'documents/a.pdf']);
        $this->chooseRecords($ctx, ['document' => [$ctx['shared']->id]]);
        $doctor = $this->doctor('approved', 'Doctor Strange');

        $this->actingAs($doctor)->get(route('share.open', $ctx['session']->token));
        $this->actingAs($doctor)->get(route('share.document', [$ctx['session']->token, $ctx['shared']]));

        $this->assertDatabaseHas('audit_logs', ['action' => 'share.viewed', 'user_id' => $doctor->id, 'family_member_id' => $ctx['member']->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'share.document_viewed', 'user_id' => $doctor->id]);

        $this->actingAs($ctx['owner'])->get(route('audit.index'))->assertOk()->assertSee('Share viewed')->assertSee('Doctor Strange');
    }

    public function test_f13_the_public_page_points_doctors_to_the_portal(): void
    {
        $ctx = $this->setUpSharing();

        $this->get(route('share.public', $ctx['session']->token))
            ->assertOk()->assertSee('open the records')->assertSee(route('share.open', $ctx['session']->token), false)->assertDontSee($ctx['member']->name);
    }

    public function test_the_shareable_records_helper_only_returns_the_members_own_records(): void
    {
        $ctx = $this->setUpSharing();
        $other = $this->document($this->makeMember($this->makeUser(), 'Other Kid'), 'Other report');

        $ids = ShareableRecords::validIds($ctx['member'], 'document', [$ctx['shared']->id, $ctx['private']->id, $other->id, 'abc']);

        $this->assertEqualsCanonicalizing([$ctx['shared']->id, $ctx['private']->id], $ids);
        $this->assertSame([], ShareableRecords::validIds($ctx['member'], 'visit', []));
    }
}
