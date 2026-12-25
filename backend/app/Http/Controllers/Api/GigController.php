<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Gig;
use App\Models\Restaurant;
use Illuminate\Http\Request;

class GigController extends Controller
{
    public function getGigs(Request $request)
    {
        $query = Gig::with('restaurant:id,restaurant_name,location_lat,location_lng');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        return response()->json($query->orderBy('created_at', 'desc')->get());
    }

    public function createGig(Request $request)
    {
        $user = $request->user();
        if ($user->role !== 'restaurant') {
            return response()->json(['message' => 'Only restaurants can post gigs'], 403);
        }

        $restaurant = Restaurant::where('user_id', $user->id)->first();
        if (!$restaurant) {
            return response()->json(['message' => 'Restaurant profile not found'], 404);
        }

        $data = $request->all();
        $data['restaurant_id'] = $restaurant->id;
        if (isset($data['requiredSkill'])) {
            $data['required_skill'] = $data['requiredSkill'];
            unset($data['requiredSkill']);
        }
        if (isset($data['requiredExperience'])) {
            $data['required_experience'] = $data['requiredExperience'];
            unset($data['requiredExperience']);
        }
        if (isset($data['audienceSize'])) {
            $data['audience_size'] = $data['audienceSize'];
            unset($data['audienceSize']);
        }
        unset($data['id'], $data['_id']);

        $gig = Gig::create($data);

        return response()->json($gig->load('restaurant'), 201);
    }

    public function getGigById($id)
    {
        $gig = Gig::with('restaurant')->find($id);
        if (!$gig) {
            return response()->json(['message' => 'Gig not found'], 404);
        }
        return response()->json($gig);
    }
}
