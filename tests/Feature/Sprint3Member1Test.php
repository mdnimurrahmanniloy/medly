<?php

namespace Tests\Feature;

use App\Models\Allergy;
use App\Models\DrugClass;
use App\Models\FamilyMember;
use App\Models\Medication;
use App\Models\VaccinationRecord;
use App\Models\Vaccine;
use Database\Seeders\DrugClassSeeder;
use Database\Seeders\VaccineSeeder;
use Tests\MedlyTestCase;

// Sprint 3, Member 1: F4 Vaccination Tracker and the F3 drug-class warning.
class Sprint3Member1Test extends MedlyTestCase
{
    private function infant($user): FamilyMember
    {
        // Exactly 8 weeks old.
        return FamilyMember::create([
            'user_id' => $user->id, 'name' => 'Baby Noor', 'relationship' => 'Daughter',
            'date_of_birth' => now()->subWeeks(8)->toDateString(),
        ]);
    }

    private function statusOf($response, string $vaccineName): string
    {
        return $response->viewData('rows')->first(fn ($row) => $row->vaccine->name === $vaccineName)->status;
    }

    // ---------- F4 Vaccination Tracker ----------

    public function test_f4_statuses_follow_the_age(): void
    {
        $this->seed(VaccineSeeder::class);
        $user = $this->makeUser();
        $baby = $this->infant($user);

        $response = $this->actingAs($user)->get(route('vaccinations.index', ['family_member_id' => $baby->id]))->assertOk();

        $this->assertSame('overdue', $this->statusOf($response, 'BCG'));                 // due at 0 weeks, 8 weeks old
        $this->assertSame('due', $this->statusOf($response, 'Pentavalent (dose 1)'));     // due at 6 weeks
        $this->assertSame('upcoming', $this->statusOf($response, 'Pentavalent (dose 2)')); // due at 10 weeks
        $this->assertSame('upcoming', $this->statusOf($response, 'MR (dose 2)'));
    }

    public function test_f4_a_dose_can_be_marked_given_and_undone(): void
    {
        $this->seed(VaccineSeeder::class);
        $user = $this->makeUser();
        $baby = $this->infant($user);
        $bcg = Vaccine::where('name', 'BCG')->firstOrFail();

        $this->actingAs($user)->post(route('vaccinations.store'), [
            'family_member_id' => $baby->id, 'vaccine_id' => $bcg->id,
            'date_given' => now()->subWeeks(7)->toDateString(), 'notes' => 'Left arm',
        ])->assertRedirect(route('vaccinations.index', ['family_member_id' => $baby->id]));

        $this->assertDatabaseHas('vaccination_records', ['family_member_id' => $baby->id, 'vaccine_id' => $bcg->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'vaccination.given', 'family_member_id' => $baby->id]);

        $response = $this->actingAs($user)->get(route('vaccinations.index', ['family_member_id' => $baby->id]));
        $this->assertSame('given', $this->statusOf($response, 'BCG'));

        // Saving the same dose again updates it, it does not add a second record.
        $this->actingAs($user)->post(route('vaccinations.store'), [
            'family_member_id' => $baby->id, 'vaccine_id' => $bcg->id, 'date_given' => now()->subWeeks(6)->toDateString(),
        ]);
        $this->assertSame(1, VaccinationRecord::count());

        $this->actingAs($user)->delete(route('vaccinations.destroy', VaccinationRecord::first()))
            ->assertRedirect(route('vaccinations.index', ['family_member_id' => $baby->id]));
        $this->assertSame(0, VaccinationRecord::count());
    }

    public function test_f4_dates_are_validated(): void
    {
        $this->seed(VaccineSeeder::class);
        $user = $this->makeUser();
        $baby = $this->infant($user);
        $bcg = Vaccine::where('name', 'BCG')->firstOrFail();
        $base = ['family_member_id' => $baby->id, 'vaccine_id' => $bcg->id];

        $this->actingAs($user)->post(route('vaccinations.store'), $base + ['date_given' => now()->addDay()->toDateString()])
            ->assertSessionHasErrors('date_given');
        $this->actingAs($user)->post(route('vaccinations.store'), $base + ['date_given' => now()->subWeeks(20)->toDateString()])
            ->assertSessionHasErrors('date_given');   // before the birth date
        $this->assertSame(0, VaccinationRecord::count());
    }

