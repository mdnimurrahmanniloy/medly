<?php

namespace Tests\Feature;

use App\Models\Allergy;
use App\Models\Appointment;
use App\Models\DoctorProfile;
use App\Models\FamilyMember;
use App\Models\MedicalDocument;
use App\Models\Measurement;
use App\Models\Medication;
use App\Models\Notification;
use App\Models\ReferenceRange;
use App\Models\User;
use Database\Seeders\ReferenceRangeSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\MedlyTestCase;

// Checks the ten features built in Sprint 1 and Sprint 2.
class MedlySprint12Test extends MedlyTestCase
{
    // ---------- General ----------

    public function test_guests_are_sent_to_the_login_page(): void
    {
        foreach (['family.index', 'visits.index', 'appointments.index', 'medications.index',
                  'documents.index', 'measurements.index', 'notifications.index', 'audit.index'] as $name) {
            $this->get(route($name))->assertRedirect(route('login'));
        }
    }

    public function test_the_app_timezone_is_dhaka(): void
    {
        // Dates and times are compared with "now", so the timezone must match yours.
        $this->assertSame(
            'Asia/Dhaka',
            config('app.timezone'),
            'Set the timezone to Asia/Dhaka in config/app.php (or APP_TIMEZONE in .env).'
        );
    }

    // ---------- F1 Family Member Profiles ----------

    public function test_f1_a_patient_can_add_edit_and_delete_a_family_member(): void
    {
        $user = $this->makeUser();
        $data = ['name' => 'Rahim', 'relationship' => 'Father', 'date_of_birth' => '1970-05-10'];

        $this->actingAs($user)->post(route('family.store'), $data)->assertRedirect(route('family.index'));

        $member = FamilyMember::firstOrFail();
        $this->assertSame($user->id, $member->user_id);

        $this->actingAs($user)->put(route('family.update', $member), array_merge($data, ['name' => 'Rahim Uddin']))
            ->assertRedirect(route('family.index'));
        $this->assertDatabaseHas('family_members', ['id' => $member->id, 'name' => 'Rahim Uddin']);

        $this->actingAs($user)->get(route('family.index'))->assertOk()->assertSee('Rahim Uddin');
        $this->actingAs($user)->get(route('family.show', $member))->assertOk()->assertSee('Rahim Uddin');

        $this->actingAs($user)->delete(route('family.destroy', $member))->assertRedirect(route('family.index'));
        $this->assertDatabaseMissing('family_members', ['id' => $member->id]);
    }

    public function test_f1_validation_and_privacy(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->post(route('family.store'), [
            'name' => 'Baby', 'relationship' => 'Son', 'date_of_birth' => now()->addDay()->toDateString(),
        ])->assertSessionHasErrors('date_of_birth');

        $this->actingAs($user)->post(route('family.store'), ['name' => '', 'relationship' => '', 'date_of_birth' => ''])
            ->assertSessionHasErrors(['name', 'relationship', 'date_of_birth']);

        $member = $this->makeMember($user);
        $other = $this->makeUser();

        $this->actingAs($other)->get(route('family.show', $member))->assertForbidden();
        $this->actingAs($other)->delete(route('family.destroy', $member))->assertForbidden();
        $this->assertDatabaseHas('family_members', ['id' => $member->id]);
    }

    public function test_f1_deleting_a_member_deletes_their_uploaded_files(): void
    {
        Storage::fake('local');
        $user = $this->makeUser();
        $member = $this->makeMember($user);

        $this->actingAs($user)->post(route('documents.store'), [
            'family_member_id' => $member->id, 'title' => 'Scan', 'type' => 'Other',
            'document_date' => now()->subDay()->toDateString(),
            'file' => UploadedFile::fake()->create('scan.pdf', 50, 'application/pdf'),
        ]);
        $path = MedicalDocument::firstOrFail()->file_path;
        Storage::disk('local')->assertExists($path);

        $this->actingAs($user)->delete(route('family.destroy', $member));

        Storage::disk('local')->assertMissing($path);
    }

