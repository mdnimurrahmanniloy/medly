<?php

namespace Tests\Feature;

use App\Models\DoctorProfile;
use App\Models\ShareSession;
use App\Services\QrCodeMaker;
use Tests\MedlyTestCase;

// Sprint 3, Member 3: F11 Temporary QR Sharing Session and the F14 resubmit rule.
class Sprint3Member3Test extends MedlyTestCase
{
    private function sessionFor($user, array $overrides = []): ShareSession
    {
        $member = $this->makeMember($user);

        return ShareSession::create($overrides + [
            'family_member_id' => $member->id, 'user_id' => $user->id, 'token' => ShareSession::newToken(),
            'expires_at' => now()->addHours(2), 'status' => 'active',
        ]);
    }

    private function requireQr(): void
    {
        if (! class_exists(\BaconQrCode\Writer::class)) {
            $this->markTestSkipped('Install the QR library first: composer require bacon/bacon-qr-code');
        }
    }

    // ---------- F11 creating sessions ----------

    public function test_f11_a_session_is_created_with_a_random_token_and_expiry(): void
    {
        $user = $this->makeUser();
        $member = $this->makeMember($user);

        $this->actingAs($user)->post(route('sharing.store'), ['family_member_id' => $member->id, 'duration' => '24h'])
            ->assertRedirect();

        $session = ShareSession::firstOrFail();
        $this->assertSame(48, strlen($session->token));
        $this->assertSame('active', $session->status);
        $this->assertSame($user->id, $session->user_id);
        $this->assertEqualsWithDelta(now()->addDay()->timestamp, $session->expires_at->timestamp, 120);
        $this->assertDatabaseHas('audit_logs', ['action' => 'share.created', 'family_member_id' => $member->id]);
    }

    public function test_f11_each_session_gets_a_different_token_and_the_duration_choices_work(): void
    {
        $user = $this->makeUser();
        $member = $this->makeMember($user);

        foreach (['1h' => 60, '24h' => 1440, '7d' => 10080] as $duration => $minutes) {
            $this->actingAs($user)->post(route('sharing.store'), ['family_member_id' => $member->id, 'duration' => $duration]);
        }

        $this->assertSame(3, ShareSession::count());
        $this->assertSame(3, ShareSession::pluck('token')->unique()->count());

        $oneHour = ShareSession::orderBy('id')->first();
        $this->assertEqualsWithDelta(now()->addHour()->timestamp, $oneHour->expires_at->timestamp, 120);
    }

    public function test_f11_validation_and_privacy(): void
    {
        $user = $this->makeUser();
        $member = $this->makeMember($user);

        $this->actingAs($user)->post(route('sharing.store'), ['family_member_id' => $member->id, 'duration' => '99d'])
            ->assertSessionHasErrors('duration');
        $this->actingAs($user)->post(route('sharing.store'), ['duration' => '1h'])->assertSessionHasErrors('family_member_id');

        $stranger = $this->makeUser();
        $this->actingAs($stranger)->post(route('sharing.store'), ['family_member_id' => $member->id, 'duration' => '1h'])->assertForbidden();
        $this->assertSame(0, ShareSession::count());
    }

    // ---------- F11 states: active, expired, revoked ----------

    public function test_f11_the_list_shows_active_expired_and_revoked_sessions(): void
    {
        $user = $this->makeUser();
        $active = $this->sessionFor($user);
        $expired = $this->sessionFor($user, ['expires_at' => now()->subHour()]);
        $revoked = $this->sessionFor($user, ['status' => 'revoked', 'revoked_at' => now()]);

        $this->assertSame('active', $active->state());
        $this->assertSame('expired', $expired->state());
        $this->assertSame('revoked', $revoked->state());
        $this->assertTrue($active->isActive());
        $this->assertFalse($expired->isActive());
        $this->assertFalse($revoked->isActive());

        $this->actingAs($user)->get(route('sharing.index'))->assertOk()->assertSee('Active')->assertSee('Expired')->assertSee('Revoked');
    }

    public function test_f11_a_session_can_be_revoked_by_its_owner_only(): void
    {
        $user = $this->makeUser();
        $session = $this->sessionFor($user);

        $this->actingAs($this->makeUser())->patch(route('sharing.revoke', $session))->assertForbidden();
        $this->assertSame('active', $session->fresh()->status);

        $this->actingAs($user)->patch(route('sharing.revoke', $session))->assertRedirect(route('sharing.index'));

        $session->refresh();
        $this->assertSame('revoked', $session->status);
        $this->assertNotNull($session->revoked_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'share.revoked']);

