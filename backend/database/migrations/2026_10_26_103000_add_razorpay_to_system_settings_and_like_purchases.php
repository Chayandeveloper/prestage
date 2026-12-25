<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('system_settings')) {
            Schema::table('system_settings', function (Blueprint $table) {
                if (!Schema::hasColumn('system_settings', 'razorpay_key_id')) {
                    $table->string('razorpay_key_id')->nullable();
                }
                if (!Schema::hasColumn('system_settings', 'razorpay_key_secret')) {
                    $table->string('razorpay_key_secret')->nullable();
                }
                if (!Schema::hasColumn('system_settings', 'razorpay_enabled')) {
                    $table->boolean('razorpay_enabled')->default(true);
                }
            });
        }

        if (Schema::hasTable('like_purchases')) {
            Schema::table('like_purchases', function (Blueprint $table) {
                if (!Schema::hasColumn('like_purchases', 'payment_method')) {
                    $table->string('payment_method')->default('upi_utr');
                }
                if (!Schema::hasColumn('like_purchases', 'razorpay_order_id')) {
                    $table->string('razorpay_order_id')->nullable();
                }
                if (!Schema::hasColumn('like_purchases', 'razorpay_payment_id')) {
                    $table->string('razorpay_payment_id')->nullable();
                }
                if (!Schema::hasColumn('like_purchases', 'razorpay_signature')) {
                    $table->string('razorpay_signature')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('system_settings')) {
            Schema::table('system_settings', function (Blueprint $table) {
                $table->dropColumn(['razorpay_key_id', 'razorpay_key_secret', 'razorpay_enabled']);
            });
        }

        if (Schema::hasTable('like_purchases')) {
            Schema::table('like_purchases', function (Blueprint $table) {
                $table->dropColumn(['payment_method', 'razorpay_order_id', 'razorpay_payment_id', 'razorpay_signature']);
            });
        }
    }
};