    // ---------- F2 Health Profile ----------

    public function test_f2_health_profile_allergies_and_conditions(): void
    {
        $user = $this->makeUser();
        $member = $this->makeMember($user);

        $this->actingAs($user)->put(route('health.update', $member), [
            'blood_group' => 'O+', 'emergency_contact_name' => 'Karim', 'emergency_contact_phone' => '01700000000',
        ])->assertRedirect(route('health.edit', $member));
        $this->assertDatabaseHas('health_profiles', ['family_member_id' => $member->id, 'blood_group' => 'O+']);

        $this->actingAs($user)->put(route('health.update', $member), ['blood_group' => 'Z+'])
            ->assertSessionHasErrors('blood_group');

        $this->actingAs($user)->post(route('allergies.store', $member), ['name' => 'Penicillin']);
        $this->actingAs($user)->post(route('conditions.store', $member), ['name' => 'Asthma']);
        $this->assertDatabaseHas('allergies', ['family_member_id' => $member->id, 'name' => 'Penicillin']);
        $this->assertDatabaseHas('conditions', ['family_member_id' => $member->id, 'name' => 'Asthma']);

        $this->actingAs($user)->get(route('health.edit', $member))->assertOk()->assertSee('Penicillin')->assertSee('Asthma');

        $allergy = Allergy::firstOrFail();
        $this->actingAs($this->makeUser())->delete(route('allergies.destroy', $allergy))->assertForbidden();
        $this->actingAs($user)->delete(route('allergies.destroy', $allergy));
        $this->assertDatabaseMissing('allergies', ['id' => $allergy->id]);
    }

    // ---------- F7 Visit Records ----------

    public function test_f7_visits_can_be_added_and_are_validated(): void
    {
        $user = $this->makeUser();
        $member = $this->makeMember($user);
        $data = [
            'family_member_id' => $member->id, 'doctor_name' => 'Dr Rahman',
            'visit_date' => now()->subDay()->toDateString(), 'diagnosis' => 'Fever', 'notes' => 'Rest',
        ];

        $this->actingAs($user)->post(route('visits.store'), $data)->assertRedirect(route('visits.index'));
        $this->assertDatabaseHas('visits', ['doctor_name' => 'Dr Rahman', 'family_member_id' => $member->id]);
        $this->actingAs($user)->get(route('visits.index'))->assertOk()->assertSee('Dr Rahman');

        $this->actingAs($user)->post(route('visits.store'), array_merge($data, ['visit_date' => now()->addDays(3)->toDateString()]))
            ->assertSessionHasErrors('visit_date');

        // A visit cannot be added to somebody else's family member.
        $stranger = $this->makeMember($this->makeUser(), 'Stranger');
        $this->actingAs($user)->post(route('visits.store'), array_merge($data, ['family_member_id' => $stranger->id]))
            ->assertForbidden();
    }

    // ---------- F18 Appointments ----------

    public function test_f18_appointments_are_split_into_upcoming_and_past(): void
    {
        $user = $this->makeUser();
        $member = $this->makeMember($user);

        $this->actingAs($user)->post(route('appointments.store'), [
            'family_member_id' => $member->id, 'title' => 'Dentist check', 'appointment_at' => now()->addDays(2)->format('Y-m-d\TH:i'),
        ])->assertRedirect(route('appointments.index'));
        $this->actingAs($user)->post(route('appointments.store'), [
            'family_member_id' => $member->id, 'title' => 'Old eye test', 'appointment_at' => now()->subDays(5)->format('Y-m-d\TH:i'),
        ]);

        $response = $this->actingAs($user)->get(route('appointments.index'))->assertOk()->assertSee('Dentist check')->assertSee('Old eye test');
        $this->assertCount(1, $response->viewData('upcoming'));
        $this->assertCount(1, $response->viewData('past'));

        $this->actingAs($this->makeUser())->get(route('appointments.edit', Appointment::first()))->assertForbidden();
    }

