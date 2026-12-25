<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Connection;
use App\Models\ConnectionRequest;
use App\Models\Conversation;
use App\Models\UserSwipe;
use App\Models\RestaurantLikeCode;
use App\Models\Restaurant;
use App\Models\User;
use App\Models\SystemSetting;
use App\Models\LikePurchase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class ConnectionController extends Controller
{
    public function sendRequest(Request $request)
    {
        $userId = $request->user()->id;
        $recipientId = $request->recipientId ?? $request->receiverId ?? $request->targetId;

        if (!$recipientId) {
            return response()->json(['message' => 'Recipient ID is required'], 400);
        }

        if ($userId == $recipientId) {
            return response()->json(['message' => 'Cannot connect with yourself'], 400);
        }

        // Check if recipient already sent a request to this user (reverse match)
        $reverseRequest = ConnectionRequest::where('requester_id', $recipientId)
            ->where('recipient_id', $userId)
            ->where('status', 'pending')
            ->first();

        if ($reverseRequest) {
            $reverseRequest->status = 'accepted';
            $reverseRequest->save();

            $connection = Connection::firstOrCreate([
                'user1_id' => min($userId, $recipientId),
                'user2_id' => max($userId, $recipientId),
            ]);

            return response()->json([
                'success' => true,
                'isMatch' => true,
                'message' => 'Connected successfully!',
                'connection' => $connection
            ], 200);
        }

        $existing = ConnectionRequest::where('requester_id', $userId)
            ->where('recipient_id', $recipientId)
            ->first();

        if ($existing) {
            if ($existing->status === 'pending') {
                return response()->json(['message' => 'Request already sent', 'request' => $existing], 200);
            }
            $existing->status = 'pending';
            $existing->save();
            $req = $existing;
        } else {
            $req = ConnectionRequest::create([
                'requester_id' => $userId,
                'recipient_id' => $recipientId,
                'message' => $request->message ?? '',
                'status' => 'pending',
            ]);
        }

        // Record a swipe like as well
        UserSwipe::updateOrCreate(
            ['swiper_id' => $userId, 'target_id' => $recipientId],
            ['action' => 'like', 'date_str' => now()->toDateString()]
        );

        $req->load('requester');
        return response()->json($req, 201);
    }

    public function acceptRequest(Request $request)
    {
        $userId = $request->user()->id;
        $requesterId = $request->requesterId ?? $request->requester_id ?? $request->id;

        $req = ConnectionRequest::where('recipient_id', $userId)
            ->where(function($q) use ($requesterId) {
                $q->where('requester_id', $requesterId)->orWhere('id', $requesterId);
            })
            ->first();

        if ($req) {
            $req->status = 'accepted';
            $req->save();
            $effectiveRequesterId = $req->requester_id;
        } else {
            $effectiveRequesterId = $requesterId;
        }

        $connection = Connection::firstOrCreate([
            'user1_id' => min($userId, $effectiveRequesterId),
            'user2_id' => max($userId, $effectiveRequesterId),
        ]);

        // Auto-create or ensure direct conversation exists
        $conversation = Conversation::where('conversation_type', 'direct')
            ->whereHas('participants', function($q) use ($userId) {
                $q->where('users.id', $userId);
            })
            ->whereHas('participants', function($q) use ($effectiveRequesterId) {
                $q->where('users.id', $effectiveRequesterId);
            })
            ->first();

        if (!$conversation) {
            $conversation = Conversation::create([
                'conversation_type' => 'direct',
                'last_message' => 'Connected! Say hello.',
                'last_message_at' => now(),
            ]);
            $conversation->participants()->syncWithoutDetaching([$userId, $effectiveRequesterId]);
        }

        return response()->json($connection);
    }

    public function rejectRequest(Request $request)
    {
        $userId = $request->user()->id;
        $requesterId = $request->requesterId ?? $request->requester_id ?? $request->id;

        $req = ConnectionRequest::where('recipient_id', $userId)
            ->where(function($q) use ($requesterId) {
                $q->where('requester_id', $requesterId)->orWhere('id', $requesterId);
            })
            ->first();

        if ($req) {
            $req->status = 'rejected';
            $req->save();
        }

        return response()->json(['message' => 'Request rejected']);
    }

    public function getPending(Request $request)
    {
        $userId = $request->user()->id;

        $requests = ConnectionRequest::where('recipient_id', $userId)
            ->where('status', 'pending')
            ->with('requester:id,name,email,city,interests,looking_for')
            ->orderBy('created_at', 'desc')
            ->get();

        // Mark incoming requests as viewed when recipient checks them
        ConnectionRequest::where('recipient_id', $userId)
            ->where('status', 'pending')
            ->where('is_viewed', false)
            ->update([
                'is_viewed' => true,
                'viewed_at' => now(),
            ]);

        return response()->json($requests);
    }

    public function getSent(Request $request)
    {
        $requests = ConnectionRequest::where('requester_id', $request->user()->id)
            ->with('recipient:id,name,email,city,interests,looking_for')
            ->orderByRaw("CASE WHEN status = 'pending' THEN 1 WHEN status = 'accepted' THEN 2 ELSE 3 END")
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($requests);
    }

    public function markAsViewed(Request $request, $id)
    {
        $userId = $request->user()->id;
        $req = ConnectionRequest::where('id', $id)
            ->where('recipient_id', $userId)
            ->first();

        if ($req && !$req->is_viewed) {
            $req->is_viewed = true;
            $req->viewed_at = now();
            $req->save();
        }

        return response()->json(['success' => true, 'request' => $req]);
    }

    public function markUserViewed(Request $request, $requesterId)
    {
        $userId = $request->user()->id;
        $req = ConnectionRequest::where('recipient_id', $userId)
            ->where('requester_id', $requesterId)
            ->first();

        if ($req && !$req->is_viewed) {
            $req->is_viewed = true;
            $req->viewed_at = now();
            $req->save();
        }

        return response()->json(['success' => true, 'request' => $req]);
    }

    public function getConnections(Request $request)
    {
        $userId = $request->user()->id;

        $connections = Connection::where('user1_id', $userId)
            ->orWhere('user2_id', $userId)
            ->with(['user1:id,name,email,city,role', 'user2:id,name,email,city,role'])
            ->get();

        $friends = $connections->map(function($c) use ($userId) {
            return $c->user1_id == $userId ? $c->user2 : $c->user1;
        });

        return response()->json($friends);
    }

    private function calculateStats($userId)
    {
        $todayStr = now()->toDateString();

        $swipesToday = UserSwipe::where('swiper_id', $userId)
            ->where('date_str', $todayStr)
            ->count();

        $likesToday = UserSwipe::where('swiper_id', $userId)
            ->where('date_str', $todayStr)
            ->where('action', 'like')
            ->count();

        $settings = SystemSetting::first();
        $baseDailyLikes = $settings->max_daily_likes ?? 15;
        $maxDailySwipes = $settings->max_daily_swipes ?? 50;

        $extraLikes = RestaurantLikeCode::where('customer_id', $userId)
            ->where('status', 'redeemed')
            ->where('expires_at', '>=', now())
            ->sum('likes_awarded');

        $purchasedLikes = LikePurchase::where('user_id', $userId)
            ->where('status', 'active')
            ->where('expires_at', '>=', now())
            ->sum('likes_awarded');

        $effectiveMaxLikes = max(0, $baseDailyLikes + $extraLikes + $purchasedLikes);

        return [
            'swipesToday' => $swipesToday,
            'maxDailySwipes' => $maxDailySwipes,
            'likesToday' => $likesToday,
            'maxDailyLikes' => $effectiveMaxLikes,
            'extraLikesActive' => $extraLikes,
            'purchasedLikesActive' => $purchasedLikes,
            'likesRemaining' => max(0, $effectiveMaxLikes - $likesToday),
            'swipesRemaining' => max(0, $maxDailySwipes - $swipesToday),
        ];
    }

    public function getSwipeStats(Request $request)
    {
        return response()->json($this->calculateStats($request->user()->id));
    }

    public function swipeAccount(Request $request)
    {
        $userId = $request->user()->id;
        $targetId = $request->targetId;
        $action = $request->action; // 'like' | 'dislike'
        $todayStr = now()->toDateString();

        if (!$targetId || !in_array($action, ['like', 'dislike'])) {
            return response()->json(['message' => 'Target ID and valid action (like or dislike) required'], 400);
        }

        if ($userId == $targetId) {
            return response()->json(['message' => 'Cannot swipe on yourself'], 400);
        }

        $swipe = UserSwipe::updateOrCreate(
            ['swiper_id' => $userId, 'target_id' => $targetId],
            ['action' => $action, 'date_str' => $todayStr]
        );

        $isMatch = false;
        $connectionReq = null;

        if ($action === 'like') {
            // Automatically create or update ConnectionRequest so the other user sees it in their inbox
            $existingReq = ConnectionRequest::where('requester_id', $userId)
                ->where('recipient_id', $targetId)
                ->first();

            if (!$existingReq) {
                $connectionReq = ConnectionRequest::create([
                    'requester_id' => $userId,
                    'recipient_id' => $targetId,
                    'status' => 'pending',
                ]);
            } else {
                $connectionReq = $existingReq;
            }

            // Check if target user has also liked this user or sent a connection request
            $reverseSwipe = UserSwipe::where('swiper_id', $targetId)
                ->where('target_id', $userId)
                ->where('action', 'like')
                ->first();

            $reverseRequest = ConnectionRequest::where('requester_id', $targetId)
                ->where('recipient_id', $userId)
                ->first();

            if ($reverseSwipe || ($reverseRequest && $reverseRequest->status === 'pending')) {
                $isMatch = true;
                Connection::firstOrCreate([
                    'user1_id' => min($userId, $targetId),
                    'user2_id' => max($userId, $targetId),
                ]);

                if ($connectionReq) {
                    $connectionReq->status = 'accepted';
                    $connectionReq->save();
                }
                if ($reverseRequest) {
                    $reverseRequest->status = 'accepted';
                    $reverseRequest->save();
                }
            }
        }

        $stats = $this->calculateStats($userId);

        return response()->json([
            'success' => true,
            'isMatch' => $isMatch,
            'stats' => $stats,
            'connectionRequest' => $connectionReq,
            'swipe' => $swipe
        ]);
    }

    public function generateRestaurantLikeCode(Request $request)
    {
        $user = $request->user();
        if ($user->role !== 'restaurant') {
            return response()->json(['message' => 'Only restaurant accounts can generate customer like codes'], 403);
        }

        $restaurant = Restaurant::where('user_id', $user->id)->first();
        if (!$restaurant) {
            return response()->json(['message' => 'Restaurant profile not found'], 404);
        }

        $phone = trim($request->phone);
        $numBill = (float)$request->billAmount;

        $cleanPhone = preg_replace('/[^0-9]/', '', $phone);
        $last10 = substr($cleanPhone, -10);

        $customer = User::where('phone', $phone)
            ->orWhere('phone', $cleanPhone)
            ->orWhere('phone', 'like', "%{$last10}")
            ->first();

        if (!$customer) {
            return response()->json(['message' => 'Customer not found. Phone number is not registered in StageLink.'], 404);
        }

        $likesAwarded = 15;
        if ($numBill < 500) $likesAwarded = 5;
        elseif ($numBill < 1500) $likesAwarded = 15;
        elseif ($numBill < 3000) $likesAwarded = 30;
        else $likesAwarded = 50;

        $todayStr = now()->toDateString();
        $code = 'STG-' . substr($last10, -4) . '-' . str_replace('-', '', substr($todayStr, 5)) . '-' . round($numBill) . '-' . strtoupper(substr(md5(rand()), 0, 3));

        $newCode = RestaurantLikeCode::create([
            'code' => $code,
            'restaurant_id' => $restaurant->id,
            'restaurant_user_id' => $user->id,
            'customer_id' => $customer->id,
            'customer_phone' => $customer->phone ?? $phone,
            'customer_name' => $customer->name,
            'bill_amount' => $numBill,
            'likes_awarded' => $likesAwarded,
            'duration_days' => 7,
            'date_str' => $todayStr,
            'status' => 'active'
        ]);

        return response()->json([
            'success' => true,
            'code' => $newCode->code,
            'customerName' => $customer->name,
            'customerPhone' => $newCode->customer_phone,
            'billAmount' => $newCode->bill_amount,
            'likesAwarded' => $newCode->likes_awarded,
            'durationDays' => $newCode->duration_days,
            'dateStr' => $newCode->date_str
        ], 201);
    }

    public function getRestaurantLikeCodes(Request $request)
    {
        $codes = RestaurantLikeCode::where('restaurant_user_id', $request->user()->id)
            ->orderBy('created_at', 'desc')
            ->limit(100)
            ->get();

        return response()->json($codes);
    }

    public function redeemCustomerLikeCode(Request $request)
    {
        $user = $request->user();
        $code = strtoupper(trim($request->code));

        $voucher = RestaurantLikeCode::with('restaurant')->where('code', $code)->first();
        if (!$voucher) {
            return response()->json(['message' => 'Invalid like code. Please check and try again.'], 404);
        }

        if ($voucher->status === 'redeemed') {
            return response()->json(['message' => 'This code has already been redeemed.'], 400);
        }

        $voucher->status = 'redeemed';
        $voucher->redeemed_at = now();
        $voucher->expires_at = now()->addDays($voucher->duration_days ?? 7)->endOfDay();
        $voucher->customer_id = $user->id;
        $voucher->save();

        return response()->json([
            'success' => true,
            'likesAwarded' => $voucher->likes_awarded,
            'durationDays' => $voucher->duration_days,
            'expiresAt' => $voucher->expires_at,
            'restaurantName' => $voucher->restaurant->restaurant_name ?? 'Restaurant',
            'message' => "Successfully redeemed! You've received +{$voucher->likes_awarded} extra likes every day for {$voucher->duration_days} days!"
        ]);
    }

    public function getLikePackages(Request $request)
    {
        $settings = SystemSetting::firstOrCreate(['key' => 'global_settings']);
        $upiId = (!empty($settings->upi_id) && $settings->upi_id !== 'stagelink@upi')
            ? $settings->upi_id
            : (env('ADMIN_UPI_ID') ?: ($settings->upi_id ?? 'stagelink@upi'));
        $upiName = (!empty($settings->upi_name) && $settings->upi_name !== 'StageLink Live')
            ? $settings->upi_name
            : (env('ADMIN_UPI_NAME') ?: ($settings->upi_name ?? 'StageLink Live'));

        $packages = !empty($settings->like_packages) ? $settings->like_packages : [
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

        $razorpayKeyId = $settings->razorpay_key_id ?: env('RAZORPAY_KEY_ID');
        $razorpayKeySecret = $settings->razorpay_key_secret ?: env('RAZORPAY_KEY_SECRET');
        $razorpayEnabled = (bool)($settings->razorpay_enabled ?? true);

        return response()->json([
            'packages' => $packages,
            'upi' => [
                'id' => $upiId,
                'name' => $upiName,
                'upiId' => $upiId,
                'upiName' => $upiName,
            ],
            'razorpay' => [
                'enabled' => $razorpayEnabled,
                'isConfigured' => !empty($razorpayKeyId) && !empty($razorpayKeySecret),
                'keyId' => $razorpayKeyId ?: null,
            ]
        ]);
    }

    public function confirmUpiLikePurchase(Request $request)
    {
        $user = $request->user();

        $utrRaw = $request->utr ?: $request->utrNumber;
        if (!$utrRaw || strlen(trim($utrRaw)) < 4) {
            return response()->json(['message' => 'Please enter a valid UPI Reference / UTR Number'], 400);
        }

        $packageId = $request->packageId;
        if (!$packageId) {
            return response()->json(['message' => 'Package ID is required'], 400);
        }

        $settings = SystemSetting::first();
        $upiId = (!empty($settings?->upi_id) && $settings->upi_id !== 'stagelink@upi')
            ? $settings->upi_id
            : (env('ADMIN_UPI_ID') ?: ($settings?->upi_id ?? 'stagelink@upi'));

        $packagesList = $settings && !empty($settings->like_packages) ? $settings->like_packages : [
            ['id' => 'pack_15', 'name' => 'Quick Sparks', 'likes' => 15, 'durationDays' => 7, 'price' => 49],
            ['id' => 'pack_35', 'name' => 'Popular Boost', 'likes' => 35, 'durationDays' => 14, 'price' => 99],
            ['id' => 'pack_60', 'name' => 'VIP Explorer', 'likes' => 60, 'durationDays' => 30, 'price' => 199],
        ];

        $pkg = collect($packagesList)->firstWhere('id', $packageId) ?: ($packagesList[0] ?? null);
        if (!$pkg) {
            return response()->json(['message' => 'Invalid package selected'], 400);
        }

        $pkgLikes = (int)($pkg['likes'] ?? 15);
        $pkgDays = (int)($pkg['durationDays'] ?? $pkg['days'] ?? 7);
        $pkgPrice = (float)($pkg['price'] ?? $request->amount ?? 49.00);
        $pkgName = $pkg['name'] ?? 'Likes Boost';

        // Sanitize UTR number
        $cleanUtr = strtoupper(trim(preg_replace('/[^A-Za-z0-9]/', '', $utrRaw)));
        if (!preg_match('/^[0-9]{12}$/', $cleanUtr)) {
            return response()->json(['message' => 'UPI Reference / UTR Number must be exactly 12 numeric digits (e.g. 429812345678).'], 400);
        }

        // Reject obvious fake repetitive/sequential numbers
        if (preg_match('/^(\d)\1{11}$/', $cleanUtr) || in_array($cleanUtr, ['123456789012', '012345678901', '987654321098', '000000000000'])) {
            return response()->json(['message' => 'Invalid UTR format. Please provide the authentic 12-digit transaction number from your banking receipt.'], 400);
        }

        // Prevent duplicate UTR submission
        $existing = LikePurchase::where('utr_number', $cleanUtr)->first();
        if ($existing) {
            return response()->json([
                'message' => 'This UPI Reference / UTR Number has already been submitted or redeemed.'
            ], 400);
        }

        // Create the active purchase record
        $purchase = LikePurchase::create([
            'user_id' => $user->id,
            'package_id' => $pkg['id'] ?? $packageId,
            'package_name' => $pkgName,
            'likes_awarded' => $pkgLikes,
            'duration_days' => $pkgDays,
            'amount_inr' => $pkgPrice,
            'upi_id_paid_to' => $upiId,
            'utr_number' => $cleanUtr,
            'status' => 'active',
            'expires_at' => now()->addDays($pkgDays)->endOfDay(),
        ]);

        $newStats = $this->calculateStats($user->id);

        return response()->json([
            'success' => true,
            'message' => "Payment confirmed! You've received +{$pkgLikes} extra likes every day for {$pkgDays} days!",
            'stats' => $newStats,
            'purchase' => $purchase,
        ], 201);
    }

    public function createRazorpayOrder(Request $request)
    {
        $user = $request->user();
        $packageId = $request->packageId;

        if (!$packageId) {
            return response()->json(['message' => 'Package ID is required'], 400);
        }

        $settings = SystemSetting::first();
        $razorpayKeyId = $settings?->razorpay_key_id ?: env('RAZORPAY_KEY_ID');
        $razorpayKeySecret = $settings?->razorpay_key_secret ?: env('RAZORPAY_KEY_SECRET');

        if (empty($razorpayKeyId) || empty($razorpayKeySecret)) {
            return response()->json([
                'message' => 'Razorpay credentials are not configured yet. Please configure RAZORPAY_KEY_ID and RAZORPAY_KEY_SECRET in Admin Settings or .env',
                'configured' => false
            ], 422);
        }

        $packagesList = $settings && !empty($settings->like_packages) ? $settings->like_packages : [
            ['id' => 'pack_15', 'name' => 'Quick Sparks', 'likes' => 15, 'durationDays' => 7, 'price' => 49],
            ['id' => 'pack_35', 'name' => 'Popular Boost', 'likes' => 35, 'durationDays' => 14, 'price' => 99],
            ['id' => 'pack_60', 'name' => 'VIP Explorer', 'likes' => 60, 'durationDays' => 30, 'price' => 199],
        ];

        $pkg = collect($packagesList)->firstWhere('id', $packageId) ?: ($packagesList[0] ?? null);
        if (!$pkg) {
            return response()->json(['message' => 'Invalid package selected'], 400);
        }

        $amountInPaise = (int)(round((float)($pkg['price'] ?? 49.00) * 100));
        $receipt = 'lp_' . $user->id . '_' . substr(uniqid(), -6);

        try {
            $httpClient = Http::withBasicAuth($razorpayKeyId, $razorpayKeySecret)->timeout(15);
            if (app()->environment('local') || env('APP_DEBUG', false)) {
                $httpClient = $httpClient->withoutVerifying();
            }

            $response = $httpClient->post('https://api.razorpay.com/v1/orders', [
                    'amount' => $amountInPaise,
                    'currency' => 'INR',
                    'receipt' => $receipt,
                    'notes' => [
                        'user_id' => (string)$user->id,
                        'user_email' => (string)($user->email ?? ''),
                        'package_id' => (string)($pkg['id'] ?? $packageId),
                        'package_name' => (string)($pkg['name'] ?? 'Likes Boost'),
                        'likes' => (string)($pkg['likes'] ?? 15),
                        'duration_days' => (string)($pkg['durationDays'] ?? 7),
                    ]
                ]);

            if ($response->failed()) {
                $err = $response->json();
                $errMsg = $err['error']['description'] ?? 'Failed to create Razorpay order with bank gateway';
                return response()->json(['message' => $errMsg], 400);
            }

            $orderData = $response->json();

            return response()->json([
                'success' => true,
                'orderId' => $orderData['id'],
                'amount' => $orderData['amount'],
                'currency' => $orderData['currency'],
                'keyId' => $razorpayKeyId,
                'package' => $pkg,
                'prefill' => [
                    'name' => $user->name ?? '',
                    'email' => $user->email ?? '',
                    'contact' => $user->phone ?? ''
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Payment gateway error: ' . $e->getMessage()], 500);
        }
    }

    public function verifyRazorpayPayment(Request $request)
    {
        $user = $request->user();
        $orderId = $request->razorpay_order_id;
        $paymentId = $request->razorpay_payment_id;
        $signature = $request->razorpay_signature;
        $packageId = $request->packageId;

        if (!$orderId || !$paymentId || !$signature) {
            return response()->json(['message' => 'Missing Razorpay payment verification details'], 400);
        }

        $settings = SystemSetting::first();
        $razorpayKeySecret = $settings?->razorpay_key_secret ?: env('RAZORPAY_KEY_SECRET');

        if (empty($razorpayKeySecret)) {
            return response()->json(['message' => 'Razorpay secret key not configured on server'], 500);
        }

        // Cryptographic HMAC-SHA256 verification
        $expectedSignature = hash_hmac('sha256', $orderId . '|' . $paymentId, $razorpayKeySecret);

        if (!hash_equals($expectedSignature, $signature)) {
            return response()->json([
                'message' => 'Payment signature verification failed. Untrusted or tampered transaction.'
            ], 400);
        }

        // Prevent duplicate redemption
        $existing = LikePurchase::where('razorpay_payment_id', $paymentId)
            ->orWhere('utr_number', $paymentId)
            ->first();

        if ($existing) {
            return response()->json([
                'message' => 'This payment transaction has already been processed.'
            ], 400);
        }

        $packagesList = $settings && !empty($settings->like_packages) ? $settings->like_packages : [
            ['id' => 'pack_15', 'name' => 'Quick Sparks', 'likes' => 15, 'durationDays' => 7, 'price' => 49],
            ['id' => 'pack_35', 'name' => 'Popular Boost', 'likes' => 35, 'durationDays' => 14, 'price' => 99],
            ['id' => 'pack_60', 'name' => 'VIP Explorer', 'likes' => 60, 'durationDays' => 30, 'price' => 199],
        ];

        $pkg = collect($packagesList)->firstWhere('id', $packageId) ?: ($packagesList[0] ?? null);
        $pkgLikes = (int)($pkg['likes'] ?? 15);
        $pkgDays = (int)($pkg['durationDays'] ?? $pkg['days'] ?? 7);
        $pkgPrice = (float)($pkg['price'] ?? 49.00);
        $pkgName = $pkg['name'] ?? 'Likes Boost';

        // Create verified active purchase record
        $purchase = LikePurchase::create([
            'user_id' => $user->id,
            'package_id' => $pkg['id'] ?? $packageId,
            'package_name' => $pkgName,
            'likes_awarded' => $pkgLikes,
            'duration_days' => $pkgDays,
            'amount_inr' => $pkgPrice,
            'upi_id_paid_to' => 'razorpay',
            'utr_number' => $paymentId,
            'payment_method' => 'razorpay',
            'razorpay_order_id' => $orderId,
            'razorpay_payment_id' => $paymentId,
            'razorpay_signature' => $signature,
            'status' => 'active',
            'expires_at' => now()->addDays($pkgDays)->endOfDay(),
        ]);

        $newStats = $this->calculateStats($user->id);

        return response()->json([
            'success' => true,
            'message' => "Payment verified via Razorpay! You've received +{$pkgLikes} extra likes every day for {$pkgDays} days!",
            'stats' => $newStats,
            'purchase' => $purchase,
        ], 200);
    }
}
