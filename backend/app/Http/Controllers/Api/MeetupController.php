<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Meetup;
use App\Models\MeetupVerification;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class MeetupController extends Controller
{
    public function propose(Request $request)
    {
        $user = $request->user();
        $meetup = Meetup::create([
            'venue_id' => $request->venueId,
            'date_time' => $request->dateTime ?? now()->addDay(),
            'purpose' => $request->purpose ?? 'Casual Meetup',
            'status' => 'scheduled',
            'verification_status' => 'pending'
        ]);

        $meetup->participants()->attach([$user->id, $request->recipientId]);

        return response()->json($meetup->load(['venue', 'participants']), 201);
    }

    public function confirm(Request $request, $meetupId)
    {
        $meetup = Meetup::find($meetupId);
        if (!$meetup) return response()->json(['message' => 'Meetup not found'], 404);

        $meetup->participants()->updateExistingPivot($request->user()->id, [
            'confirmed_met' => (bool)$request->didMeet
        ]);

        return response()->json($meetup->load('participants'));
    }

    public function getMeetups(Request $request)
    {
        $userId = $request->user()->id;
        $meetups = Meetup::whereHas('participants', function($q) use ($userId) {
            $q->where('users.id', $userId);
        })->with(['venue', 'participants'])->orderBy('date_time', 'desc')->get();

        return response()->json($meetups);
    }

    public function generateQR(Request $request, $meetupId)
    {
        $user = $request->user();
        $token = 'MET-' . strtoupper(Str::random(12));

        $verif = MeetupVerification::create([
            'meetup_id' => $meetupId,
            'generated_by' => $user->id,
            'qr_token' => $token,
            'expires_at' => now()->addMinutes(15),
            'status' => 'pending'
        ]);

        return response()->json($verif);
    }

    public function scanQR(Request $request, $meetupId)
    {
        $user = $request->user();
        $verif = MeetupVerification::where('meetup_id', $meetupId)
            ->where('qr_token', $request->token)
            ->where('status', 'pending')
            ->first();

        if (!$verif) {
            return response()->json(['message' => 'Invalid or expired QR token'], 400);
        }

        $verif->scanned_by = $user->id;
        $verif->scanned_at = now();
        $verif->status = 'scanned';
        $verif->save();

        return response()->json($verif);
    }

    public function confirmQR(Request $request, $meetupId)
    {
        $verif = MeetupVerification::where('meetup_id', $meetupId)
            ->where('status', 'scanned')
            ->first();

        if (!$verif) {
            return response()->json(['message' => 'No scanned verification to confirm'], 400);
        }

        $verif->status = 'confirmed';
        $verif->confirmed_at = now();
        $verif->save();

        $meetup = Meetup::find($meetupId);
        $meetup->status = 'verified';
        $meetup->verification_status = 'verified';
        $meetup->verification_completed_at = now();
        $meetup->save();

        return response()->json($meetup);
    }
}
