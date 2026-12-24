<?php

namespace Tests\Feature;

use App\Models\CaregiverAccess;
use App\Models\FamilyMember;
use App\Models\Medication;
use App\Models\Notification;
use App\Models\User;
use Tests\MedlyTestCase;

// Sprint 4, Member 1: F5 Caregiver Permission Management.
class Sprint4Member1Test extends MedlyTestCase
{
    private function person(string $name): User
    {
        return User::factory()->create(['role' => 'patient', 'name' => $name, 'email' => strtolower(str_replace(' ', '.', $name)) . '@example.com']);
    }

    // Owner "Olive", her family member, and a caregiver with the given permission (or none).
    private function setUpCaregiver(?string $permission): array
    {
        $owner = $this->person('Olive Owner');
        $member = $this->makeMember($owner);
        $caregiver = $this->person('Karim Caregiver');

        $access = $permission ? CaregiverAccess::create([
            'family_member_id' => $member->id, 'user_id' => $caregiver->id,
            'granted_by_user_id' => $owner->id, 'permission' => $permission,
        ]) : null;

        return [$owner, $member, $caregiver, $access];
    }

    private function medicineData(FamilyMember $member, string $name = 'Paracetamol'): array
    {
        return ['family_member_id' => $member->id, 'name' => $name, 'start_date' => now()->toDateString()];
    }

    // ---------- giving access ----------

    public function test_f5_the_owner_gives_access_by_email(): void
    {
        [$owner, $member, $caregiver] = $this->setUpCaregiver(null);

        $this->actingAs($owner)->post(route('caregivers.store'), [
            'family_member_id' => $member->id, 'email' => $caregiver->email, 'permission' => 'view',
        ])->assertRedirect(route('caregivers.index'));

        $this->assertDatabaseHas('caregiver_accesses', [
            'family_member_id' => $member->id, 'user_id' => $caregiver->id, 'granted_by_user_id' => $owner->id, 'permission' => 'view',
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'caregiver.added', 'family_member_id' => $member->id]);

        $alert = Notification::where('user_id', $caregiver->id)->where('type', 'caregiver_access')->firstOrFail();
        $this->assertStringContainsString('Olive Owner', $alert->message);

        $this->actingAs($owner)->get(route('caregivers.index'))->assertOk()->assertSee('Karim Caregiver');
    }

    public function test_f5_bad_invitations_are_rejected(): void
    {
        [$owner, $member, $caregiver, $access] = $this->setUpCaregiver('view');
        $doctor = $this->makeUser('doctor');
        $base = ['family_member_id' => $member->id, 'permission' => 'view'];

        $this->actingAs($owner)->post(route('caregivers.store'), $base + ['email' => 'nobody@example.com'])->assertSessionHasErrors('email');
        $this->actingAs($owner)->post(route('caregivers.store'), $base + ['email' => $owner->email])->assertSessionHasErrors('email');
        $this->actingAs($owner)->post(route('caregivers.store'), $base + ['email' => $doctor->email])->assertSessionHasErrors('email');
        $this->actingAs($owner)->post(route('caregivers.store'), $base + ['email' => $caregiver->email])->assertSessionHasErrors('email');
        $this->actingAs($owner)->post(route('caregivers.store'), ['family_member_id' => $member->id, 'email' => $this->person('Someone Else')->email, 'permission' => 'admin'])
            ->assertSessionHasErrors('permission');

        $this->assertSame(1, CaregiverAccess::count());
    }

    public function test_f5_only_the_owner_can_give_change_or_remove_access(): void
    {
        [$owner, $member, $caregiver, $access] = $this->setUpCaregiver('edit');
        $third = $this->person('Third Person');

        $this->actingAs($caregiver)->post(route('caregivers.store'), [
            'family_member_id' => $member->id, 'email' => $third->email, 'permission' => 'view',
        ])->assertForbidden();
        $this->actingAs($caregiver)->patch(route('caregivers.update', $access), ['permission' => 'view'])->assertForbidden();
        $this->actingAs($caregiver)->delete(route('caregivers.destroy', $access))->assertForbidden();
        $this->actingAs($third)->delete(route('caregivers.destroy', $access))->assertForbidden();

        $this->assertDatabaseHas('caregiver_accesses', ['id' => $access->id, 'permission' => 'edit']);
    }

