<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Performer;
use App\Models\Restaurant;
use App\Models\Event;
use App\Models\Booking;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function selectRole(Request $request)
    {
        $request->validate(['role' => 'required|in:customer,restaurant,performer']);
        $user = $request->user();

        if ($user->role && $user->role !== $request->role) {
            return response()->json(['message' => 'Role already assigned'], 400);
        }

        $user->role = $request->role;
        $user->save();

        return response()->json([
            '_id' => (string)$user->id,
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'profileCompleted' => (bool)$user->profile_completed,
        ]);
    }

    public function createProfile(Request $request)
    {
        $user = $request->user();

        if (!$user->role) {
            return response()->json(['message' => 'Please select a role first'], 400);
        }

        if ($user->profile_completed) {
            return response()->json(['message' => 'Profile already completed', 'role' => $user->role]);
        }

        if ($user->role === 'restaurant') {
            Restaurant::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'restaurant_name' => $request->restaurantName ?? $user->name,
                    'address' => $request->address ?? 'Not specified',
                    'stage_available' => (bool)$request->stageAvailable,
                    'cuisine' => $request->cuisine ?? [],
                ]
            );
        } elseif ($user->role === 'performer') {
            Performer::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'display_name' => $request->displayName ?? $user->name,
                    'category' => $request->category ?? 'Live Music',
                    'city' => $request->city ?? ($user->city ?? 'Not specified'),
                    'skills' => $request->skills ?? [],
                ]
            );
        }

        if ($request->filled('city')) {
            $user->city = $request->city;
        }
        if ($request->filled('state')) {
            $user->state = $request->state;
        }
        $user->profile_completed = true;
        $user->save();

        return response()->json([
            'message' => 'Profile created successfully',
            'role' => $user->role
        ], 201);
    }

    public function getCustomerDashboard(Request $request)
    {
        $user = $request->user();
        $savedEventsCount = $user->savedEvents()->count();

        $bookings = Booking::with('event')
            ->where('customer_id', $user->id)
            ->where('booking_status', 'confirmed')
            ->get();

        $now = now();
        $upcomingReservations = 0;
        $eventsAttended = 0;

        foreach ($bookings as $b) {
            if ($b->event) {
                if ($b->event->date >= $now->toDateString()) {
                    $upcomingReservations++;
                } else {
                    $eventsAttended++;
                }
            }
        }

        $trendingEvents = Event::where('status', 'upcoming')
            ->with(['restaurant:id,restaurant_name', 'performer:id,display_name'])
            ->orderBy('interested_count', 'desc')
            ->orderBy('date', 'asc')
            ->limit(3)
            ->get();

        return response()->json([
            'upcomingReservations' => $upcomingReservations,
            'savedEvents' => $savedEventsCount,
            'eventsAttended' => $eventsAttended,
            'trendingEvents' => $trendingEvents
        ]);
    }

    public function getPerformerPortfolio(Request $request)
    {
        $performer = Performer::where('user_id', $request->user()->id)->first();
        if (!$performer) {
            return response()->json(['message' => 'Performer profile not found'], 404);
        }
        return response()->json(['performer' => $performer]);
    }

    public function updatePerformerPortfolio(Request $request)
    {
        $performer = Performer::where('user_id', $request->user()->id)->first();
        if (!$performer) {
            return response()->json(['message' => 'Performer profile not found'], 404);
        }

        if ($request->has('profilePicture')) $performer->profile_picture = $request->profilePicture;
        if ($request->has('bio')) $performer->bio = $request->bio;
        if ($request->has('totalGigs')) $performer->total_gigs = (int)$request->totalGigs;
        if ($request->has('lastPerformed')) $performer->last_performed = $request->lastPerformed;
        if ($request->has('ticketsSold')) $performer->tickets_sold = (int)$request->ticketsSold;

        if ($request->has('instagram') || $request->has('youtube')) {
            $links = $performer->social_links ?? [];
            if ($request->has('instagram')) $links['instagram'] = $request->instagram;
            if ($request->has('youtube')) $links['youtube'] = $request->youtube;
            $performer->social_links = $links;
        }

        $performer->save();

        return response()->json(['message' => 'Portfolio updated successfully', 'performer' => $performer]);
    }

    public function getMyProfile(Request $request)
    {
        $user = $request->user();

        if ($user->role === 'restaurant') {
            $restaurant = Restaurant::with('user:id,name,email,phone,city,state')->where('user_id', $user->id)->first();
            if (!$restaurant) return response()->json((object)[]);

            $data = $restaurant->toArray();
            $data['city'] = $restaurant->city ?? $user->city;
            $data['state'] = $restaurant->state ?? $user->state;
            $data['restaurantName'] = $restaurant->restaurant_name;
            $data['contactDetails'] = $restaurant->contact_details;
            $data['coverImage'] = $restaurant->cover_image;
            $data['stageAvailable'] = $restaurant->stage_available;
            $data['advanceBookingEnabled'] = $restaurant->advance_booking_enabled;
            $data['upiId'] = $restaurant->upi_id;
            $data['accountHolderName'] = $restaurant->account_holder_name;
            $data['advanceAmount'] = $restaurant->advance_amount;
            $data['advancePercentage'] = $restaurant->advance_percentage;
            $data['paymentInstructions'] = $restaurant->payment_instructions;

            return response()->json($data);
        } elseif ($user->role === 'performer') {
            $performer = Performer::with('user:id,name,phone,email,city,state')->where('user_id', $user->id)->first();
            if (!$performer) return response()->json((object)[]);

            $pastEvents = Event::where('performer_id', $performer->id)
                ->where(function($q) {
                    $q->where('date', '<', now()->toDateString())
                      ->orWhere('status', 'completed');
                })
                ->with('restaurant:id,restaurant_name')
                ->orderBy('date', 'desc')
                ->get();

            $totalGigs = $pastEvents->count();
            $lastEvent = $pastEvents->first();
            $lastPerformed = $lastEvent?->restaurant?->restaurant_name;

            $data = $performer->toArray();
            $data['city'] = $performer->city ?? $user->city;
            $data['state'] = $performer->state ?? $user->state;
            $data['displayName'] = $performer->display_name;
            $data['profilePicture'] = $performer->profile_picture;
            $data['totalGigs'] = $performer->total_gigs ?? $totalGigs;
            $data['ticketsSold'] = $performer->tickets_sold ?? 0;
            $data['lastPerformed'] = $performer->last_performed ?? $lastPerformed;
            $data['socialLinks'] = $performer->social_links;

            return response()->json($data);
        } else {
            return response()->json($user);
        }
    }

    public function updateMyProfile(Request $request)
    {
        $user = $request->user();

        if ($user->role === 'restaurant') {
            $restaurant = Restaurant::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'restaurant_name' => $request->restaurantName ?? ($request->restaurant_name ?? $user->name),
                    'address' => $request->address ?? 'Not specified',
                ]
            );

            if ($request->has('restaurantName') || $request->has('restaurant_name')) {
                $restaurant->restaurant_name = $request->restaurantName ?? $request->restaurant_name;
            }
            if ($request->has('description')) {
                $restaurant->description = $request->description;
                if (is_string($request->description)) {
                    $cuisines = array_filter(array_map('trim', explode(',', $request->description)));
                    if (!empty($cuisines)) {
                        $restaurant->cuisine = array_values($cuisines);
                    }
                }
            }
            if ($request->has('cuisine')) {
                $restaurant->cuisine = is_array($request->cuisine) 
                    ? $request->cuisine 
                    : array_filter(array_map('trim', explode(',', $request->cuisine)));
            }
            if ($request->has('address')) $restaurant->address = $request->address;
            if ($request->has('logo')) $restaurant->logo = $request->logo;
            if ($request->has('coverImage') || $request->has('cover_image')) {
                $restaurant->cover_image = $request->coverImage ?? $request->cover_image;
            }
            if ($request->has('contactDetails') || $request->has('contact_details')) {
                $restaurant->contact_details = $request->contactDetails ?? $request->contact_details;
            }
            if ($request->has('capacity')) $restaurant->capacity = $request->capacity;
            if ($request->has('budget')) $restaurant->budget = $request->budget;
            if ($request->has('timing')) $restaurant->timing = $request->timing;
            if ($request->has('stageAvailable') || $request->has('stage_available')) {
                $restaurant->stage_available = (bool)($request->stageAvailable ?? $request->stage_available);
            }
            if ($request->has('advanceBookingEnabled') || $request->has('advance_booking_enabled')) {
                $restaurant->advance_booking_enabled = (bool)($request->advanceBookingEnabled ?? $request->advance_booking_enabled);
            }
            if ($request->has('upiId') || $request->has('upi_id')) {
                $restaurant->upi_id = $request->upiId ?? $request->upi_id;
            }
            if ($request->has('accountHolderName') || $request->has('account_holder_name')) {
                $restaurant->account_holder_name = $request->accountHolderName ?? $request->account_holder_name;
            }
            if ($request->has('upiQrImage') || $request->has('upi_qr_image')) {
                $restaurant->upi_qr_image = $request->upiQrImage ?? $request->upi_qr_image;
            }
            if ($request->has('advancePaymentType') || $request->has('advance_payment_type')) {
                $restaurant->advance_payment_type = $request->advancePaymentType ?? $request->advance_payment_type;
            }
            if ($request->has('advanceAmount') || $request->has('advance_amount')) {
                $restaurant->advance_amount = $request->advanceAmount ?? $request->advance_amount;
            }
            if ($request->has('advancePercentage') || $request->has('advance_percentage')) {
                $restaurant->advance_percentage = $request->advancePercentage ?? $request->advance_percentage;
            }
            if ($request->has('paymentInstructions') || $request->has('payment_instructions')) {
                $restaurant->payment_instructions = $request->paymentInstructions ?? $request->payment_instructions;
            }
            if ($request->has('locationLat') || $request->has('location_lat')) {
                $restaurant->location_lat = $request->locationLat ?? $request->location_lat;
            }
            if ($request->has('locationLng') || $request->has('location_lng')) {
                $restaurant->location_lng = $request->locationLng ?? $request->location_lng;
            }

            if ($request->has('city')) {
                $restaurant->city = $request->city;
                $user->city = $request->city;
            }
            if ($request->has('state')) {
                $restaurant->state = $request->state;
                $user->state = $request->state;
            }
            if ($request->filled('phone')) $user->phone = $request->phone;
            if ($request->filled('contactDetails') && empty($user->phone)) $user->phone = $request->contactDetails;
            if ($request->filled('restaurantName')) $user->name = $request->restaurantName;
            $user->profile_completed = true;
            $user->save();

            $restaurant->load('user:id,name,email,phone,city,state');
            $data = $restaurant->toArray();
            $data['city'] = $restaurant->city ?? $user->city;
            $data['state'] = $restaurant->state ?? $user->state;
            $data['restaurantName'] = $restaurant->restaurant_name;
            $data['contactDetails'] = $restaurant->contact_details;
            $data['coverImage'] = $restaurant->cover_image;
            $data['stageAvailable'] = $restaurant->stage_available;
            $data['advanceBookingEnabled'] = $restaurant->advance_booking_enabled;
            $data['upiId'] = $restaurant->upi_id;
            $data['accountHolderName'] = $restaurant->account_holder_name;
            $data['advanceAmount'] = $restaurant->advance_amount;
            $data['advancePercentage'] = $restaurant->advance_percentage;
            $data['paymentInstructions'] = $restaurant->payment_instructions;

            return response()->json($data);
        } elseif ($user->role === 'performer') {
            $performer = Performer::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'display_name' => $request->displayName ?? ($request->display_name ?? $user->name),
                    'category' => $request->category ?? 'Live Music',
                    'city' => $request->city ?? ($user->city ?? 'Not specified'),
                    'state' => $request->state ?? ($user->state ?? null),
                ]
            );

            if ($request->has('displayName') || $request->has('display_name')) {
                $performer->display_name = $request->displayName ?? $request->display_name;
            }
            if ($request->has('profilePicture') || $request->has('profile_picture')) {
                $performer->profile_picture = $request->profilePicture ?? $request->profile_picture;
            }
            if ($request->has('bio')) $performer->bio = $request->bio;
            if ($request->has('category')) $performer->category = $request->category;
            if ($request->has('skills')) {
                $performer->skills = is_array($request->skills) ? $request->skills : array_filter(array_map('trim', explode(',', $request->skills)));
            }
            if ($request->has('genres')) {
                $performer->genres = is_array($request->genres) ? $request->genres : array_filter(array_map('trim', explode(',', $request->genres)));
            }
            if ($request->has('languages')) {
                $performer->languages = is_array($request->languages) ? $request->languages : array_filter(array_map('trim', explode(',', $request->languages)));
            }
            if ($request->has('experience')) $performer->experience = $request->experience;
            if ($request->has('pricing')) $performer->pricing = $request->pricing;
            if ($request->has('availability')) $performer->availability = $request->availability;
            if ($request->has('portfolioVideos') || $request->has('portfolio_videos')) {
                $performer->portfolio_videos = $request->portfolioVideos ?? $request->portfolio_videos;
            }
            if ($request->has('images')) $performer->images = $request->images;
            if ($request->has('socialLinks') || $request->has('social_links')) {
                $links = $request->socialLinks ?? $request->social_links;
                $performer->social_links = array_merge($performer->social_links ?? [], is_array($links) ? $links : []);
            }
            if ($request->has('totalGigs') || $request->has('total_gigs')) {
                $performer->total_gigs = (int)($request->totalGigs ?? $request->total_gigs);
            }
            if ($request->has('ticketsSold') || $request->has('tickets_sold')) {
                $performer->tickets_sold = (int)($request->ticketsSold ?? $request->tickets_sold);
            }
            if ($request->has('lastPerformed') || $request->has('last_performed')) {
                $performer->last_performed = $request->lastPerformed ?? $request->last_performed;
            }
            if ($request->has('city')) {
                $performer->city = $request->city;
                $user->city = $request->city;
            }
            if ($request->has('state')) {
                $performer->state = $request->state;
                $user->state = $request->state;
            }
            if ($request->has('locationLat') || $request->has('location_lat')) {
                $performer->location_lat = $request->locationLat ?? $request->location_lat;
            }
            if ($request->has('locationLng') || $request->has('location_lng')) {
                $performer->location_lng = $request->locationLng ?? $request->location_lng;
            }

            $performer->save();

            if ($request->filled('phone')) $user->phone = $request->phone;
            if ($request->filled('displayName')) $user->name = $request->displayName;
            $user->profile_completed = true;
            $user->save();

            $performer->load('user:id,name,email,phone,city,state');
            $data = $performer->toArray();
            $data['city'] = $performer->city ?? $user->city;
            $data['state'] = $performer->state ?? $user->state;
            $data['displayName'] = $performer->display_name;
            $data['profilePicture'] = $performer->profile_picture;
            $data['totalGigs'] = $performer->total_gigs;
            $data['ticketsSold'] = $performer->tickets_sold;
            $data['lastPerformed'] = $performer->last_performed;
            $data['socialLinks'] = $performer->social_links;

            return response()->json($data);
        } else {
            if ($request->has('interests')) $user->interests = $request->interests;
            if ($request->has('lookingFor') || $request->has('looking_for')) {
                $user->looking_for = $request->lookingFor ?? $request->looking_for;
            }
            if ($request->has('city')) $user->city = $request->city;
            if ($request->has('state')) $user->state = $request->state;
            if ($request->has('name')) $user->name = $request->name;
            if ($request->has('phone')) $user->phone = $request->phone;
            if ($request->has('gender')) $user->gender = $request->gender;
            if ($request->has('privacySettings.visibility')) {
                $user->privacy_visibility = $request->input('privacySettings.visibility');
            } elseif ($request->has('privacy_visibility')) {
                $user->privacy_visibility = $request->privacy_visibility;
            }

            $user->save();
            return response()->json($user);
        }
    }
}
