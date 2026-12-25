<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('like_purchases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('package_id');
            $table->string('package_name');
            $table->integer('likes_awarded');
            $table->integer('duration_days')->default(7);
            $table->decimal('amount_inr', 10, 2);
            $table->string('upi_id_paid_to');
            $table->string('utr_number')->unique();
            $table->enum('status', ['active', 'revoked'])->default('active');
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status', 'expires_at']);
        });

        if (Schema::hasTable('system_settings')) {
            Schema::table('system_settings', function (Blueprint $table) {
                if (!Schema::hasColumn('system_settings', 'upi_id')) {
                    $table->string('upi_id')->nullable()->default('stagelink@upi');
                }
                if (!Schema::hasColumn('system_settings', 'upi_name')) {
                    $table->string('upi_name')->nullable()->default('StageLink Live');
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('like_purchases');
        if (Schema::hasTable('system_settings')) {
            Schema::table('system_settings', function (Blueprint $table) {
                $table->dropColumn(['upi_id', 'upi_name']);
            });
        }
    }
};
