<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Ad;
use Illuminate\Http\Request;

class AdController extends Controller
{
    public function getActiveAd(Request $request)
    {
        $ad = Ad::where('is_active', true)->orderBy('created_at', 'desc')->first();
        if (!$ad) {
            return response()->json(['message' => 'No active ad found'], 404);
        }
        return response()->json($ad);
    }

    public function getAds()
    {
        return response()->json(Ad::orderBy('created_at', 'desc')->get());
    }

    public function createAd(Request $request)
    {
        $ad = Ad::create([
            'title' => $request->title,
            'image_url' => $request->imageUrl ?? $request->image_url,
            'targets' => $request->targets ?? [['role' => 'all', 'module' => 'all']],
            'duration_ms' => $request->durationMs ?? 5000,
            'is_active' => $request->isActive ?? true,
        ]);

        return response()->json($ad, 201);
    }

    public function updateAd(Request $request, $id)
    {
        $ad = Ad::find($id);
        if (!$ad) return response()->json(['message' => 'Ad not found'], 404);

        if ($request->filled('title')) $ad->title = $request->title;
        if ($request->filled('imageUrl')) $ad->image_url = $request->imageUrl;
        if ($request->has('targets')) $ad->targets = $request->targets;
        if ($request->filled('durationMs')) $ad->duration_ms = $request->durationMs;
        if ($request->has('isActive')) $ad->is_active = $request->isActive;

        $ad->save();
        return response()->json($ad);
    }

    public function deleteAd($id)
    {
        $ad = Ad::find($id);
        if (!$ad) return response()->json(['message' => 'Ad not found'], 404);
        $ad->delete();
        return response()->json(['message' => 'Ad removed']);
    }
}