    public function test_f4_other_people_cannot_use_my_family_member(): void
    {
        $this->seed(VaccineSeeder::class);
        $owner = $this->makeUser();
        $baby = $this->infant($owner);
        $stranger = $this->makeUser();
        $bcg = Vaccine::where('name', 'BCG')->firstOrFail();

        $this->actingAs($stranger)->post(route('vaccinations.store'), [
            'family_member_id' => $baby->id, 'vaccine_id' => $bcg->id, 'date_given' => now()->toDateString(),
        ])->assertForbidden();

        $record = VaccinationRecord::create(['family_member_id' => $baby->id, 'vaccine_id' => $bcg->id, 'date_given' => now()->toDateString()]);
        $this->actingAs($stranger)->delete(route('vaccinations.destroy', $record))->assertForbidden();

        // The page only lists the viewer's own members, so the baby is not shown.
        $this->actingAs($stranger)->get(route('vaccinations.index', ['family_member_id' => $baby->id]))
            ->assertOk()->assertDontSee('Baby Noor');
    }

    // ---------- F3 finish: drug classes ----------

    public function test_f3_same_drug_class_triggers_a_warning_even_with_a_different_name(): void
    {
        $this->seed(DrugClassSeeder::class);
        $user = $this->makeUser();
        $member = $this->makeMember($user);
        $penicillins = DrugClass::where('name', 'Penicillins')->firstOrFail();
        $macrolides = DrugClass::where('name', 'Macrolides')->firstOrFail();
        Allergy::create(['family_member_id' => $member->id, 'name' => 'Penicillin', 'drug_class_id' => $penicillins->id]);

        $base = ['family_member_id' => $member->id, 'start_date' => now()->toDateString()];

        // Different name, same class: warning mentioning the class.
        $this->actingAs($user)->post(route('medications.store'), $base + ['name' => 'Amoxicillin', 'drug_class_id' => $penicillins->id])
            ->assertRedirect(route('medications.index'))->assertSessionHas('warning');
        $this->assertStringContainsString('same drug class', session('warning'));

        // Different name, different class: no warning.
        $this->actingAs($user)->post(route('medications.store'), $base + ['name' => 'Azithromycin', 'drug_class_id' => $macrolides->id])
            ->assertSessionMissing('warning');

        // No class chosen and a different name: no warning.
        $this->actingAs($user)->post(route('medications.store'), $base + ['name' => 'Paracetamol'])
            ->assertSessionMissing('warning');

        // The old name-based check still works.
        $this->actingAs($user)->post(route('medications.store'), $base + ['name' => 'Penicillin V'])
            ->assertSessionHas('warning');
    }

    public function test_f3_drug_classes_can_be_picked_for_allergies_and_medicines(): void
    {
        $this->seed(DrugClassSeeder::class);
        $user = $this->makeUser();
        $member = $this->makeMember($user);
        $statins = DrugClass::where('name', 'Statins')->firstOrFail();

        $this->actingAs($user)->post(route('allergies.store', $member), ['name' => 'Statin rash', 'drug_class_id' => $statins->id]);
        $this->assertDatabaseHas('allergies', ['name' => 'Statin rash', 'drug_class_id' => $statins->id]);
        $this->actingAs($user)->get(route('health.edit', $member))->assertOk()->assertSee('Statins');

        $this->actingAs($user)->post(route('medications.store'), [
            'family_member_id' => $member->id, 'name' => 'Atorvastatin', 'start_date' => now()->toDateString(), 'drug_class_id' => $statins->id,
        ]);
        $this->assertDatabaseHas('medications', ['name' => 'Atorvastatin', 'drug_class_id' => $statins->id]);
        $this->actingAs($user)->get(route('medications.index'))->assertOk()->assertSee('Statins');

        // A class that does not exist is rejected.
        $this->actingAs($user)->post(route('allergies.store', $member), ['name' => 'X', 'drug_class_id' => 9999])->assertSessionHasErrors('drug_class_id');
        $this->actingAs($user)->post(route('medications.store'), [
            'family_member_id' => $member->id, 'name' => 'Y', 'start_date' => now()->toDateString(), 'drug_class_id' => 9999,
        ])->assertSessionHasErrors('drug_class_id');
    }
}
