<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Restaurant;
use App\Models\Performer;
use App\Models\Event;
use Illuminate\Http\Request;

class DiscoveryController extends Controller
{
    public function getVenuesByCity(Request $request)
    {
        $city = $request->query('city');

        $query = Restaurant::with('user:id,name,email,city');
        if ($city) {
            $query->whereHas('user', function($q) use ($city) {
                $q->where('city', 'like', "%{$city}%");
            });
        }

        $venues = $query->get();
        // Avoid confusing duplicate entries in local discovery with identical name & city
        $uniqueVenues = $venues->unique(function ($item) {
            $name = strtolower(trim($item->restaurant_name ?? ''));
            $city = strtolower(trim($item->user?->city ?? $item->city ?? ''));
            return $name . '_' . $city;
        })->values();

        return response()->json(['venues' => $uniqueVenues]);
    }

    public function getPerformersByCity(Request $request)
    {
        $city = $request->query('city');

        $query = Performer::with('user:id,name,email,city,phone');
        if ($city) {
            $query->whereHas('user', function($q) use ($city) {
                $q->where('city', 'like', "%{$city}%");
            });
        }

        $performers = $query->get();

        // Enforce stats on performers
        $now = now()->toDateString();
        $enriched = $performers->map(function($p) use ($now) {
            $pastEvents = Event::where('performer_id', $p->id)
                ->where(function($q) use ($now) {
                    $q->where('date', '<', $now)->orWhere('status', 'completed');
                })
                ->with('restaurant:id,restaurant_name')
                ->orderBy('date', 'desc')
                ->get();

            $arr = $p->toArray();
            $arr['totalGigs'] = $p->total_gigs ?? $pastEvents->count();
            $arr['lastPerformed'] = $p->last_performed ?? ($pastEvents->first()?->restaurant?->restaurant_name ?? null);
            return $arr;
        });

        return response()->json(['performers' => $enriched]);
    }
}
