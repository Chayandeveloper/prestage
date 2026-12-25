<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Restaurant;
use App\Models\Performer;
use App\Models\User;
use Illuminate\Http\Request;

class EventController extends Controller
{
    public function getEvents(Request $request)
    {
        $query = Event::with([
            'restaurant:id,user_id,restaurant_name,address,location_lat,location_lng',
            'restaurant.user:id,name',
            'performer:id,display_name,category,bio,profile_picture,genres,tickets_sold,social_links,user_id',
            'performer.user:id,name,phone'
        ]);

        if ($request->filled('city')) {
            $city = $request->city;
            $restaurantUserIds = User::where('role', 'restaurant')
                ->where('city', 'like', "%{$city}%")
                ->pluck('id');
            $restaurantIds = Restaurant::whereIn('user_id', $restaurantUserIds)->pluck('id');
            $query->whereIn('restaurant_id', $restaurantIds);
        }

        if ($request->status === 'upcoming') {
            $query->where('date', '>=', now()->toDateString());
        } elseif ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $events = $query->orderBy('date', 'asc')->get();

        // Enforce stats on performer
        $performerIds = $events->pluck('performer_id')->filter()->unique();
        $statsMap = [];

        foreach ($performerIds as $pId) {
            $pastCount = Event::where('performer_id', $pId)
                ->where(function($q) {
                    $q->where('date', '<', now()->toDateString())
                      ->orWhere('status', 'completed');
                })->count();
            $lastEv = Event::where('performer_id', $pId)
                ->where(function($q) {
                    $q->where('date', '<', now()->toDateString())
                      ->orWhere('status', 'completed');
                })->with('restaurant:id,restaurant_name')->orderBy('date', 'desc')->first();

            $statsMap[$pId] = [
                'totalGigs' => $pastCount,
                'lastPerformed' => $lastEv?->restaurant?->restaurant_name
            ];
        }

        $result = $events->map(function($ev) use ($statsMap) {
            $arr = $ev->toArray();
            if ($ev->performer_id && isset($statsMap[$ev->performer_id])) {
                $arr['performer']['totalGigs'] = $statsMap[$ev->performer_id]['totalGigs'];
                $arr['performer']['lastPerformed'] = $statsMap[$ev->performer_id]['lastPerformed'];
            }
            return $arr;
        });

        return response()->json($result);
    }

    public function createEvent(Request $request)
    {
        $user = $request->user();
        if ($user->role !== 'restaurant') {
            return response()->json(['message' => 'Only restaurants can create events'], 403);
        }

        $restaurant = Restaurant::where('user_id', $user->id)->first();
        if (!$restaurant) {
            return response()->json(['message' => 'Restaurant profile not found'], 404);
        }

        $data = $request->all();
        $data['restaurant_id'] = $restaurant->id;

        $fieldMap = [
            'ticketPrice' => 'ticket_price',
            'totalSeats' => 'total_seats',
            'coverImage' => 'cover_image',
            'enableReservation' => 'enable_reservation',
            'enableAdvancePayment' => 'enable_advance_payment',
            'reservationLimit' => 'reservation_limit',
            'reservationClosingTime' => 'reservation_closing_time',
            'performerId' => 'performer_id',
            'gigId' => 'gig_id',
        ];

        foreach ($fieldMap as $camel => $snake) {
            if (array_key_exists($camel, $data)) {
                $data[$snake] = $data[$camel];
                unset($data[$camel]);
            }
        }
        unset($data['id'], $data['_id']);

        $event = Event::create($data);

        return response()->json($event->load(['restaurant', 'performer']), 201);
    }

    public function getEventById($id)
    {
        $event = Event::with(['restaurant.user', 'performer.user'])->find($id);
        if (!$event) {
            return response()->json(['message' => 'Event not found'], 404);
        }
        return response()->json($event);
    }

    public function updateEvent(Request $request, $id)
    {
        $user = $request->user();
        if ($user->role !== 'restaurant') {
            return response()->json(['message' => 'Only restaurants can update events'], 403);
        }

        $restaurant = Restaurant::where('user_id', $user->id)->orWhere('id', $user->id)->first();
        if (!$restaurant) {
            return response()->json(['message' => 'Restaurant profile not found'], 404);
        }

        $venueIds = Restaurant::where('user_id', $user->id)
            ->orWhere(function($q) use ($restaurant) {
                if ($restaurant->restaurant_name) {
                    $q->where('restaurant_name', $restaurant->restaurant_name);
                }
            })
            ->pluck('id');

        $event = Event::where('id', $id)->whereIn('restaurant_id', $venueIds)->first();
        if (!$event) {
            return response()->json(['message' => 'Event not found or unauthorized'], 404);
        }

        $data = $request->except(['id', '_id', 'restaurant_id']);

        $fieldMap = [
            'ticketPrice' => 'ticket_price',
            'totalSeats' => 'total_seats',
            'coverImage' => 'cover_image',
            'enableReservation' => 'enable_reservation',
            'enableAdvancePayment' => 'enable_advance_payment',
            'reservationLimit' => 'reservation_limit',
            'reservationClosingTime' => 'reservation_closing_time',
            'performerId' => 'performer_id',
            'gigId' => 'gig_id',
        ];

        foreach ($fieldMap as $camel => $snake) {
            if (array_key_exists($camel, $data)) {
                $data[$snake] = $data[$camel];
                unset($data[$camel]);
            }
        }

        $event->update($data);

        return response()->json($event->load(['restaurant.user', 'performer.user']));
    }

    public function saveEvent(Request $request, $id)
    {
        $user = $request->user();
        $user->savedEvents()->syncWithoutDetaching([$id]);
        return response()->json([
            'message' => 'Event saved',
            'savedEvents' => $user->savedEvents()->pluck('events.id')
        ]);
    }

    public function unsaveEvent(Request $request, $id)
    {
        $user = $request->user();
        $user->savedEvents()->detach([$id]);
        return response()->json([
            'message' => 'Event unsaved',
            'savedEvents' => $user->savedEvents()->pluck('events.id')
        ]);
    }

    public function getSavedEvents(Request $request)
    {
        $user = $request->user();
        $saved = $user->savedEvents()
            ->with(['restaurant:id,restaurant_name,location_lat,location_lng', 'performer:id,display_name,category'])
            ->get();
        return response()->json($saved);
    }
}
