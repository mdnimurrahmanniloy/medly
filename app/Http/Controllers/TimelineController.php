<?php

namespace App\Http\Controllers;

use App\Models\FamilyMember;
use App\Services\TimelineBuilder;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TimelineController extends Controller
{
    // F8 Health Timeline: one date-ordered page for one family member.
    public function index(Request $request)
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'types' => ['nullable', 'array'],
            'types.*' => [Rule::in(array_keys(TimelineBuilder::TYPES))],
        ]);

        // Owner and caregivers may look at the timeline.
        $members = FamilyMember::accessibleTo(auth()->user())->orderBy('name')->get();

        $selectedId = $request->integer('family_member_id') ?: optional($members->first())->id;
        $member = $selectedId ? $members->firstWhere('id', $selectedId) : null;

        $types = $request->input('types', array_keys(TimelineBuilder::TYPES));
        $from = $request->filled('from') ? Carbon::parse($request->input('from')) : now()->subYear();
        $to = $request->filled('to') ? Carbon::parse($request->input('to')) : now();

        $events = $member ? TimelineBuilder::build($member, $types, $from, $to) : collect();
        $months = $events->groupBy(fn ($event) => $event['date']->format('F Y'));

        return view('timeline.index', [
            'members' => $members,
            'member' => $member,
            'months' => $months,
            'eventCount' => $events->count(),
            'allTypes' => TimelineBuilder::TYPES,
            'types' => $types,
            'from' => $from,
            'to' => $to,
        ]);
    }
}
