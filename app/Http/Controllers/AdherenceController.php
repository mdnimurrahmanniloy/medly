<?php

namespace App\Http\Controllers;

use App\Models\FamilyMember;
use App\Services\AdherenceCalculator;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdherenceController extends Controller
{
    // The periods the user can pick, in days.
    public const PERIODS = [7, 30, 90];

    // F17: how well one family member follows their medicine schedule.
    public function index(Request $request)
    {
        $request->validate([
            'days' => ['nullable', 'integer', Rule::in(self::PERIODS)],
        ]);

        // Owner and caregivers may look.
        $members = FamilyMember::accessibleTo(auth()->user())->orderBy('name')->get();

        $selectedId = $request->integer('family_member_id') ?: optional($members->first())->id;
        $member = $selectedId ? $members->firstWhere('id', $selectedId) : null;

        $days = (int) $request->input('days', 30);
        $result = $member ? AdherenceCalculator::forMember($member, today()->subDays($days - 1), today()) : null;

        return view('adherence.index', [
            'members' => $members,
            'member' => $member,
            'days' => $days,
            'periods' => self::PERIODS,
            'result' => $result,
        ]);
    }
}
