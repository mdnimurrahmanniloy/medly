<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\FamilyMember;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    // The account holder sees entries about their own family.
    // Nobody can edit or delete entries, so there is only an index page.
    public function index(Request $request)
    {
        $members = FamilyMember::where('user_id', auth()->id())->orderBy('name')->get();
        $memberIds = $members->pluck('id');

        $query = AuditLog::with(['user', 'familyMember'])
            ->where(function ($q) use ($memberIds) {
                $q->where('user_id', auth()->id())
                    ->orWhereIn('family_member_id', $memberIds);
            });

        if ($request->filled('family_member_id') && $memberIds->contains((int) $request->input('family_member_id'))) {
            $query->where('family_member_id', (int) $request->input('family_member_id'));
        }

        $logs = $query->orderByDesc('created_at')->orderByDesc('id')->paginate(20)->withQueryString();

        return view('audit.index', compact('logs', 'members'));
    }
}
