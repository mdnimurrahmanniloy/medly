<?php

namespace App\Http\Controllers;

use App\Models\ShareSession;

class PublicShareController extends Controller
{
    // Anyone with the link sees only whether the session is valid.
    // No patient details are shown here.
    public function show(string $token)
    {
        $session = ShareSession::where('token', $token)->first();
        $state = $session ? $session->state() : 'unknown';

        $httpStatus = match ($state) {
            'active' => 200,
            'unknown' => 404,
            default => 410,
        };

        return response()->view('sharing.public', [
            'state' => $state,
            'expiresAt' => $state === 'active' ? $session->expires_at : null,
        ], $httpStatus);
    }
}
