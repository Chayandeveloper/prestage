<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Gig;
use App\Models\Performer;
use App\Models\Restaurant;
use App\Models\Event;
use Illuminate\Http\Request;

class ApplicationController extends Controller
{
    public function applyForGig(Request $request, $gigId)
    {
        $user = $request->user();
        if ($user->role !== 'performer') {
            return response()->json(['message' => 'Only performers can apply for gigs'], 403);
        }

        $performer = Performer::where('user_id', $user->id)->first();
        if (!$performer) {
            return response()->json(['message' => 'Performer profile not found'], 404);
        }

        $gig = Gig::find($gigId);
        if (!$gig) {
            return response()->json(['message' => 'Gig not found'], 404);
        }

        $exists = Application::where('gig_id', $gigId)->where('performer_id', $performer->id)->first();
        if ($exists) {
            return response()->json(['message' => 'You have already applied for this gig'], 400);
        }

        $app = Application::create([
            'gig_id' => $gigId,
            'restaurant_id' => $gig->restaurant_id,
            'performer_id' => $performer->id,
            'initiator' => 'performer',
            'cover_note' => $request->coverNote ?? $request->cover_note ?? $request->message ?? '',
            'expected_price' => $request->expectedPrice ?? $request->expected_price ?? $request->compensation ?? null,
        ]);

        return response()->json($app, 201);
    }

    public function createDirectRequest(Request $request)
    {
        $user = $request->user();
        $targetId = $request->targetId ?? $request->restaurant_id ?? $request->performer_id;
        $initiatorRole = $request->initiatorRole ?? 'performer';

        if ($initiatorRole === 'performer') {
            $performer = Performer::where('user_id', $user->id)->first() ?? Performer::find($user->id);
            if (!$performer) return response()->json(['message' => 'Performer profile not found'], 404);
            $performerId = $performer->id;

            $restaurant = Restaurant::find($targetId) ?? Restaurant::where('user_id', $targetId)->first();
            $restaurantId = $restaurant ? $restaurant->id : $targetId;
        } else {
            $restaurant = Restaurant::where('user_id', $user->id)->first() ?? Restaurant::find($user->id);
            if (!$restaurant) return response()->json(['message' => 'Restaurant profile not found'], 404);
            $restaurantId = $restaurant->id;

            $performer = Performer::find($targetId) ?? Performer::where('user_id', $targetId)->first();
            $performerId = $performer ? $performer->id : $targetId;
        }

        $app = Application::create([
            'restaurant_id' => $restaurantId,
            'performer_id' => $performerId,
            'initiator' => $initiatorRole,
            'cover_note' => $request->coverNote ?? $request->cover_note ?? $request->message ?? '',
            'expected_price' => $request->expectedPrice ?? $request->expected_price ?? $request->compensation ?? null,
            'proposed_date' => $request->proposedDate ?? $request->proposed_date ?? null,
            'proposed_time' => $request->proposedTime ?? $request->proposed_time ?? null,
            'proposed_title' => $request->proposedTitle ?? $request->proposed_title ?? null,
        ]);

        return response()->json($app, 201);
    }

    public function getPerformerApplications(Request $request)
    {
        $performer = Performer::where('user_id', $request->user()->id)->first();
        if (!$performer) return response()->json([]);

        $apps = Application::where('performer_id', $performer->id)
            ->with(['gig.restaurant.user:id,name,city', 'restaurant.user:id,name,city'])
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($apps);
    }

    public function getVenueApplications(Request $request)
    {
        $user = $request->user();
        $restaurant = Restaurant::where('user_id', $user->id)->orWhere('id', $user->id)->first();
        if (!$restaurant) return response()->json([]);

        // Support matching either direct restaurant ID or any identical venue name owned by user in dev/test
        $venueIds = Restaurant::where('user_id', $user->id)
            ->orWhere(function($q) use ($restaurant) {
                if ($restaurant->restaurant_name) {
                    $q->where('restaurant_name', $restaurant->restaurant_name);
                }
            })
            ->pluck('id');

        $gigIds = Gig::whereIn('restaurant_id', $venueIds)->pluck('id');

        $apps = Application::where(function($q) use ($gigIds, $venueIds) {
            $q->whereIn('gig_id', $gigIds)->orWhereIn('restaurant_id', $venueIds);
        })
        ->with(['performer.user:id,name,city,email', 'gig'])
        ->orderBy('created_at', 'desc')
        ->get();

        return response()->json($apps);
    }

    public function getGigApplications(Request $request, $gigId)
    {
        $apps = Application::where('gig_id', $gigId)->with('performer')->get();
        return response()->json($apps);
    }

    public function updateApplicationStatus(Request $request, $applicationId)
    {
        $app = Application::with(['gig.restaurant', 'restaurant', 'performer'])->find($applicationId);
        if (!$app) {
            return response()->json(['message' => 'Application not found'], 404);
        }

        $status = $request->status;
        $app->status = $status;
        $app->save();

        if ($status === 'accepted') {
            $userRest = Restaurant::where('user_id', $request->user()->id)->orWhere('id', $request->user()->id)->first();
            $restaurantId = $userRest ? $userRest->id : ($app->gig ? $app->gig->restaurant_id : $app->restaurant_id);

            if ($app->gig) {
                Event::firstOrCreate(
                    [
                        'restaurant_id' => $restaurantId,
                        'performer_id' => $app->performer_id,
                        'gig_id' => $app->gig_id,
                        'date' => $app->gig->date,
                    ],
                    [
                        'title' => $app->gig->title,
                        'description' => $app->gig->description,
                        'time' => $app->gig->time,
                        'category' => $app->gig->required_skill ?? 'Live Performance',
                        'ticket_price' => 0,
                        'total_seats' => $app->gig->audience_size ?? 50,
                        'status' => 'upcoming'
                    ]
                );
            } else {
                Event::firstOrCreate(
                    [
                        'restaurant_id' => $restaurantId,
                        'performer_id' => $app->performer_id,
                        'date' => $app->proposed_date ?? now()->addDays(7)->toDateString(),
                    ],
                    [
                        'title' => $app->proposed_title ?? 'Live Performance by ' . ($app->performer->display_name ?? 'Artist'),
                        'description' => $app->cover_note ?? 'An exciting live performance!',
                        'time' => $app->proposed_time ?? '20:00',
                        'category' => $app->performer->category ?? 'Live Music',
                        'ticket_price' => 0,
                        'total_seats' => 50,
                        'status' => 'upcoming'
                    ]
                );
            }
        }

        return response()->json($app);
    }
}
