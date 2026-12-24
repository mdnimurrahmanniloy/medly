<?php

namespace App\Http\Controllers;

use App\Models\CaregiverAccess;
use App\Models\FamilyMember;
use App\Models\Notification;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CaregiverController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        // My family members, with the caregivers each one has.
        $members = FamilyMember::where('user_id', $user->id)
            ->with('caregiverAccesses.caregiver')
            ->orderBy('name')
            ->get();

        // Family members that other people shared with me.
        $shared = FamilyMember::sharedWith($user)
            ->with(['user', 'caregiverAccesses' => function ($query) use ($user) {
                $query->where('user_id', $user->id);
            }])
            ->orderBy('name')
            ->get();

        return view('caregivers.index', compact('members', 'shared'));
    }

    // Give a registered user access to one of my family members.
    public function store(Request $request)
    {
        $data = $request->validate([
            'family_member_id' => ['required', 'integer'],
            'email' => ['required', 'email'],
            'permission' => ['required', Rule::in(array_keys(CaregiverAccess::PERMISSIONS))],
        ]);

        $member = FamilyMember::findOrFail($data['family_member_id']);
        abort_unless($member->isOwnedBy(auth()->user()), 403);

        $caregiver = User::where('email', $data['email'])->first();

        if (! $caregiver) {
            throw ValidationException::withMessages(['email' => 'No Medly account uses that email. Ask the person to register first.']);
        }
        if ($caregiver->id === auth()->id()) {
            throw ValidationException::withMessages(['email' => 'You already have full access to your own family.']);
        }
        if ($caregiver->role !== 'patient') {
            throw ValidationException::withMessages(['email' => 'Only family accounts can be caregivers, not doctor or admin accounts.']);
        }
        if ($member->caregiverAccesses()->where('user_id', $caregiver->id)->exists()) {
            throw ValidationException::withMessages(['email' => 'This person already has access. Change their permission in the list below.']);
        }

        $access = CaregiverAccess::create([
            'family_member_id' => $member->id,
            'user_id' => $caregiver->id,
            'granted_by_user_id' => auth()->id(),
            'permission' => $data['permission'],
        ]);

        // Let the caregiver know, under Alerts.
        Notification::create([
            'user_id' => $caregiver->id,
            'family_member_id' => $member->id,
            'type' => 'caregiver_access',
            'message' => auth()->user()->name . " gave you access to {$member->name}'s records ({$access->permissionLabel()}).",
        ]);

        AuditLogger::record('caregiver.added', $member->id, $caregiver->name . ', ' . $access->permissionLabel());

        return redirect()->route('caregivers.index')->with('status', "{$caregiver->name} can now open {$member->name}'s records.");
    }

    // Change view or edit.
    public function update(Request $request, CaregiverAccess $caregiverAccess)
    {
        $this->authorizeOwner($caregiverAccess);

        $data = $request->validate([
            'permission' => ['required', Rule::in(array_keys(CaregiverAccess::PERMISSIONS))],
        ]);

        $caregiverAccess->update(['permission' => $data['permission']]);

        AuditLogger::record(
            'caregiver.changed',
            $caregiverAccess->family_member_id,
            $caregiverAccess->caregiver->name . ' now has: ' . $caregiverAccess->permissionLabel()
        );

        return redirect()->route('caregivers.index')->with('status', 'Permission updated.');
    }

    // The owner takes the access away. It stops working on the very next request.
    public function destroy(CaregiverAccess $caregiverAccess)
    {
        $this->authorizeOwner($caregiverAccess);

        $name = $caregiverAccess->caregiver->name;
        $caregiverAccess->delete();

        AuditLogger::record('caregiver.removed', $caregiverAccess->family_member_id, $name);

        return redirect()->route('caregivers.index')->with('status', "{$name} no longer has access.");
    }

    // A caregiver gives up their own access.
    public function leave(CaregiverAccess $caregiverAccess)
    {
        abort_unless($caregiverAccess->user_id === auth()->id(), 403);

        $caregiverAccess->delete();

        AuditLogger::record('caregiver.left', $caregiverAccess->family_member_id, auth()->user()->name . ' left');

        return redirect()->route('caregivers.index')->with('status', 'You no longer have access to that family member.');
    }

    // Only the owner of the family member manages its caregivers.
    private function authorizeOwner(CaregiverAccess $caregiverAccess): void
    {
        abort_unless($caregiverAccess->familyMember->isOwnedBy(auth()->user()), 403);
    }
}
