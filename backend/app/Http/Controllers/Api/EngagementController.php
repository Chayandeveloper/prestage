<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\UserEngagement;
use App\Models\User;
use App\Models\Badge;
use App\Models\UserSwipe;
use App\Models\ConnectionRequest;
use App\Models\Connection;
use Illuminate\Http\Request;

class EngagementController extends Controller
{
    public function getDashboard(Request $request)
    {
        $user = $request->user();

        $engagement = UserEngagement::firstOrCreate(
            ['user_id' => $user->id],
            [
                'level' => 1,
                'xp' => 50,
                'daily_missions' => [
                    ['missionId' => 'm1', 'title' => 'Say Hi to Someone New', 'description' => 'Send a connection request to an audience member', 'xpReward' => 20, 'completed' => false],
                    ['missionId' => 'm2', 'title' => 'Book a Table', 'description' => 'Reserve a seat at your favorite live show venue', 'xpReward' => 50, 'completed' => false],
                    ['missionId' => 'm3', 'title' => 'Discover an Artist', 'description' => 'Check out a performer portfolio and follow their upcoming gigs', 'xpReward' => 15, 'completed' => false],
                ]
            ]
        );

        $badges = Badge::all();
        $userBadgeIds = $user->badges()->pluck('badges.id')->toArray();

        return response()->json([
            'level' => $engagement->level,
            'xp' => $engagement->xp,
            'dailyMissions' => $engagement->daily_missions ?? [],
            'allBadges' => $badges,
            'earnedBadgeIds' => $userBadgeIds,
        ]);
    }

    public function completeMission(Request $request, $missionId)
    {
        $user = $request->user();
        $engagement = UserEngagement::where('user_id', $user->id)->first();
        if (!$engagement) {
            return response()->json(['message' => 'Engagement profile not found'], 404);
        }

        $missions = $engagement->daily_missions ?? [];
        foreach ($missions as &$m) {
            if ($m['missionId'] === $missionId && empty($m['completed'])) {
                $m['completed'] = true;
                $engagement->xp += ($m['xpReward'] ?? 20);
                if ($engagement->xp >= $engagement->level * 100) {
                    $engagement->level++;
                }
            }
        }
        $engagement->daily_missions = $missions;
        $engagement->save();

        return response()->json($engagement);
    }

    public function getNearbyPeople(Request $request)
    {
        $user = $request->user();
        $city = $request->query('city') ?? $user->city;

        // Collect all user IDs that should be excluded from discovery:
        // 1. Users already swiped by the current user (liked or disliked/passed)
        $swipedUserIds = UserSwipe::where('swiper_id', $user->id)->pluck('target_id')->toArray();

        // 2. Users with connection requests sent or received
        $sentRequestUserIds = ConnectionRequest::where('requester_id', $user->id)->pluck('recipient_id')->toArray();
        $receivedRequestUserIds = ConnectionRequest::where('recipient_id', $user->id)->pluck('requester_id')->toArray();

        // 3. Already established connections
        $connUser1 = Connection::where('user1_id', $user->id)->pluck('user2_id')->toArray();
        $connUser2 = Connection::where('user2_id', $user->id)->pluck('user1_id')->toArray();

        $excludedIds = array_unique(array_filter(array_merge(
            [$user->id],
            $swipedUserIds,
            $sentRequestUserIds,
            $receivedRequestUserIds,
            $connUser1,
            $connUser2
        )));

        $people = User::whereNotIn('id', $excludedIds)
            ->where('role', 'customer')
            ->where('privacy_visibility', '!=', 'invisible')
            ->when($city, function($q) use ($city) {
                $q->where('city', 'like', "%{$city}%");
            })
            ->select('id', 'name', 'city', 'state', 'gender', 'interests', 'looking_for', 'role', 'privacy_visibility')
            ->limit(30)
            ->get();

        return response()->json(['people' => $people]);
    }
}