    // ---------- F14 Doctor registration and verification ----------

    public function test_f14_doctor_registers_and_admin_approves_or_rejects(): void
    {
        $this->post(route('doctor.register'), [
            'name' => 'Dr Test', 'email' => 'doc@example.com', 'password' => 'password123',
            'password_confirmation' => 'password123', 'license_number' => 'BMDC-1001',
        ])->assertRedirect(route('doctor.status'));

        $this->assertSame('doctor', User::where('email', 'doc@example.com')->firstOrFail()->role);
        $this->assertDatabaseHas('doctor_profiles', ['license_number' => 'BMDC-1001', 'status' => 'pending']);

        $this->get(route('doctor.status'))->assertOk()->assertSee('Pending review');
        $this->get(route('admin.doctors.index'))->assertForbidden();

        $admin = $this->makeUser('admin');
        $profile = DoctorProfile::firstOrFail();

        $this->actingAs($admin)->get(route('admin.doctors.index'))->assertOk()->assertSee('BMDC-1001');

        $this->actingAs($admin)->patch(route('admin.doctors.reject', $profile), [])->assertSessionHasErrors('rejection_reason');
        $this->actingAs($admin)->patch(route('admin.doctors.reject', $profile), ['rejection_reason' => 'License not found'])
            ->assertRedirect(route('admin.doctors.index'));
        $this->assertDatabaseHas('doctor_profiles', ['id' => $profile->id, 'status' => 'rejected', 'rejection_reason' => 'License not found']);

        $this->actingAs($admin)->patch(route('admin.doctors.approve', $profile))->assertRedirect(route('admin.doctors.index'));
        $this->assertDatabaseHas('doctor_profiles', ['id' => $profile->id, 'status' => 'approved']);
    }

    public function test_f14_duplicate_license_numbers_are_rejected(): void
    {
        $existing = $this->makeUser('doctor');
        DoctorProfile::create(['user_id' => $existing->id, 'license_number' => 'BMDC-2002', 'status' => 'approved']);

        $this->post(route('doctor.register'), [
            'name' => 'Dr Copy', 'email' => 'copy@example.com', 'password' => 'password123',
            'password_confirmation' => 'password123', 'license_number' => 'BMDC-2002',
        ])->assertSessionHasErrors('license_number');
    }

    // ---------- F3 Medication Management ----------

    public function test_f3_medicines_warn_about_allergies_and_can_be_stopped(): void
    {
        $user = $this->makeUser();
        $member = $this->makeMember($user);
        Allergy::create(['family_member_id' => $member->id, 'name' => 'Penicillin']);

        $base = ['family_member_id' => $member->id, 'dose' => '500 mg', 'start_date' => now()->toDateString()];

        $this->actingAs($user)->post(route('medications.store'), array_merge($base, ['name' => 'Penicillin V']))
            ->assertRedirect(route('medications.index'))->assertSessionHas('warning');

        $this->actingAs($user)->post(route('medications.store'), array_merge($base, ['name' => 'Paracetamol']))
            ->assertSessionMissing('warning');

        $this->actingAs($user)->post(route('medications.store'), array_merge($base, [
            'name' => 'Odd dates', 'start_date' => '2026-05-10', 'end_date' => '2026-05-01',
        ]))->assertSessionHasErrors('end_date');

        $medicine = Medication::where('name', 'Paracetamol')->firstOrFail();
        $this->assertTrue($medicine->isActive());

        $this->actingAs($this->makeUser())->patch(route('medications.stop', $medicine))->assertForbidden();

        $this->actingAs($user)->patch(route('medications.stop', $medicine))->assertRedirect(route('medications.index'));
        $this->assertFalse($medicine->fresh()->isActive());

        $this->actingAs($user)->get(route('medications.index'))->assertOk()->assertSee('Paracetamol')->assertSee('Stopped');
    }