    // ---------- view-only caregiver ----------

    public function test_f5_a_view_only_caregiver_can_look_but_not_change(): void
    {
        [$owner, $member, $caregiver] = $this->setUpCaregiver('view');
        Medication::create($this->medicineData($member, 'Owner medicine'));

        $this->actingAs($caregiver)->get(route('family.show', $member))
            ->assertOk()->assertSee('view only')->assertDontSee('Edit details')->assertDontSee('Edit health profile');
        $this->actingAs($caregiver)->get(route('family.index'))->assertOk()->assertSee('Shared with me')->assertSee($member->name);
        $this->actingAs($caregiver)->get(route('caregivers.index'))->assertOk()->assertSee('View only');
        $this->actingAs($caregiver)->get(route('medications.index'))->assertOk()->assertSee('Owner medicine');

        $this->actingAs($caregiver)->post(route('medications.store'), $this->medicineData($member, 'Sneaky medicine'))->assertForbidden();
        $this->assertDatabaseMissing('medications', ['name' => 'Sneaky medicine']);

        $this->actingAs($caregiver)->put(route('health.update', $member), ['blood_group' => 'O+'])->assertForbidden();
        $this->actingAs($caregiver)->post(route('allergies.store', $member), ['name' => 'Dust'])->assertForbidden();
        $this->actingAs($caregiver)->get(route('health.edit', $member))->assertForbidden();
    }

    public function test_f5_a_caregiver_can_never_edit_or_delete_the_member_or_share_it(): void
    {
        [$owner, $member, $caregiver] = $this->setUpCaregiver('edit');

        $this->actingAs($caregiver)->get(route('family.edit', $member))->assertForbidden();
        $this->actingAs($caregiver)->put(route('family.update', $member), ['name' => 'Renamed', 'relationship' => 'X', 'date_of_birth' => '1970-01-01'])->assertForbidden();
        $this->actingAs($caregiver)->delete(route('family.destroy', $member))->assertForbidden();
        $this->actingAs($caregiver)->post(route('sharing.store'), ['family_member_id' => $member->id, 'duration' => '1h'])->assertForbidden();

        $this->assertDatabaseHas('family_members', ['id' => $member->id, 'name' => $member->name]);
    }

    // ---------- edit caregiver ----------

    public function test_f5_an_edit_caregiver_can_add_records_and_the_owner_sees_who_did_it(): void
    {
        [$owner, $member, $caregiver] = $this->setUpCaregiver('edit');

        $this->actingAs($caregiver)->post(route('medications.store'), $this->medicineData($member, 'Caregiver medicine'))
            ->assertRedirect(route('medications.index'));
        $this->assertDatabaseHas('medications', ['name' => 'Caregiver medicine', 'family_member_id' => $member->id]);

        $this->actingAs($caregiver)->put(route('health.update', $member), ['blood_group' => 'A+'])->assertRedirect();
        $this->assertDatabaseHas('health_profiles', ['family_member_id' => $member->id, 'blood_group' => 'A+']);

        $this->actingAs($owner)->get(route('audit.index'))->assertOk()->assertSee('Medication added')->assertSee('Karim Caregiver');
    }

    public function test_f5_a_caregiver_only_sees_the_members_shared_with_them(): void
    {
        [$owner, $member, $caregiver] = $this->setUpCaregiver('view');
        $hidden = $this->makeMember($owner, 'Hidden Person');
        Medication::create($this->medicineData($hidden, 'Hidden medicine'));

        $this->actingAs($caregiver)->get(route('family.show', $hidden))->assertForbidden();
        $this->actingAs($caregiver)->get(route('medications.index'))->assertOk()->assertDontSee('Hidden medicine');
        $this->actingAs($caregiver)->get(route('family.index'))->assertDontSee('Hidden Person');
    }

