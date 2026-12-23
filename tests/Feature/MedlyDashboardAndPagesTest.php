<?php

namespace Tests\Feature;

use App\Models\DoctorProfile;
use Tests\MedlyTestCase;

// Checks the new dashboards and the public pages.
// These need the redesign files and the changed dashboard route in routes/web.php.
class MedlyDashboardAndPagesTest extends MedlyTestCase
{
    public function test_public_pages_load(): void
    {
        $this->get('/')->assertOk()->assertSee('Medly');
        $this->get(route('login'))->assertOk()->assertSee('Welcome back');
        $this->get(route('register'))->assertOk()->assertSee('Create your account');
        $this->get(route('doctor.register'))->assertOk()->assertSee('Doctor registration');
    }

    public function test_a_patient_sees_the_family_dashboard(): void
    {
        $user = $this->makeUser();
        $this->makeMember($user, 'Rahim');

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Your family')
            ->assertSee('Rahim');
    }

    public function test_a_new_patient_sees_the_empty_state(): void
    {
        $this->actingAs($this->makeUser())->get(route('dashboard'))
            ->assertOk()
            ->assertSee('No family members yet');
    }

    public function test_a_doctor_sees_the_verification_dashboard(): void
    {
        $doctor = $this->makeUser('doctor');
        DoctorProfile::create(['user_id' => $doctor->id, 'license_number' => 'BMDC-3003', 'status' => 'pending']);

        $this->actingAs($doctor)->get(route('dashboard'))->assertOk()->assertSee('Verification')->assertSee('Pending review');
    }

    public function test_an_admin_sees_the_admin_dashboard(): void
    {
        $this->actingAs($this->makeUser('admin'))->get(route('dashboard'))
            ->assertOk()
            ->assertSeeText('Admin dashboard');
    }
}
