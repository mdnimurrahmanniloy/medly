<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\DoctorProfile;
use App\Models\FamilyMember;
use App\Models\Measurement;
use App\Models\MedicalDocument;
use App\Models\Medication;
use App\Models\Notification;
use App\Models\User;

class DashboardController extends Controller
{
    // Each role gets its own dashboard.
    public function index()
    {
        return match (auth()->user()->role) {
            'admin' => $this->admin(),
            'doctor' => $this->doctor(),
            default => $this->patient(),
        };
    }

    private function patient()
    {
        $userId = auth()->id();

        $members = FamilyMember::where('user_id', $userId)
            ->withCount('allergies')
            ->orderBy('name')
            ->get();
        $memberIds = $members->pluck('id');

        // Family members that other people shared with me.
        $shared = FamilyMember::sharedWith(auth()->user())
            ->with(['user', 'caregiverAccesses' => function ($query) use ($userId) {
                $query->where('user_id', $userId);
            }])
            ->orderBy('name')
            ->get();

        $activeMedications = Medication::whereIn('family_member_id', $memberIds)
            ->whereNull('stopped_at')
            ->where(function ($query) {
                $query->whereNull('end_date')->orWhereDate('end_date', '>=', today());
            })
            ->count();

        $upcomingQuery = Appointment::whereIn('family_member_id', $memberIds)
            ->where('appointment_at', '>=', now());

        $upcomingCount = (clone $upcomingQuery)->count();
        $upcoming = (clone $upcomingQuery)->with('familyMember')->orderBy('appointment_at')->limit(5)->get();

        $unreadAlerts = Notification::where('user_id', $userId)->whereNull('read_at')->count();
        $latestAlerts = Notification::where('user_id', $userId)->latest()->limit(4)->get();

        $recentDocuments = MedicalDocument::whereIn('family_member_id', $memberIds)
            ->with('familyMember')
            ->orderByDesc('document_date')
            ->limit(5)
            ->get();

        $recentReadings = Measurement::whereIn('family_member_id', $memberIds)
            ->with(['familyMember', 'referenceRange'])
            ->orderByDesc('measured_at')
            ->limit(5)
            ->get();

        return view('dashboard.patient', compact(
            'members',
            'shared',
            'activeMedications',
            'upcoming',
            'upcomingCount',
            'unreadAlerts',
            'latestAlerts',
            'recentDocuments',
            'recentReadings'
        ));
    }

    private function doctor()
    {
        $profile = DoctorProfile::where('user_id', auth()->id())->first();

        return view('dashboard.doctor', compact('profile'));
    }

    private function admin()
    {
        $pending = DoctorProfile::with('user')->where('status', 'pending')->latest()->limit(5)->get();

        return view('dashboard.admin', [
            'pending' => $pending,
            'pendingCount' => DoctorProfile::where('status', 'pending')->count(),
            'approvedCount' => DoctorProfile::where('status', 'approved')->count(),
            'rejectedCount' => DoctorProfile::where('status', 'rejected')->count(),
            'patientCount' => User::where('role', 'patient')->count(),
        ]);
    }
}
