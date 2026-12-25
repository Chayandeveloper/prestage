<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\GigController;
use App\Http\Controllers\Api\EventController;
use App\Http\Controllers\Api\ApplicationController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\ReviewController;
use App\Http\Controllers\Api\ChatController;
use App\Http\Controllers\Api\DiscoveryController;
use App\Http\Controllers\Api\EngagementController;
use App\Http\Controllers\Api\ConnectionController;
use App\Http\Controllers\Api\MeetupController;
use App\Http\Controllers\Api\TableController;
use App\Http\Controllers\Api\ReservationController;
use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AdminPlanController;
use App\Http\Controllers\Api\AdController;
use App\Http\Controllers\Api\PlanController;

// Health Check & Unauthenticated Fallback
Route::get('/health', function () {
    return response()->json(['status' => 'ok', 'message' => 'StageLink Laravel API is running', 'timestamp' => now()->toIso8601String()]);
});
Route::get('/login', function () {
    return response()->json(['message' => 'Unauthenticated.'], 401);
})->name('login');

// Authentication
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/verify-email', [AuthController::class, 'verifyEmail']);
    Route::post('/resend-otp', [AuthController::class, 'resendOtp']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('/reset-password', [AuthController::class, 'resetPassword']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/fcm-token', [AuthController::class, 'saveFcmToken']);
        Route::delete('/fcm-token', [AuthController::class, 'removeFcmToken']);
        Route::post('/test-push', [AuthController::class, 'testPushNotification']);
    });
});

// Public Events & Gigs
Route::get('/gigs', [GigController::class, 'getGigs']);
Route::get('/gigs/{id}', [GigController::class, 'getGigById']);

Route::get('/events', [EventController::class, 'getEvents']);
Route::get('/events/{id}', [EventController::class, 'getEventById']);

// Public Reviews & Ads
Route::get('/reviews/{revieweeId}', [ReviewController::class, 'getReviews']);
Route::get('/ads/active', [AdController::class, 'getActiveAd']);

// Table Availability & Booking (Disabled)
// Route::get('/tables/restaurant/{restaurantId}', [TableController::class, 'getTablesByRestaurant']);
// Route::get('/reservations/restaurant/{restaurantId}', [ReservationController::class, 'getReservationsByRestaurant']);
// Route::get('/reservations/event/{eventId}/attendees', [ReservationController::class, 'getAttendeesByEvent']);

