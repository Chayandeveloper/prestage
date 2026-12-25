<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Performers
        Schema::create('performers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->onDelete('cascade');
            $table->string('display_name');
            $table->text('bio')->nullable();
            $table->string('category');
            $table->json('skills')->nullable();
            $table->json('genres')->nullable();
            $table->json('languages')->nullable();
            $table->string('experience')->nullable();
            $table->string('city');
            $table->decimal('location_lat', 10, 7)->nullable();
            $table->decimal('location_lng', 10, 7)->nullable();
            $table->string('availability')->nullable();
            $table->string('pricing')->nullable();
            $table->json('portfolio_videos')->nullable();
            $table->json('images')->nullable();
            $table->json('social_links')->nullable();
            $table->text('profile_picture')->nullable();
            $table->integer('total_gigs')->default(0);
            $table->string('last_performed')->nullable();
            $table->integer('tickets_sold')->default(0);
            $table->timestamps();
        });

        // 2. Restaurants
        Schema::create('restaurants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->onDelete('cascade');
            $table->string('restaurant_name');
            $table->text('logo')->nullable();
            $table->text('cover_image')->nullable();
            $table->string('address');
            $table->decimal('location_lat', 10, 7)->nullable();
            $table->decimal('location_lng', 10, 7)->nullable();
            $table->integer('capacity')->nullable();
            $table->json('cuisine')->nullable();
            $table->boolean('stage_available')->default(false);
            $table->string('budget')->nullable();
            $table->string('contact_details')->nullable();
            $table->string('timing')->nullable();
            $table->string('upi_id')->nullable();
            $table->string('account_holder_name')->nullable();
            $table->text('upi_qr_image')->nullable();
            $table->enum('advance_payment_type', ['fixed', 'percentage'])->nullable();
            $table->decimal('advance_amount', 10, 2)->nullable();
            $table->integer('advance_percentage')->nullable();
            $table->text('payment_instructions')->nullable();
            $table->boolean('advance_booking_enabled')->default(false);
            $table->timestamps();
        });

        // 3. Gigs
        Schema::create('gigs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_id')->constrained('restaurants')->onDelete('cascade');
            $table->string('title');
            $table->text('description');
            $table->string('budget');
            $table->date('date');
            $table->string('time');
            $table->string('duration');
            $table->string('required_skill')->nullable();
            $table->string('required_experience')->nullable();
            $table->integer('audience_size')->nullable();
            $table->enum('status', ['open', 'closed', 'completed', 'cancelled'])->default('open');
            $table->timestamps();
        });

        // 4. Events
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_id')->constrained('restaurants')->onDelete('cascade');
            $table->foreignId('performer_id')->nullable()->constrained('performers')->nullOnDelete();
            $table->foreignId('gig_id')->nullable()->constrained('gigs')->nullOnDelete();
            $table->string('title');
            $table->text('description');
            $table->date('date');
            $table->string('time');
            $table->text('cover_image')->nullable();
            $table->string('category');
            $table->decimal('ticket_price', 10, 2)->default(0);
            $table->integer('total_seats')->nullable();
            $table->integer('booked_seats')->default(0);
            $table->enum('status', ['upcoming', 'ongoing', 'completed', 'cancelled'])->default('upcoming');
            $table->integer('interested_count')->default(0);
            $table->boolean('enable_reservation')->default(false);
            $table->boolean('enable_advance_payment')->default(false);
            $table->integer('reservation_limit')->nullable();
            $table->string('reservation_closing_time')->nullable();
            $table->timestamps();
        });

        // 5. Saved Events (Pivot)
        Schema::create('saved_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('event_id')->constrained('events')->onDelete('cascade');
            $table->timestamps();
            $table->unique(['user_id', 'event_id']);
        });

        // 6. Applications
        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gig_id')->nullable()->constrained('gigs')->onDelete('cascade');
            $table->foreignId('restaurant_id')->nullable()->constrained('restaurants')->onDelete('cascade');
            $table->foreignId('performer_id')->constrained('performers')->onDelete('cascade');
            $table->enum('initiator', ['performer', 'restaurant'])->default('performer');
            $table->text('cover_note')->nullable();
            $table->string('expected_price')->nullable();
            $table->date('proposed_date')->nullable();
            $table->string('proposed_time')->nullable();
            $table->string('proposed_title')->nullable();
            $table->enum('status', ['pending', 'shortlisted', 'accepted', 'rejected'])->default('pending');
            $table->timestamps();
        });

        // 7. Bookings
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('events')->onDelete('cascade');
            $table->foreignId('customer_id')->constrained('users')->onDelete('cascade');
            $table->integer('seats')->default(1);
            $table->decimal('total_amount', 10, 2);
            $table->enum('payment_status', ['pending', 'completed', 'failed', 'refunded'])->default('pending');
            $table->enum('booking_status', ['confirmed', 'cancelled'])->default('confirmed');
            $table->text('qr_code')->nullable();
            $table->timestamps();
        });

        // 8. Tables
        Schema::create('restaurant_tables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_id')->constrained('restaurants')->onDelete('cascade');
            $table->string('table_number');
            $table->integer('capacity')->default(2);
            $table->enum('table_type', ['VIP', 'Normal'])->default('Normal');
            $table->enum('status', ['Available', 'Reserved', 'Occupied', 'Disabled'])->default('Available');
            $table->timestamps();
            $table->unique(['restaurant_id', 'table_number']);
        });

        // 9. Reservations
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('restaurant_id')->constrained('restaurants')->onDelete('cascade');
            $table->foreignId('event_id')->nullable()->constrained('events')->nullOnDelete();
            $table->foreignId('table_id')->constrained('restaurant_tables')->onDelete('cascade');
            $table->integer('guest_count')->default(1);
            $table->date('reservation_date');
            $table->string('reservation_time');
            $table->decimal('booking_amount', 10, 2)->default(0);
            $table->decimal('advance_amount', 10, 2)->default(0);
            $table->string('payment_method')->default('UPI');
            $table->text('payment_screenshot')->nullable();
            $table->string('transaction_id')->nullable();
            $table->enum('payment_status', ['pending', 'verified', 'rejected'])->default('pending');
            $table->enum('reservation_status', ['pending', 'confirmed', 'rejected', 'completed', 'cancelled'])->default('pending');
            $table->text('verification_note')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        // 10. Reviews
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reviewer_id')->constrained('users')->onDelete('cascade');
            $table->string('reviewer_model'); // User, Restaurant, Performer
            $table->unsignedBigInteger('reviewee_id');
            $table->string('reviewee_model');
            $table->foreignId('event_id')->nullable()->constrained('events')->nullOnDelete();
            $table->integer('rating');
            $table->text('comment')->nullable();
            $table->timestamps();
        });

        // 11. Conversations & Messages
        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->enum('conversation_type', ['direct', 'group', 'gig', 'event'])->default('direct');
            $table->text('last_message')->nullable();
            $table->timestamp('last_message_at')->nullable();
            $table->foreignId('last_message_sender_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_archived')->default(false);
            $table->timestamps();
        });

        Schema::create('conversation_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained('conversations')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->integer('unread_count')->default(0);
            $table->timestamps();
            $table->unique(['conversation_id', 'user_id']);
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained('conversations')->onDelete('cascade');
            $table->foreignId('sender_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('receiver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('gig_id')->nullable()->constrained('gigs')->nullOnDelete();
            $table->text('content');
            $table->enum('message_type', ['text', 'image', 'voice', 'file', 'audio'])->default('text');
            $table->text('image')->nullable();
            $table->text('file')->nullable();
            $table->text('audio')->nullable();
            $table->enum('status', ['sent', 'delivered', 'read'])->default('sent');
            $table->boolean('deleted')->default(false);
            $table->boolean('edited')->default(false);
            $table->timestamps();
        });

        // 12. Connections & Requests
        Schema::create('connections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user1_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('user2_id')->constrained('users')->onDelete('cascade');
            $table->timestamp('connected_at')->useCurrent();
            $table->timestamps();
            $table->unique(['user1_id', 'user2_id']);
        });

        Schema::create('connection_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('requester_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('recipient_id')->constrained('users')->onDelete('cascade');
            $table->enum('status', ['pending', 'accepted', 'rejected', 'ignored'])->default('pending');
            $table->boolean('is_viewed')->default(false);
            $table->string('message', 500)->nullable();
            $table->timestamps();
            $table->unique(['requester_id', 'recipient_id']);
        });

        // 13. User Swipes & Like Codes
        Schema::create('user_swipes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('swiper_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('target_id')->constrained('users')->onDelete('cascade');
            $table->enum('action', ['like', 'dislike']);
            $table->string('date_str');
            $table->timestamps();
            $table->unique(['swiper_id', 'target_id']);
            $table->index(['swiper_id', 'date_str']);
        });

        Schema::create('restaurant_like_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->foreignId('restaurant_id')->constrained('restaurants')->onDelete('cascade');
            $table->foreignId('restaurant_user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('customer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('customer_phone');
            $table->string('customer_name');
            $table->decimal('bill_amount', 10, 2);
            $table->integer('likes_awarded');
            $table->integer('duration_days')->default(7);
            $table->string('date_str');
            $table->enum('status', ['active', 'redeemed', 'expired'])->default('active');
            $table->timestamp('redeemed_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        // 14. Meetups & Verifications
        Schema::create('meetups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('venue_id')->nullable()->constrained('restaurants')->nullOnDelete();
            $table->dateTime('date_time');
            $table->string('purpose');
            $table->enum('status', ['scheduled', 'verified', 'completed', 'cancelled'])->default('scheduled');
            $table->enum('verification_status', ['pending', 'started', 'scanned', 'verified'])->default('pending');
            $table->timestamp('verification_started_at')->nullable();
            $table->timestamp('verification_completed_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('meetup_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meetup_id')->constrained('meetups')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->boolean('confirmed_met')->nullable();
            $table->timestamps();
            $table->unique(['meetup_id', 'user_id']);
        });

        Schema::create('meetup_verifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meetup_id')->constrained('meetups')->onDelete('cascade');
            $table->foreignId('generated_by')->constrained('users')->onDelete('cascade');
            $table->foreignId('scanned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('qr_token')->unique();
            $table->timestamp('expires_at');
            $table->timestamp('scanned_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->enum('status', ['pending', 'scanned', 'confirmed', 'expired'])->default('pending');
            $table->timestamps();
        });

        // 15. Badges, Engagement & Notifications
        Schema::create('badges', function (Blueprint $table) {
            $table->id();
            $table->string('badge_name')->unique();
            $table->text('description');
            $table->string('icon');
            $table->string('requirement_type');
            $table->integer('requirement_value');
            $table->timestamps();
        });

        Schema::create('user_badges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('badge_id')->constrained('badges')->onDelete('cascade');
            $table->timestamp('earned_at')->useCurrent();
            $table->timestamps();
            $table->unique(['user_id', 'badge_id']);
        });

        Schema::create('user_engagements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->onDelete('cascade');
            $table->integer('level')->default(1);
            $table->integer('xp')->default(0);
            $table->json('daily_missions')->nullable();
            $table->timestamp('last_mission_date')->useCurrent();
            $table->boolean('is_private')->default(false);
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->enum('type', ['gig_accepted', 'gig_rejected', 'event_reminder', 'payment', 'general']);
            $table->string('title');
            $table->text('message');
            $table->boolean('read')->default(false);
            $table->string('link')->nullable();
            $table->timestamps();
        });

        // 16. Ads & System Settings
        Schema::create('ads', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('image_url');
            $table->json('targets')->nullable();
            $table->integer('duration_ms')->default(5000);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('system_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique()->default('global_settings');
            $table->integer('max_daily_likes')->default(15);
            $table->integer('max_daily_swipes')->default(50);
            $table->json('like_reward_tiers')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_settings');
        Schema::dropIfExists('ads');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('user_engagements');
        Schema::dropIfExists('user_badges');
        Schema::dropIfExists('badges');
        Schema::dropIfExists('meetup_verifications');
        Schema::dropIfExists('meetup_participants');
        Schema::dropIfExists('meetups');
        Schema::dropIfExists('restaurant_like_codes');
        Schema::dropIfExists('user_swipes');
        Schema::dropIfExists('connection_requests');
        Schema::dropIfExists('connections');
        Schema::dropIfExists('messages');
        Schema::dropIfExists('conversation_user');
        Schema::dropIfExists('conversations');
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('reservations');
        Schema::dropIfExists('restaurant_tables');
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('applications');
        Schema::dropIfExists('saved_events');
        Schema::dropIfExists('events');
        Schema::dropIfExists('gigs');
        Schema::dropIfExists('restaurants');
        Schema::dropIfExists('performers');
    }
};
