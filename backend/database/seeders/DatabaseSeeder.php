<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Restaurant;
use App\Models\Performer;
use App\Models\Event;
use App\Models\Gig;
use App\Models\RestaurantTable;
use App\Models\Badge;
use App\Models\SystemSetting;
use App\Models\Ad;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $defaultPassword = Hash::make('password123');

        // ==========================================
        // 1. ADMIN USER
        // ==========================================
        $admin = User::updateOrCreate(
            ['email' => 'admin@stagelink.com'],
            [
                'name' => 'StageLink Admin',
                'password' => $defaultPassword,
                'role' => 'admin',
                'profile_completed' => true,
                'is_email_verified' => true,
                'city' => 'Guwahati',
            ]
        );

        // ==========================================
        // 2. RESTAURANTS / VENUES
        // ==========================================
        $restaurantsData = [
            [
                'email' => 'restaurant@stagelink.com',
                'name' => 'Blue Note Bistro & Lounge',
                'phone' => '9876500001',
                'city' => 'Guwahati',
                'address' => 'GS Road, Christian Basti, Guwahati',
                'cuisine' => ['Continental', 'Italian', 'Cocktails'],
                'capacity' => 120,
                'budget' => '$$$',
                'timing' => '5:00 PM - 1:00 AM',
                'upi_id' => 'bluenote@upi',
                'account_holder_name' => 'Blue Note Hospitality Pvt Ltd',
                'advance_amount' => 500,
                'payment_instructions' => 'Pay advance Rs 500 to confirm your VIP stage view table.',
                'logo' => 'https://images.unsplash.com/photo-1514933651103-005eec06c04b?w=300&q=80',
                'cover_image' => 'https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?w=1200&q=80',
                'tables' => [
                    ['number' => 'T-01', 'capacity' => 2, 'type' => 'VIP'],
                    ['number' => 'T-02', 'capacity' => 4, 'type' => 'VIP'],
                    ['number' => 'T-03', 'capacity' => 4, 'type' => 'Normal'],
                    ['number' => 'T-04', 'capacity' => 6, 'type' => 'Normal'],
                    ['number' => 'T-05', 'capacity' => 2, 'type' => 'Normal'],
                ]
            ],
            [
                'email' => 'restaurant1@stagelink.com',
                'name' => 'Skyline Rooftop Taproom',
                'phone' => '9876500011',
                'city' => 'Guwahati',
                'address' => 'Zoo Road, Tiniali, Guwahati',
                'cuisine' => ['Craft Beer', 'BBQ', 'Asian Fusion'],
                'capacity' => 180,
                'budget' => '$$',
                'timing' => '4:00 PM - 12:00 AM',
                'upi_id' => 'skyline@upi',
                'account_holder_name' => 'Skyline Breweries',
                'advance_amount' => 300,
                'payment_instructions' => 'Pay Rs 300 advance to reserve rooftop patio seating.',
                'logo' => 'https://images.unsplash.com/photo-1572116469696-31de0f17cc34?w=300&q=80',
                'cover_image' => 'https://images.unsplash.com/photo-1519671482749-fd09be7ccebf?w=1200&q=80',
                'tables' => [
                    ['number' => 'R-01', 'capacity' => 4, 'type' => 'VIP'],
                    ['number' => 'R-02', 'capacity' => 4, 'type' => 'VIP'],
                    ['number' => 'R-03', 'capacity' => 6, 'type' => 'Normal'],
                    ['number' => 'R-04', 'capacity' => 2, 'type' => 'Normal'],
                ]
            ],
            [
                'email' => 'restaurant2@stagelink.com',
                'name' => 'The Velvet Stage Comedy & Jazz',
                'phone' => '9876500012',
                'city' => 'Guwahati',
                'address' => 'Uzan Bazar, Riverside, Guwahati',
                'cuisine' => ['Finger Food', 'Mocktails', 'Desserts'],
                'capacity' => 90,
                'budget' => '$$',
                'timing' => '6:00 PM - 11:30 PM',
                'upi_id' => 'velvetstage@upi',
                'account_holder_name' => 'The Velvet Stage Arts Club',
                'advance_amount' => 200,
                'payment_instructions' => 'Rs 200 table cover charge credited to food bill.',
                'logo' => 'https://images.unsplash.com/photo-1585699324551-f6c309eedeca?w=300&q=80',
                'cover_image' => 'https://images.unsplash.com/photo-1470225620780-dba8ba36b745?w=1200&q=80',
                'tables' => [
                    ['number' => 'V-01', 'capacity' => 2, 'type' => 'VIP'],
                    ['number' => 'V-02', 'capacity' => 4, 'type' => 'VIP'],
                    ['number' => 'V-03', 'capacity' => 4, 'type' => 'Normal'],
                ]
            ],
        ];

        $restaurantModels = [];
        foreach ($restaurantsData as $rData) {
            $u = User::updateOrCreate(
                ['email' => $rData['email']],
                [
                    'name' => $rData['name'],
                    'password' => $defaultPassword,
                    'phone' => $rData['phone'],
                    'role' => 'restaurant',
                    'profile_completed' => true,
                    'is_email_verified' => true,
                    'city' => $rData['city'],
                ]
            );

            $rest = Restaurant::updateOrCreate(
                ['user_id' => $u->id],
                [
                    'restaurant_name' => $rData['name'],
                    'address' => $rData['address'],
                    'stage_available' => true,
                    'cuisine' => $rData['cuisine'],
                    'capacity' => $rData['capacity'],
                    'budget' => $rData['budget'],
                    'timing' => $rData['timing'],
                    'advance_booking_enabled' => true,
                    'upi_id' => $rData['upi_id'],
                    'account_holder_name' => $rData['account_holder_name'],
                    'advance_amount' => $rData['advance_amount'],
                    'advance_payment_type' => 'fixed',
                    'payment_instructions' => $rData['payment_instructions'],
                    'logo' => $rData['logo'],
                    'cover_image' => $rData['cover_image'],
                ]
            );

            foreach ($rData['tables'] as $tbl) {
                RestaurantTable::updateOrCreate(
                    ['restaurant_id' => $rest->id, 'table_number' => $tbl['number']],
                    [
                        'capacity' => $tbl['capacity'],
                        'table_type' => $tbl['type'],
                        'status' => 'Available',
                    ]
                );
            }

            $restaurantModels[] = $rest;
        }

        // ==========================================
        // 3. PERFORMERS
        // ==========================================
        $performersData = [
            [
                'email' => 'performer@stagelink.com',
                'name' => 'Rohan Sen',
                'phone' => '9876500002',
                'display_name' => 'Rohan Sen (Acoustic Soul)',
                'category' => 'Live Music',
                'city' => 'Guwahati',
                'bio' => 'Indie-folk singer-songwriter & guitarist with 5+ years performing across North-East venues.',
                'skills' => ['Acoustic Guitar', 'Vocals', 'Harmonica'],
                'genres' => ['Indie Folk', 'Acoustic Pop', 'Classic Rock'],
                'pricing' => '₹8,000 / set',
                'profile_picture' => 'https://images.unsplash.com/photo-1511671782779-c97d3d27a1d4?w=400&q=80',
                'total_gigs' => 18,
                'tickets_sold' => 520,
                'last_performed' => 'Blue Note Bistro & Lounge',
            ],
            [
                'email' => 'performer1@stagelink.com',
                'name' => 'Maya Lin',
                'phone' => '9876500021',
                'display_name' => 'Maya Lin (Stand-Up Comedy)',
                'category' => 'Stand-Up Comedy',
                'city' => 'Guwahati',
                'bio' => 'Award-winning comedian known for witty observational humor, corporate galas, and comedy club specials.',
                'skills' => ['Stand-Up', 'Crowd Work', 'Improv', 'Storytelling'],
                'genres' => ['Observational', 'Satire', 'Relatable Comedy'],
                'pricing' => '₹12,000 / show',
                'profile_picture' => 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=400&q=80',
                'total_gigs' => 24,
                'tickets_sold' => 840,
                'last_performed' => 'The Velvet Stage Comedy & Jazz',
            ],
            [
                'email' => 'performer2@stagelink.com',
                'name' => 'DJ Pulse',
                'phone' => '9876500022',
                'display_name' => 'DJ Pulse (Electronic & Deep House)',
                'category' => 'DJ',
                'city' => 'Guwahati',
                'bio' => 'High-energy electronic dance & deep house DJ spinning live sunset sets and weekend party grooves.',
                'skills' => ['Turntables', 'Live Mixing', 'Audio Production', 'Lighting Sync'],
                'genres' => ['Deep House', 'Afro Beats', 'Progressive EDM'],
                'pricing' => '₹15,000 / set',
                'profile_picture' => 'https://images.unsplash.com/photo-1508700115892-45ecd05ae2ad?w=400&q=80',
                'total_gigs' => 32,
                'tickets_sold' => 1200,
                'last_performed' => 'Skyline Rooftop Taproom',
            ],
            [
                'email' => 'performer3@stagelink.com',
                'name' => 'The Velvet Trio',
                'phone' => '9876500023',
                'display_name' => 'The Velvet Trio (Jazz & Neo-Soul)',
                'category' => 'Band',
                'city' => 'Guwahati',
                'bio' => 'Sensational three-piece jazz and neo-soul ensemble bringing timeless standards and modern interpretations to life.',
                'skills' => ['Saxophone', 'Double Bass', 'Keys & Vocals'],
                'genres' => ['Neo-Soul', 'Classic Jazz', 'Bossa Nova'],
                'pricing' => '₹22,000 / night',
                'profile_picture' => 'https://images.unsplash.com/photo-1525994886773-080587e161c2?w=400&q=80',
                'total_gigs' => 29,
                'tickets_sold' => 950,
                'last_performed' => 'Blue Note Bistro & Lounge',
            ],
        ];

        $performerModels = [];
        foreach ($performersData as $pData) {
            $u = User::updateOrCreate(
                ['email' => $pData['email']],
                [
                    'name' => $pData['name'],
                    'password' => $defaultPassword,
                    'phone' => $pData['phone'],
                    'role' => 'performer',
                    'profile_completed' => true,
                    'is_email_verified' => true,
                    'city' => $pData['city'],
                ]
            );

            $perf = Performer::updateOrCreate(
                ['user_id' => $u->id],
                [
                    'display_name' => $pData['display_name'],
                    'category' => $pData['category'],
                    'city' => $pData['city'],
                    'bio' => $pData['bio'],
                    'skills' => $pData['skills'],
                    'genres' => $pData['genres'],
                    'pricing' => $pData['pricing'],
                    'profile_picture' => $pData['profile_picture'],
                    'total_gigs' => $pData['total_gigs'],
                    'tickets_sold' => $pData['tickets_sold'],
                    'last_performed' => $pData['last_performed'],
                    'availability' => 'Available for gigs & events',
                ]
            );

            $performerModels[] = $perf;
        }

        // ==========================================
        // 4. CUSTOMERS / AUDIENCE
        // ==========================================
        $customersData = [
            [
                'email' => 'customer@stagelink.com',
                'name' => 'Rahul Varma',
                'phone' => '9876543200',
                'gender' => 'male',
                'city' => 'Guwahati',
                'interests' => ['Live Music', 'Acoustic', 'Cocktails', 'Craft Beer'],
            ],
            [
                'email' => 'customer1@stagelink.com',
                'name' => 'Aarav Sharma',
                'phone' => '9876543201',
                'gender' => 'male',
                'city' => 'Guwahati',
                'interests' => ['Live Music', 'Coffee', 'Food'],
            ],
            [
                'email' => 'customer2@stagelink.com',
                'name' => 'Priya Das',
                'phone' => '9876543202',
                'gender' => 'female',
                'city' => 'Guwahati',
                'interests' => ['Food', 'Art', 'Coffee', 'Stand-Up Comedy'],
            ],
            [
                'email' => 'priya.das@stagelink.com',
                'name' => 'Priya Das',
                'phone' => '9876543212',
                'gender' => 'female',
                'city' => 'Guwahati',
                'interests' => ['Food', 'Art', 'Coffee'],
            ],
            [
                'email' => 'aarav.sharma@stagelink.com',
                'name' => 'Aarav Sharma',
                'phone' => '9876543211',
                'gender' => 'male',
                'city' => 'Guwahati',
                'interests' => ['Live Music', 'Coffee', 'Food'],
            ],
            [
                'email' => 'rohit.kalita@stagelink.com',
                'name' => 'Rohit Kalita',
                'phone' => '9876543203',
                'gender' => 'male',
                'city' => 'Guwahati',
                'interests' => ['Comedy', 'Live Music', 'Gaming'],
            ],
            [
                'email' => 'ananya.roy@stagelink.com',
                'name' => 'Ananya Roy',
                'phone' => '9876543204',
                'gender' => 'female',
                'city' => 'Guwahati',
                'interests' => ['Photography', 'Travel', 'Art'],
            ],
        ];

        foreach ($customersData as $cData) {
            User::updateOrCreate(
                ['email' => $cData['email']],
                [
                    'name' => $cData['name'],
                    'password' => $defaultPassword,
                    'phone' => $cData['phone'],
                    'gender' => $cData['gender'],
                    'interests' => $cData['interests'],
                    'looking_for' => array_slice($cData['interests'], 0, 2),
                    'city' => $cData['city'],
                    'role' => 'customer',
                    'profile_completed' => true,
                    'is_email_verified' => true,
                ]
            );
        }

        // ==========================================
        // 5. GIGS & LIVE EVENTS
        // ==========================================
        if (!empty($restaurantModels) && !empty($performerModels)) {
            $gig1 = Gig::updateOrCreate(
                ['title' => 'Friday Night Acoustic Live Showcase'],
                [
                    'restaurant_id' => $restaurantModels[0]->id,
                    'description' => 'Looking for an energetic acoustic performer or duo for a 2-hour set on Friday evening.',
                    'budget' => '₹10,000',
                    'date' => now()->addDays(2)->toDateString(),
                    'time' => '20:00',
                    'duration' => '2 Hours',
                    'required_skill' => 'Acoustic Guitar & Vocals',
                    'audience_size' => 70,
                    'status' => 'open',
                ]
            );

            Event::updateOrCreate(
                ['title' => 'Indie Acoustic Sunset Session with Rohan Sen'],
                [
                    'restaurant_id' => $restaurantModels[0]->id,
                    'performer_id' => $performerModels[0]->id,
                    'gig_id' => $gig1->id,
                    'description' => 'Experience a magical soulful musical evening with acoustic hits, signature cocktails, and gourmet appetizers.',
                    'date' => now()->addDays(3)->toDateString(),
                    'time' => '19:30',
                    'cover_image' => 'https://images.unsplash.com/photo-1501386761578-eac5c94b800a?w=1200&q=80',
                    'category' => 'Live Music',
                    'ticket_price' => 299,
                    'total_seats' => 60,
                    'booked_seats' => 14,
                    'status' => 'upcoming',
                    'interested_count' => 45,
                    'enable_reservation' => true,
                    'enable_advance_payment' => true,
                    'reservation_limit' => 6,
                ]
            );

            Event::updateOrCreate(
                ['title' => 'Rooftop Sundown Beats with DJ Pulse'],
                [
                    'restaurant_id' => $restaurantModels[1]->id,
                    'performer_id' => $performerModels[2]->id,
                    'description' => 'Chill deep house grooves with panoramic sunset views from our rooftop terrace.',
                    'date' => now()->addDays(5)->toDateString(),
                    'time' => '18:00',
                    'cover_image' => 'https://images.unsplash.com/photo-1470225620780-dba8ba36b745?w=1200&q=80',
                    'category' => 'DJ',
                    'ticket_price' => 499,
                    'total_seats' => 100,
                    'booked_seats' => 38,
                    'status' => 'upcoming',
                    'interested_count' => 88,
                    'enable_reservation' => true,
                    'enable_advance_payment' => true,
                    'reservation_limit' => 8,
                ]
            );

            Event::updateOrCreate(
                ['title' => 'Unfiltered Comedy Hour with Maya Lin'],
                [
                    'restaurant_id' => $restaurantModels[2]->id,
                    'performer_id' => $performerModels[1]->id,
                    'description' => 'An hour of non-stop laughs, sharp satire, and hilarious stories live on the Velvet Stage.',
                    'date' => now()->addDays(6)->toDateString(),
                    'time' => '20:30',
                    'cover_image' => 'https://images.unsplash.com/photo-1585699324551-f6c309eedeca?w=1200&q=80',
                    'category' => 'Stand-Up Comedy',
                    'ticket_price' => 350,
                    'total_seats' => 80,
                    'booked_seats' => 25,
                    'status' => 'upcoming',
                    'interested_count' => 62,
                    'enable_reservation' => true,
                    'enable_advance_payment' => false,
                    'reservation_limit' => 4,
                ]
            );
        }

        // ==========================================
        // 6. SYSTEM SETTINGS
        // ==========================================
        SystemSetting::updateOrCreate(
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

        // ==========================================
        // 7. BADGES
        // ==========================================
        $badges = [
            ['badge_name' => 'First Connection', 'description' => 'Connected with another music enthusiast', 'icon' => '🤝', 'requirement_type' => 'connections', 'requirement_value' => 1],
            ['badge_name' => 'Stage Explorer', 'description' => 'Attended your first 3 live gigs', 'icon' => '🎸', 'requirement_type' => 'events_attended', 'requirement_value' => 3],
            ['badge_name' => 'Verified Meetup', 'description' => 'Met someone in-person at a verified venue', 'icon' => '⭐', 'requirement_type' => 'meetups', 'requirement_value' => 1],
            ['badge_name' => 'VIP Regular', 'description' => 'Booked VIP tables more than 5 times', 'icon' => '👑', 'requirement_type' => 'table_bookings', 'requirement_value' => 5],
        ];

        foreach ($badges as $b) {
            Badge::updateOrCreate(['badge_name' => $b['badge_name']], $b);
        }

        // ==========================================
        // 8. ACTIVE ADS
        // ==========================================
        Ad::updateOrCreate(
            ['title' => 'StageLink Live Pass 2026'],
            [
                'image_url' => 'https://images.unsplash.com/photo-1514525253161-7a46d19cd819?auto=format&fit=crop&w=1200&q=80',
                'targets' => [['role' => 'all', 'module' => 'all']],
                'duration_ms' => 5000,
                'is_active' => false,
            ]
        );
    }
}