    public function test_f5_strangers_have_no_access_at_all(): void
    {
        [$owner, $member] = $this->setUpCaregiver(null);
        $stranger = $this->person('Total Stranger');

        $this->actingAs($stranger)->get(route('family.show', $member))->assertForbidden();
        $this->actingAs($stranger)->post(route('medications.store'), $this->medicineData($member))->assertForbidden();
    }

    // ---------- changes take effect at once ----------

    public function test_f5_changing_or_removing_access_takes_effect_at_once(): void
    {
        [$owner, $member, $caregiver, $access] = $this->setUpCaregiver('edit');

        $this->actingAs($caregiver)->post(route('medications.store'), $this->medicineData($member, 'First'))->assertRedirect();

        $this->actingAs($owner)->patch(route('caregivers.update', $access), ['permission' => 'view'])->assertRedirect(route('caregivers.index'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'caregiver.changed']);
        $this->actingAs($caregiver)->post(route('medications.store'), $this->medicineData($member, 'Second'))->assertForbidden();
        $this->actingAs($caregiver)->get(route('family.show', $member))->assertOk();

        $this->actingAs($owner)->delete(route('caregivers.destroy', $access))->assertRedirect(route('caregivers.index'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'caregiver.removed']);
        $this->actingAs($caregiver)->get(route('family.show', $member))->assertForbidden();
        $this->assertSame(0, CaregiverAccess::count());
    }

    public function test_f5_a_caregiver_can_leave_but_not_remove_someone_elses_access(): void
    {
        [$owner, $member, $caregiver, $access] = $this->setUpCaregiver('view');
        $other = $this->person('Other Caregiver');

        $this->actingAs($other)->delete(route('caregivers.leave', $access))->assertForbidden();
        $this->assertSame(1, CaregiverAccess::count());

        $this->actingAs($caregiver)->delete(route('caregivers.leave', $access))->assertRedirect(route('caregivers.index'));
        $this->assertSame(0, CaregiverAccess::count());
        $this->actingAs($caregiver)->get(route('family.show', $member))->assertForbidden();
    }

    // ---------- the rules in the model ----------

    public function test_f5_the_model_rules_and_scopes(): void
    {
        [$owner, $member, $viewer] = $this->setUpCaregiver('view');
        $editor = $this->person('Edit Person');
        CaregiverAccess::create(['family_member_id' => $member->id, 'user_id' => $editor->id, 'granted_by_user_id' => $owner->id, 'permission' => 'edit']);
        $stranger = $this->person('Stranger Person');

        $this->assertSame('owner', $member->permissionFor($owner));
        $this->assertSame('view', $member->permissionFor($viewer));
        $this->assertSame('edit', $member->permissionFor($editor));
        $this->assertNull($member->permissionFor($stranger));

        $this->assertTrue($member->isOwnedBy($owner));
        $this->assertFalse($member->isOwnedBy($viewer));
        $this->assertTrue($member->isAccessibleBy($viewer));
        $this->assertFalse($member->isAccessibleBy($stranger));
        $this->assertFalse($member->canEdit($viewer));
        $this->assertTrue($member->canEdit($editor));
        $this->assertTrue($member->canEdit($owner));

        $this->assertSame([$member->id], FamilyMember::accessibleTo($viewer)->pluck('id')->all());
        $this->assertSame([], FamilyMember::editableBy($viewer)->pluck('id')->all());
        $this->assertSame([$member->id], FamilyMember::editableBy($editor)->pluck('id')->all());
        $this->assertSame([], FamilyMember::accessibleTo($stranger)->pluck('id')->all());
        $this->assertSame([$member->id], FamilyMember::sharedWith($viewer)->pluck('id')->all());
        $this->assertSame([], FamilyMember::sharedWith($owner)->pluck('id')->all());
    }

    public function test_f5_the_dashboard_lists_shared_members(): void
    {
        [$owner, $member, $caregiver] = $this->setUpCaregiver('view');

        $this->actingAs($caregiver)->get(route('dashboard'))->assertOk()->assertSee('Shared with me')->assertSee($member->name);
        $this->actingAs($owner)->get(route('dashboard'))->assertOk()->assertDontSee('Shared with me');
    }
}