// Protected Routes (auth:sanctum)
Route::middleware('auth:sanctum')->group(function () {
    // Profile
    Route::prefix('profile')->group(function () {
        Route::post('/role', [ProfileController::class, 'selectRole']);
        Route::post('/create', [ProfileController::class, 'createProfile']);
        Route::get('/customer/dashboard', [ProfileController::class, 'getCustomerDashboard']);
        Route::get('/performer/portfolio', [ProfileController::class, 'getPerformerPortfolio']);
        Route::put('/performer/portfolio', [ProfileController::class, 'updatePerformerPortfolio']);
        Route::get('/me', [ProfileController::class, 'getMyProfile']);
        Route::put('/update', [ProfileController::class, 'updateMyProfile']);
    });

    // Gigs & Events
    Route::post('/gigs', [GigController::class, 'createGig']);
    Route::post('/events', [EventController::class, 'createEvent']);
    Route::put('/events/{id}', [EventController::class, 'updateEvent']);
    Route::get('/events/saved/me', [EventController::class, 'getSavedEvents']);
    Route::post('/events/{id}/save', [EventController::class, 'saveEvent']);
    Route::delete('/events/{id}/save', [EventController::class, 'unsaveEvent']);

    // Applications
    Route::prefix('applications')->group(function () {
        Route::post('/gig/{gigId}', [ApplicationController::class, 'applyForGig']);
        Route::post('/direct', [ApplicationController::class, 'createDirectRequest']);
        Route::get('/gig/{gigId}', [ApplicationController::class, 'getGigApplications']);
        Route::get('/performer', [ApplicationController::class, 'getPerformerApplications']);
        Route::get('/venue', [ApplicationController::class, 'getVenueApplications']);
        Route::put('/{applicationId}/status', [ApplicationController::class, 'updateApplicationStatus']);
    });

    // Bookings
    Route::prefix('bookings')->group(function () {
        Route::post('/', [BookingController::class, 'createBooking']);
        Route::get('/', [BookingController::class, 'getUserBookings']);
        Route::get('/{id}', [BookingController::class, 'getBookingById']);
    });

    // Tables & Reservations (Disabled)
    Route::any('/tables/{any?}', fn () => response()->json(['message' => 'Table listing feature is currently disabled.'], 403))->where('any', '.*');
    Route::any('/reservations/{any?}', fn () => response()->json(['message' => 'Table booking feature is currently disabled.'], 403))->where('any', '.*');

    // Reviews
    Route::post('/reviews', [ReviewController::class, 'createReview']);

    // Discovery
    Route::prefix('discovery')->group(function () {
        Route::get('/venues', [DiscoveryController::class, 'getVenuesByCity']);
        Route::get('/performers', [DiscoveryController::class, 'getPerformersByCity']);
    });

    // Engagement & Gamification
    Route::prefix('engagement')->group(function () {
        Route::get('/dashboard', [EngagementController::class, 'getDashboard']);
        Route::post('/missions/{missionId}/complete', [EngagementController::class, 'completeMission']);
        Route::get('/nearby', [EngagementController::class, 'getNearbyPeople']);
    });

    // Connections & Matching
    Route::prefix('connections')->group(function () {
        Route::post('/request', [ConnectionController::class, 'sendRequest']);
        Route::post('/accept', [ConnectionController::class, 'acceptRequest']);
        Route::post('/reject', [ConnectionController::class, 'rejectRequest']);
        Route::get('/pending', [ConnectionController::class, 'getPending']);
        Route::get('/sent', [ConnectionController::class, 'getSent']);
        Route::post('/requests/{id}/view', [ConnectionController::class, 'markAsViewed']);
        Route::post('/view/{requesterId}', [ConnectionController::class, 'markUserViewed']);
        Route::get('/swipe-stats', [ConnectionController::class, 'getSwipeStats']);
        Route::post('/swipe', [ConnectionController::class, 'swipeAccount']);
        Route::post('/restaurant/generate-code', [ConnectionController::class, 'generateRestaurantLikeCode']);
        Route::get('/restaurant/codes', [ConnectionController::class, 'getRestaurantLikeCodes']);
        Route::post('/redeem-code', [ConnectionController::class, 'redeemCustomerLikeCode']);
        Route::get('/like-packages', [ConnectionController::class, 'getLikePackages']);
        Route::post('/buy-likes/upi-confirm', [ConnectionController::class, 'confirmUpiLikePurchase']);
        Route::post('/razorpay/create-order', [ConnectionController::class, 'createRazorpayOrder']);
        Route::post('/razorpay/verify-payment', [ConnectionController::class, 'verifyRazorpayPayment']);
        Route::get('/', [ConnectionController::class, 'getConnections']);
    });

    // Meetups
    Route::prefix('meetups')->group(function () {
        Route::post('/', [MeetupController::class, 'propose']);
        Route::get('/', [MeetupController::class, 'getMeetups']);
        Route::post('/{meetupId}/confirm', [MeetupController::class, 'confirm']);
        Route::post('/{meetupId}/qr/generate', [MeetupController::class, 'generateQR']);
        Route::post('/{meetupId}/qr/scan', [MeetupController::class, 'scanQR']);
        Route::post('/{meetupId}/qr/confirm', [MeetupController::class, 'confirmQR']);
    });

    // Chat
    Route::prefix('chat')->group(function () {
        Route::get('/conversations', [ChatController::class, 'getConversations']);
        Route::post('/conversations', [ChatController::class, 'createDirectConversation']);
        Route::get('/conversations/{id}/messages', [ChatController::class, 'getMessages']);
        Route::post('/conversations/{id}/messages', [ChatController::class, 'sendMessageToConversation']);
        Route::match(['patch', 'post'], '/conversations/{id}/read', [ChatController::class, 'markMessagesAsRead']);
        Route::post('/send', [ChatController::class, 'sendMessage']);
        Route::get('/contacts', [ChatController::class, 'getContacts']);
        Route::get('/{userId}', [ChatController::class, 'getDirectMessagesWithUser']);
    });

    // Admin
    Route::prefix('admin')->group(function () {
        Route::get('/users', [AdminController::class, 'getUsers']);
        Route::get('/users/{id}', [AdminController::class, 'getUserById']);
        Route::get('/users/{id}/details', [AdminController::class, 'getUserDetails']);
        Route::post('/users/{id}/adjust-likes', [AdminController::class, 'adjustUserLikes']);
        Route::put('/users/{id}', [AdminController::class, 'updateUser']);
        Route::delete('/users/{id}', [AdminController::class, 'deleteUser']);
        Route::get('/stats', [AdminController::class, 'getStats']);
        Route::get('/settings', [AdminController::class, 'getAdminSettings']);
        Route::put('/settings', [AdminController::class, 'updateAdminSettings']);
        Route::get('/like-purchases', [AdminController::class, 'getLikePurchases']);
        Route::post('/like-purchases/{id}/revoke', [AdminController::class, 'revokeLikePurchase']);
    });

    // Customer Social Plans ("Who's Going Out?")
    Route::prefix('plans')->group(function () {
        // Static routes BEFORE dynamic {id}
        Route::get('/', [PlanController::class, 'index']);
        Route::post('/', [PlanController::class, 'store']);
        Route::get('/my-plans', [PlanController::class, 'myPlans']);
        Route::get('/my-requests', [PlanController::class, 'myRequests']);
        Route::get('/joined', [PlanController::class, 'joined']);
        Route::get('/events/options', [PlanController::class, 'linkableEvents']);
        Route::post('/block/{userId}', [PlanController::class, 'blockUser']);

        // Dynamic plan routes
        Route::get('/{id}', [PlanController::class, 'show']);
        Route::patch('/{id}', [PlanController::class, 'update']);
        Route::post('/{id}/cancel', [PlanController::class, 'cancel']);
        Route::post('/{id}/complete', [PlanController::class, 'complete']);
        Route::post('/{id}/reconfirm', [PlanController::class, 'reconfirm']);
        Route::post('/{id}/leave', [PlanController::class, 'leave']);
        Route::post('/{id}/attendance', [PlanController::class, 'confirmAttendance']);
        Route::post('/{id}/connect', [PlanController::class, 'connectParticipant']);
        Route::post('/{id}/report', [PlanController::class, 'report']);

        // Plan join requests
        Route::post('/{id}/requests', [PlanController::class, 'requestToJoin']);
        Route::get('/{id}/requests', [PlanController::class, 'listRequests']);
        Route::post('/{id}/requests/{requestId}/accept', [PlanController::class, 'acceptRequest']);
        Route::post('/{id}/requests/{requestId}/decline', [PlanController::class, 'declineRequest']);
        Route::post('/{id}/requests/{requestId}/waitlist', [PlanController::class, 'waitlistRequest']);
        Route::post('/{id}/requests/{requestId}/withdraw', [PlanController::class, 'withdrawRequest']);

        // Plan-scoped text-only chat (reuses conversations & messages tables)
        Route::get('/{id}/messages', [PlanController::class, 'getPlanMessages']);
        Route::post('/{id}/messages', [PlanController::class, 'sendPlanMessage']);
    });

    // Admin Customer Plans Moderation
    Route::prefix('admin/plans')->group(function () {
        Route::get('/', [AdminPlanController::class, 'index']);
        Route::get('/reports', [AdminPlanController::class, 'reports']);
        Route::get('/logs', [AdminPlanController::class, 'logs']);
        Route::post('/{id}/moderate', [AdminPlanController::class, 'moderatePlan']);
        Route::post('/reports/{reportId}/resolve', [AdminPlanController::class, 'resolveReport']);
        Route::post('/users/{userId}/suspend-posting', [AdminPlanController::class, 'suspendPosting']);
    });

    // Ads Admin
    Route::prefix('ads')->group(function () {
        Route::get('/', [AdController::class, 'getAds']);
        Route::post('/', [AdController::class, 'createAd']);
        Route::put('/{id}', [AdController::class, 'updateAd']);
        Route::delete('/{id}', [AdController::class, 'deleteAd']);
    });
});