        // Revoking again does nothing harmful.
        $this->actingAs($user)->patch(route('sharing.revoke', $session))->assertRedirect(route('sharing.index'));
    }

    public function test_f11_strangers_cannot_open_my_sessions_or_see_them_listed(): void
    {
        $owner = $this->makeUser();
        $session = $this->sessionFor($owner);
        $stranger = $this->makeUser();

        $this->actingAs($stranger)->get(route('sharing.show', $session))->assertForbidden();
        $this->actingAs($stranger)->get(route('sharing.index'))->assertOk()->assertDontSee('Rahim');
    }

    public function test_f11_the_link_page_shows_a_qr_code(): void
    {
        $this->requireQr();
        $user = $this->makeUser();
        $session = $this->sessionFor($user);

        $this->actingAs($user)->get(route('sharing.show', $session))
            ->assertOk()->assertSee('<svg', false)->assertSee($session->token)->assertSee('Revoke this session');
    }

    public function test_f11_the_qr_helper_returns_an_svg_picture(): void
    {
        $this->requireQr();

        $svg = QrCodeMaker::svg('https://example.test/share/abc');

        $this->assertStringStartsWith('<svg', $svg);
        $this->assertStringNotContainsString('<?xml', $svg);
    }

    // ---------- F11 the public page ----------

    public function test_f11_the_public_page_reports_the_state_without_patient_details(): void
    {
        $user = $this->makeUser();
        $active = $this->sessionFor($user);

        $this->get(route('share.public', $active->token))
            ->assertOk()->assertSee('active')->assertDontSee('Rahim');

        $expired = $this->sessionFor($user, ['expires_at' => now()->subMinute()]);
        $this->get(route('share.public', $expired->token))->assertStatus(410)->assertSee('expired');

        $revoked = $this->sessionFor($user, ['status' => 'revoked', 'revoked_at' => now()]);
        $this->get(route('share.public', $revoked->token))->assertStatus(410)->assertSee('cancelled');

        $this->get(route('share.public', 'not-a-real-token'))->assertNotFound()->assertSee('not found');
    }

    public function test_f11_revoking_makes_the_public_link_stop_working_at_once(): void
    {
        $user = $this->makeUser();
        $session = $this->sessionFor($user);

        $this->get(route('share.public', $session->token))->assertOk();

        $this->actingAs($user)->patch(route('sharing.revoke', $session));

        $this->get(route('share.public', $session->token))->assertStatus(410);
    }

    // ---------- F14 finish: resubmit ----------

    private function rejectedDoctor(string $license = 'BMDC-5001'): array
    {
        $doctor = $this->makeUser('doctor');
        $profile = DoctorProfile::create([
            'user_id' => $doctor->id, 'license_number' => $license, 'status' => 'rejected', 'rejection_reason' => 'Number not found',
        ]);

        return [$doctor, $profile];
    }

    public function test_f14_a_rejected_doctor_can_fix_the_license_and_resubmit(): void
    {
        [$doctor, $profile] = $this->rejectedDoctor();

        $this->actingAs($doctor)->get(route('doctor.status'))->assertOk()->assertSee('Send for review again');

        $this->actingAs($doctor)->patch(route('doctor.resubmit'), ['license_number' => 'BMDC-5002'])
            ->assertRedirect(route('doctor.status'));

        $profile->refresh();
        $this->assertSame('pending', $profile->status);
        $this->assertSame('BMDC-5002', $profile->license_number);
        $this->assertNull($profile->rejection_reason);
        $this->assertSame(1, $profile->resubmit_count);
        $this->assertNotNull($profile->resubmitted_at);

        // The admin sees that it was sent again.
        $this->actingAs($this->makeUser('admin'))->get(route('admin.doctors.index'))->assertOk()->assertSee('Sent again 1x');
    }

    public function test_f14_resubmitting_keeps_the_license_unique(): void
    {
        $other = $this->makeUser('doctor');
        DoctorProfile::create(['user_id' => $other->id, 'license_number' => 'BMDC-6001', 'status' => 'approved']);
        [$doctor, $profile] = $this->rejectedDoctor('BMDC-6002');

        $this->actingAs($doctor)->patch(route('doctor.resubmit'), ['license_number' => 'BMDC-6001'])->assertSessionHasErrors('license_number');
        $this->assertSame('rejected', $profile->fresh()->status);

        // Sending the same number again is allowed.
        $this->actingAs($doctor)->patch(route('doctor.resubmit'), ['license_number' => 'BMDC-6002'])->assertSessionHasNoErrors();
        $this->assertSame('pending', $profile->fresh()->status);
    }

    public function test_f14_only_a_rejected_doctor_can_resubmit(): void
    {
        $doctor = $this->makeUser('doctor');
        $profile = DoctorProfile::create(['user_id' => $doctor->id, 'license_number' => 'BMDC-7001', 'status' => 'pending']);

        $this->actingAs($doctor)->patch(route('doctor.resubmit'), ['license_number' => 'BMDC-7002'])
            ->assertRedirect(route('doctor.status'))->assertSessionHas('error');
        $this->assertSame('BMDC-7001', $profile->fresh()->license_number);

        $this->actingAs($this->makeUser())->patch(route('doctor.resubmit'), ['license_number' => 'X-1'])->assertForbidden();
    }
}
