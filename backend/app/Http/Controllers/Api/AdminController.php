<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Restaurant;
use App\Models\Performer;
use App\Models\Event;
use App\Models\SystemSetting;
use App\Models\LikePurchase;
use App\Models\UserSwipe;
use App\Models\RestaurantLikeCode;
use App\Models\ConnectionRequest;
use App\Models\Connection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AdminController extends Controller
{
    public function getUsers(Request $request)
    {
        $query = User::query();
        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }
        return response()->json($query->orderBy('created_at', 'desc')->get());
    }

    public function getUserById($id)
    {
        $user = User::find($id);
        if (!$user) return response()->json(['message' => 'User not found'], 404);
        return response()->json($user);
    }

    public function updateUser(Request $request, $id)
    {
        $user = User::find($id);
        if (!$user) return response()->json(['message' => 'User not found'], 404);

        if ($request->filled('name')) $user->name = $request->name;
        if ($request->filled('email')) $user->email = $request->email;
        if ($request->filled('role')) $user->role = $request->role;
        if ($request->filled('phone')) $user->phone = $request->phone;
        if ($request->filled('city')) $user->city = $request->city;
        if ($request->filled('password')) $user->password = Hash::make($request->password);

        $user->save();

        return response()->json($user);
    }

    public function deleteUser($id)
    {
        $user = User::find($id);
        if (!$user) return response()->json(['message' => 'User not found'], 404);

        if ($user->role === 'restaurant') {
            Restaurant::where('user_id', $user->id)->delete();
        } elseif ($user->role === 'performer') {
            Performer::where('user_id', $user->id)->delete();
        }

        $user->delete();
        return response()->json(['message' => 'User removed']);
    }

    public function getStats()
    {
        return response()->json([
            'totalUsers' => User::count(),
            'totalRestaurants' => User::where('role', 'restaurant')->count(),
            'totalPerformers' => User::where('role', 'performer')->count(),
            'totalCustomers' => User::where('role', 'customer')->count(),
        ]);
    }

    public function getAdminSettings()
    {
        $settings = SystemSetting::firstOrCreate(
            ['key' => 'global_settings'],
            [
                'max_daily_likes' => 15,
                'max_daily_swipes' => 50,
                'like_reward_tiers' => [
                    ['minBill' => 100, 'maxBill' => 500, 'extraLikes' => 5, 'durationDays' => 3],
                    ['minBill' => 501, 'maxBill' => 1500, 'extraLikes' => 15, 'durationDays' => 7],
                    ['minBill' => 1501, 'maxBill' => 3000, 'extraLikes' => 30, 'durationDays' => 14],
                    ['minBill' => 3001, 'maxBill' => 100000, 'extraLikes' => 50, 'durationDays' => 30]
                ]
            ]
        );

        $defaultPackages = [
            [
                'id' => 'pack_15',
                'name' => 'Quick Sparks',
                'likes' => 15,
                'durationDays' => 7,
                'price' => 49,
                'badge' => 'Starter Pack',
                'popular' => false,
                'description' => '+15 Extra Likes every day for 7 days',
            ],
            [
                'id' => 'pack_35',
                'name' => 'Popular Boost',
                'likes' => 35,
                'durationDays' => 14,
                'price' => 99,
                'badge' => 'Most Popular 🔥',
                'popular' => true,
                'description' => '+35 Extra Likes every day for 14 days',
            ],
            [
                'id' => 'pack_60',
                'name' => 'VIP Explorer',
                'likes' => 60,
                'durationDays' => 30,
                'price' => 199,
                'badge' => 'Best Value 👑',
                'popular' => false,
                'description' => '+60 Extra Likes every day for 30 days',
            ],
        ];

        if (empty($settings->like_packages)) {
            $settings->like_packages = $defaultPackages;
            $settings->save();
        }

        if (empty($settings->upi_id)) {
            $settings->upi_id = env('ADMIN_UPI_ID') ?: 'stagelink@upi';
            $settings->upi_name = env('ADMIN_UPI_NAME') ?: 'StageLink Live';
            $settings->save();
        }

        $razorpayKeyId = $settings->razorpay_key_id ?: env('RAZORPAY_KEY_ID');
        $razorpayKeySecret = $settings->razorpay_key_secret ?: env('RAZORPAY_KEY_SECRET');
        $maskedSecret = !empty($razorpayKeySecret) ? '••••••••' . substr($razorpayKeySecret, -4) : '';

        return response()->json([
            'id' => $settings->id,
            'maxDailyLikes' => $settings->max_daily_likes ?? 15,
            'maxDailySwipes' => $settings->max_daily_swipes ?? 50,
            'likeRewardTiers' => $settings->like_reward_tiers ?? [],
            'likePackages' => $settings->like_packages ?? $defaultPackages,
            'upiId' => $settings->upi_id,
            'upiName' => $settings->upi_name,
            'razorpayKeyId' => $razorpayKeyId,
            'razorpayKeySecret' => $maskedSecret,
            'razorpayEnabled' => (bool)($settings->razorpay_enabled ?? true),
            'max_daily_likes' => $settings->max_daily_likes ?? 15,
            'max_daily_swipes' => $settings->max_daily_swipes ?? 50,
            'like_reward_tiers' => $settings->like_reward_tiers ?? [],
            'like_packages' => $settings->like_packages ?? $defaultPackages,
            'upi_id' => $settings->upi_id,
            'upi_name' => $settings->upi_name,
            'razorpay_key_id' => $razorpayKeyId,
            'razorpay_key_secret' => $maskedSecret,
            'razorpay_enabled' => (bool)($settings->razorpay_enabled ?? true),
        ]);
    }

    public function updateAdminSettings(Request $request)
    {
        $settings = SystemSetting::firstOrCreate(['key' => 'global_settings']);

        if ($request->has('maxDailyLikes') || $request->has('max_daily_likes')) {
            $settings->max_daily_likes = (int)($request->maxDailyLikes ?? $request->max_daily_likes);
        }
        if ($request->has('maxDailySwipes') || $request->has('max_daily_swipes')) {
            $settings->max_daily_swipes = (int)($request->maxDailySwipes ?? $request->max_daily_swipes);
        }
        if ($request->has('likeRewardTiers') || $request->has('like_reward_tiers')) {
            $settings->like_reward_tiers = $request->likeRewardTiers ?? $request->like_reward_tiers;
        }
        if ($request->has('likePackages') || $request->has('like_packages')) {
            $settings->like_packages = $request->likePackages ?? $request->like_packages;
        }
        if ($request->has('upiId') || $request->has('upi_id')) {
            $settings->upi_id = $request->upiId ?? $request->upi_id;
        }
        if ($request->has('upiName') || $request->has('upi_name')) {
            $settings->upi_name = $request->upiName ?? $request->upi_name;
        }
        if ($request->has('razorpayKeyId') || $request->has('razorpay_key_id')) {
            $settings->razorpay_key_id = $request->razorpayKeyId ?? $request->razorpay_key_id;
        }
        if ($request->has('razorpayKeySecret') || $request->has('razorpay_key_secret')) {
            $secretInput = $request->razorpayKeySecret ?? $request->razorpay_key_secret;
            if ($secretInput && !str_contains($secretInput, '••••')) {
                $settings->razorpay_key_secret = $secretInput;
            }
        }
        if ($request->has('razorpayEnabled') || $request->has('razorpay_enabled')) {
            $settings->razorpay_enabled = filter_var($request->razorpayEnabled ?? $request->razorpay_enabled, FILTER_VALIDATE_BOOLEAN);
        }

        $settings->save();

        $razorpayKeyId = $settings->razorpay_key_id ?: env('RAZORPAY_KEY_ID');
        $razorpayKeySecret = $settings->razorpay_key_secret ?: env('RAZORPAY_KEY_SECRET');
        $maskedSecret = !empty($razorpayKeySecret) ? '••••••••' . substr($razorpayKeySecret, -4) : '';

        return response()->json([
            'id' => $settings->id,
            'maxDailyLikes' => $settings->max_daily_likes,
            'maxDailySwipes' => $settings->max_daily_swipes,
            'likeRewardTiers' => $settings->like_reward_tiers,
            'likePackages' => $settings->like_packages,
            'upiId' => $settings->upi_id,
            'upiName' => $settings->upi_name,
            'razorpayKeyId' => $razorpayKeyId,
            'razorpayKeySecret' => $maskedSecret,
            'razorpayEnabled' => (bool)$settings->razorpay_enabled,
            'max_daily_likes' => $settings->max_daily_likes,
            'max_daily_swipes' => $settings->max_daily_swipes,
            'like_reward_tiers' => $settings->like_reward_tiers,
            'like_packages' => $settings->like_packages,
            'upi_id' => $settings->upi_id,
            'upi_name' => $settings->upi_name,
            'razorpay_key_id' => $razorpayKeyId,
            'razorpay_key_secret' => $maskedSecret,
            'razorpay_enabled' => (bool)$settings->razorpay_enabled,
        ]);
    }

    public function getLikePurchases()
    {
        $purchases = LikePurchase::with('user:id,name,email,phone')
            ->orderBy('created_at', 'desc')
            ->limit(100)
            ->get();

        return response()->json($purchases);
    }

    public function revokeLikePurchase($id)
    {
        $purchase = LikePurchase::find($id);
        if (!$purchase) return response()->json(['message' => 'Purchase not found'], 404);

        $purchase->status = 'revoked';
        $purchase->save();

        return response()->json(['message' => 'Purchase revoked successfully', 'purchase' => $purchase]);
    }

    public function getUserDetails($id)
    {
        $user = User::find($id);
        if (!$user) return response()->json(['message' => 'User not found'], 404);

        $todayStr = now()->toDateString();

        $swipesToday = UserSwipe::where('swiper_id', $id)
            ->where('date_str', $todayStr)
            ->count();

        $likesToday = UserSwipe::where('swiper_id', $id)
            ->where('date_str', $todayStr)
            ->where('action', 'like')
            ->count();

        $settings = SystemSetting::first();
        $baseDailyLikes = $settings->max_daily_likes ?? 15;
        $maxDailySwipes = $settings->max_daily_swipes ?? 50;

        $extraLikes = RestaurantLikeCode::where('customer_id', $id)
            ->where('status', 'redeemed')
            ->where('expires_at', '>=', now())
            ->sum('likes_awarded');

        $purchasedLikes = LikePurchase::where('user_id', $id)
            ->where('status', 'active')
            ->where('expires_at', '>=', now())
            ->sum('likes_awarded');

        $effectiveMaxLikes = max(0, $baseDailyLikes + $extraLikes + $purchasedLikes);
        $likesRemaining = max(0, $effectiveMaxLikes - $likesToday);
        $swipesRemaining = max(0, $maxDailySwipes - $swipesToday);

        $activePurchases = LikePurchase::where('user_id', $id)
            ->orderBy('created_at', 'desc')
            ->get();

        $vouchers = RestaurantLikeCode::with('restaurant:id,restaurant_name')
            ->where('customer_id', $id)
            ->orderBy('created_at', 'desc')
            ->get();

        $sentRequestsCount = ConnectionRequest::where('requester_id', $id)->count();
        $receivedRequestsCount = ConnectionRequest::where('recipient_id', $id)->count();
        $connectionsCount = Connection::where('user1_id', $id)->orWhere('user2_id', $id)->count();

        return response()->json([
            'user' => $user,
            'stats' => [
                'baseDailyLikes' => $baseDailyLikes,
                'extraLikesActive' => $extraLikes,
                'purchasedLikesActive' => $purchasedLikes,
                'maxDailyLikes' => $effectiveMaxLikes,
                'likesToday' => $likesToday,
                'likesRemaining' => $likesRemaining,
                'maxDailySwipes' => $maxDailySwipes,
                'swipesToday' => $swipesToday,
                'swipesRemaining' => $swipesRemaining,
            ],
            'engagement' => [
                'sentRequestsCount' => $sentRequestsCount,
                'receivedRequestsCount' => $receivedRequestsCount,
                'connectionsCount' => $connectionsCount,
            ],
            'purchases' => $activePurchases,
            'vouchers' => $vouchers,
        ]);
    }

    public function adjustUserLikes(Request $request, $id)
    {
        $user = User::find($id);
        if (!$user) return response()->json(['message' => 'User not found'], 404);

        $action = $request->action; // 'grant_boost' | 'reset_today' | 'set_likes_remaining'

        if ($action === 'grant_boost') {
            $likes = max(1, (int)$request->likesAwarded);
            $days = max(1, (int)($request->durationDays ?: 7));
            $note = $request->note ?: 'Admin granted like boost';

            LikePurchase::create([
                'user_id' => $user->id,
                'package_id' => 'admin_grant_' . uniqid(),
                'package_name' => 'Admin Grant (+' . $likes . ' Likes)',
                'likes_awarded' => $likes,
                'duration_days' => $days,
                'amount_inr' => 0,
                'upi_id_paid_to' => 'admin_granted',
                'utr_number' => 'ADMIN_GRANT_' . strtoupper(uniqid()),
                'status' => 'active',
                'expires_at' => now()->addDays($days),
            ]);
        } elseif ($action === 'reset_today') {
            $todayStr = now()->toDateString();
            UserSwipe::where('swiper_id', $id)
                ->where('date_str', $todayStr)
                ->delete();
        } elseif ($action === 'set_likes_remaining') {
            $targetRemaining = max(0, (int)$request->targetRemaining);
            $todayStr = now()->toDateString();

            // Clear any likes recorded today so user begins fresh today
            UserSwipe::where('swiper_id', $id)
                ->where('date_str', $todayStr)
                ->where('action', 'like')
                ->delete();

            // Revoke any previous admin adjustment packs for this user to avoid compounding
            LikePurchase::where('user_id', $id)
                ->where('status', 'active')
                ->where(function ($q) {
                    $q->where('package_id', 'like', 'admin_adj_%')
                      ->orWhere('package_id', 'like', 'admin_set_%');
                })
                ->update(['status' => 'revoked']);

            $settings = SystemSetting::first();
            $base = $settings->max_daily_likes ?? 15;
            $extra = (int)RestaurantLikeCode::where('customer_id', $id)->where('status', 'redeemed')->where('expires_at', '>=', now())->sum('likes_awarded');
            $purchased = (int)LikePurchase::where('user_id', $id)->where('status', 'active')->where('expires_at', '>=', now())->sum('likes_awarded');
            $currentNaturalMax = $base + $extra + $purchased;

            if ($targetRemaining !== $currentNaturalMax) {
                $diff = $targetRemaining - $currentNaturalMax;
                LikePurchase::create([
                    'user_id' => $user->id,
                    'package_id' => 'admin_adj_' . uniqid(),
                    'package_name' => ($diff >= 0 ? 'Admin Boost (+' . $diff . ')' : 'Admin Quota Adjustment (' . $diff . ')'),
                    'likes_awarded' => $diff,
                    'duration_days' => 7,
                    'amount_inr' => 0,
                    'upi_id_paid_to' => 'admin_granted',
                    'utr_number' => 'ADMIN_ADJ_' . strtoupper(uniqid()),
                    'status' => 'active',
                    'expires_at' => now()->addDays(7),
                ]);
            }
        }

        return $this->getUserDetails($id);
    }
}