    // ---------- F6 Medical Document Management ----------

    public function test_f6_documents_upload_view_download_and_delete(): void
    {
        Storage::fake('local');
        $user = $this->makeUser();
        $member = $this->makeMember($user);
        $data = [
            'family_member_id' => $member->id, 'title' => 'Blood test', 'type' => 'Test report',
            'document_date' => now()->subDay()->toDateString(),
        ];

        $this->actingAs($user)->post(route('documents.store'), array_merge($data, [
            'file' => UploadedFile::fake()->create('report.pdf', 100, 'application/pdf'),
        ]))->assertRedirect(route('documents.index'));

        $document = MedicalDocument::firstOrFail();
        Storage::disk('local')->assertExists($document->file_path);

        $this->actingAs($user)->get(route('documents.index'))->assertOk()->assertSee('Blood test');
        $this->actingAs($user)->get(route('documents.download', $document))->assertOk();
        $this->actingAs($user)->get(route('documents.view', $document))->assertOk();

        $other = $this->makeUser();
        $this->actingAs($other)->get(route('documents.view', $document))->assertForbidden();
        $this->actingAs($other)->get(route('documents.download', $document))->assertForbidden();

        $this->actingAs($user)->put(route('documents.update', $document), [
            'title' => 'Blood test March', 'type' => 'Prescription', 'document_date' => now()->subDay()->toDateString(),
        ])->assertRedirect(route('documents.index'));
        $this->assertDatabaseHas('medical_documents', ['id' => $document->id, 'title' => 'Blood test March']);

        $this->actingAs($user)->delete(route('documents.destroy', $document))->assertRedirect(route('documents.index'));
        Storage::disk('local')->assertMissing($document->file_path);
        $this->assertDatabaseMissing('medical_documents', ['id' => $document->id]);
    }

    public function test_f6_wrong_file_types_and_big_files_are_rejected_and_filters_work(): void
    {
        Storage::fake('local');
        $user = $this->makeUser();
        $member = $this->makeMember($user);
        $data = [
            'family_member_id' => $member->id, 'title' => 'Doc', 'type' => 'Other',
            'document_date' => now()->subDay()->toDateString(),
        ];

        $this->actingAs($user)->post(route('documents.store'), array_merge($data, ['file' => UploadedFile::fake()->create('notes.docx', 50)]))
            ->assertSessionHasErrors('file');
        $this->actingAs($user)->post(route('documents.store'), array_merge($data, ['file' => UploadedFile::fake()->create('big.pdf', 6000, 'application/pdf')]))
            ->assertSessionHasErrors('file');
        $this->assertSame(0, MedicalDocument::count());

        foreach (['Prescription', 'Test report'] as $type) {
            $this->actingAs($user)->post(route('documents.store'), array_merge($data, [
                'title' => $type . ' file', 'type' => $type,
                'file' => UploadedFile::fake()->createWithContent('a.pdf', 'content of ' . $type),
            ]));
        }

        $this->actingAs($user)->get(route('documents.index', ['type' => 'Prescription']))
            ->assertOk()->assertSee('Prescription file')->assertDontSee('Test report file');
    }

    // ---------- F15 Access Audit Log ----------

    public function test_f15_actions_are_logged_and_only_the_owner_sees_them(): void
    {
        $user = $this->makeUser();
        $member = $this->makeMember($user);

        $this->actingAs($user)->post(route('medications.store'), [
            'family_member_id' => $member->id, 'name' => 'Paracetamol', 'start_date' => now()->toDateString(),
        ]);

        $this->assertDatabaseHas('audit_logs', ['user_id' => $user->id, 'family_member_id' => $member->id, 'action' => 'medication.added']);

        $this->actingAs($user)->get(route('audit.index'))->assertOk()->assertSee('Medication added')->assertSee('Paracetamol');
        $this->actingAs($this->makeUser())->get(route('audit.index'))->assertOk()->assertDontSee('Medication added');
    }

