<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Optional safety/social fields on users (additive only)
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'posting_suspended')) {
                $table->boolean('posting_suspended')->default(false)->after('privacy_visibility');
            }
            if (!Schema::hasColumn('users', 'completed_meetups_count')) {
                $table->unsignedInteger('completed_meetups_count')->default(0)->after('posting_suspended');
            }
            if (!Schema::hasColumn('users', 'age_range')) {
                $table->string('age_range', 20)->nullable()->after('completed_meetups_count');
            }
            if (!Schema::hasColumn('users', 'anonymous_handle')) {
                $table->string('anonymous_handle', 50)->nullable()->after('age_range');
            }
        });

        // 1. Customer outing plans
        Schema::create('customer_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('creator_id')->constrained('users')->onDelete('cascade');
            $table->string('title', 140);
            $table->text('description');
            $table->string('category', 40);
            $table->string('city', 80);
            $table->string('venue_name', 140);
            $table->string('public_venue_address', 255);
            $table->dateTime('scheduled_at');
            $table->string('timezone', 64)->default('Asia/Kolkata');
            $table->enum('meetup_type', ['one_to_one', 'group'])->default('group');
            $table->unsignedTinyInteger('max_guests')->default(1);
            $table->enum('gender_preference', ['anyone', 'men', 'women'])->default('anyone');
            $table->unsignedInteger('estimated_budget_min')->nullable();
            $table->unsignedInteger('estimated_budget_max')->nullable();
            $table->text('additional_instructions')->nullable();
            $table->foreignId('linked_event_id')->nullable()->constrained('events')->nullOnDelete();
            $table->enum('status', ['open', 'full', 'completed', 'cancelled', 'expired', 'moderated'])->default('open');
            $table->foreignId('conversation_id')->nullable()->constrained('conversations')->nullOnDelete();
            $table->boolean('requires_reconfirmation')->default(false);
            $table->timestamp('details_updated_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['city', 'status', 'scheduled_at']);
            $table->index(['status', 'scheduled_at']);
            $table->index('creator_id');
            $table->index('category');
        });

        // 2. Join requests
        Schema::create('plan_join_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->constrained('customer_plans')->onDelete('cascade');
            $table->foreignId('requester_id')->constrained('users')->onDelete('cascade');
            $table->string('introductory_message', 300)->nullable();
            $table->enum('status', ['pending', 'accepted', 'declined', 'waitlisted', 'withdrawn', 'cancelled', 'expired'])->default('pending');
            $table->timestamp('requested_at')->useCurrent();
            $table->timestamp('responded_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('reconfirmed_at')->nullable();
            $table->timestamps();

            $table->unique(['plan_id', 'requester_id']);
            $table->index(['requester_id', 'status']);
            $table->index(['plan_id', 'status']);
        });

        // 3. Individual attendance confirmations
        Schema::create('plan_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->constrained('customer_plans')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->enum('attendance_status', ['met', 'could_not_attend', 'did_not_happen', 'reported_issue']);
            $table->string('notes', 500)->nullable();
            $table->timestamp('confirmed_at')->useCurrent();
            $table->timestamps();

            $table->unique(['plan_id', 'user_id']);
        });

        // 4. Plan / user reports
        Schema::create('plan_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->constrained('customer_plans')->onDelete('cascade');
            $table->foreignId('reported_by')->constrained('users')->onDelete('cascade');
            $table->foreignId('reported_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reason', 80);
            $table->text('description')->nullable();
            $table->enum('status', ['pending', 'reviewed', 'action_taken', 'dismissed'])->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('resolution_note')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });

        // 5. User blocks (mutual invisibility for plans/requests)
        Schema::create('user_blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blocker_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('blocked_id')->constrained('users')->onDelete('cascade');
            $table->timestamps();

            $table->unique(['blocker_id', 'blocked_id']);
        });

        // 6. Admin moderation audit log
        Schema::create('plan_admin_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->constrained('users')->onDelete('cascade');
            $table->string('action', 60);
            $table->string('target_type', 40);
            $table->unsignedBigInteger('target_id')->nullable();
            $table->json('details')->nullable();
            $table->timestamps();

            $table->index(['action', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_admin_logs');
        Schema::dropIfExists('user_blocks');
        Schema::dropIfExists('plan_reports');
        Schema::dropIfExists('plan_attendances');
        Schema::dropIfExists('plan_join_requests');
        Schema::dropIfExists('customer_plans');

        Schema::table('users', function (Blueprint $table) {
            foreach (['posting_suspended', 'completed_meetups_count', 'age_range', 'anonymous_handle'] as $col) {
                if (Schema::hasColumn('users', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
