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
                if (!Schema::hasColumn('system_settings', 'like_packages')) {
                    $table->json('like_packages')->nullable()->after('like_reward_tiers');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('system_settings')) {
            Schema::table('system_settings', function (Blueprint $table) {
                if (Schema::hasColumn('system_settings', 'like_packages')) {
                    $table->dropColumn('like_packages');
                }
            });
        }
    }
};