    // ---------- F19 Health Measurements and F20 Abnormal Value Alerts ----------

    public function test_f19_f20_readings_are_flagged_and_create_alerts(): void
    {
        $this->seed(ReferenceRangeSeeder::class);
        $user = $this->makeUser();
        $member = $this->makeMember($user);
        $sugar = ReferenceRange::where('type', 'Blood sugar (fasting)')->firstOrFail();
        $when = now()->subHour()->format('Y-m-d\TH:i');
        $base = ['family_member_id' => $member->id, 'reference_range_id' => $sugar->id, 'measured_at' => $when];

        $this->actingAs($user)->post(route('measurements.store'), array_merge($base, ['value' => 90]))
            ->assertRedirect(route('measurements.index'))->assertSessionMissing('warning');
        $this->assertDatabaseHas('measurements', ['status' => 'normal']);
        $this->assertSame(0, Notification::count());

        $this->actingAs($user)->post(route('measurements.store'), array_merge($base, ['value' => 180]))
            ->assertSessionHas('warning');
        $this->assertDatabaseHas('measurements', ['status' => 'high']);
        $this->assertDatabaseHas('user_notifications', ['user_id' => $user->id, 'type' => 'abnormal_reading']);

        $this->actingAs($user)->post(route('measurements.store'), array_merge($base, ['value' => 50]));
        $this->assertDatabaseHas('measurements', ['status' => 'low']);
        $this->assertSame(2, Notification::count());

        $weight = ReferenceRange::where('type', 'Weight')->firstOrFail();
        $this->actingAs($user)->post(route('measurements.store'), array_merge($base, ['reference_range_id' => $weight->id, 'value' => 70]));
        $this->assertSame(0, Measurement::where('reference_range_id', $weight->id)->where('status', '!=', 'normal')->count());

        $this->actingAs($user)->get(route('measurements.index'))->assertOk()->assertSee('High')->assertSee('Low')->assertSee('Normal');
    }

    public function test_f19_invalid_readings_are_rejected(): void
    {
        $this->seed(ReferenceRangeSeeder::class);
        $user = $this->makeUser();
        $member = $this->makeMember($user);
        $sugar = ReferenceRange::where('type', 'Blood sugar (fasting)')->firstOrFail();
        $base = ['family_member_id' => $member->id, 'reference_range_id' => $sugar->id, 'value' => 90, 'measured_at' => now()->subHour()->format('Y-m-d\TH:i')];

        $this->actingAs($user)->post(route('measurements.store'), array_merge($base, ['value' => -5]))->assertSessionHasErrors('value');
        $this->actingAs($user)->post(route('measurements.store'), array_merge($base, ['measured_at' => now()->addHours(5)->format('Y-m-d\TH:i')]))
            ->assertSessionHasErrors('measured_at');
        $this->assertSame(0, Measurement::count());
    }

    public function test_f20_alerts_can_be_marked_as_read(): void
    {
        $user = $this->makeUser();
        $alert = Notification::create(['user_id' => $user->id, 'type' => 'abnormal_reading', 'message' => 'Sugar is high for Rahim']);

        $this->actingAs($user)->get(route('notifications.index'))->assertOk()->assertSee('Sugar is high for Rahim');

        $this->actingAs($this->makeUser())->patch(route('notifications.read', $alert))->assertForbidden();
        $this->assertNull($alert->fresh()->read_at);

        $this->actingAs($user)->patch(route('notifications.read', $alert));
        $this->assertNotNull($alert->fresh()->read_at);

        $second = Notification::create(['user_id' => $user->id, 'type' => 'abnormal_reading', 'message' => 'Another alert']);
        $this->actingAs($user)->patch(route('notifications.readAll'));
        $this->assertNotNull($second->fresh()->read_at);
    }
}
