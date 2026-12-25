<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (!Schema::hasColumn('users', 'state')) {
                    $table->string('state')->nullable()->after('city');
                }
            });
        }

        if (Schema::hasTable('performers')) {
            Schema::table('performers', function (Blueprint $table) {
                if (!Schema::hasColumn('performers', 'state')) {
                    $table->string('state')->nullable()->after('city');
                }
            });
        }

        if (Schema::hasTable('restaurants')) {
            Schema::table('restaurants', function (Blueprint $table) {
                if (!Schema::hasColumn('restaurants', 'city')) {
                    $table->string('city')->nullable()->after('address');
                }
                if (!Schema::hasColumn('restaurants', 'state')) {
                    $table->string('state')->nullable()->after('city');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'state')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('state');
            });
        }

        if (Schema::hasTable('performers') && Schema::hasColumn('performers', 'state')) {
            Schema::table('performers', function (Blueprint $table) {
                $table->dropColumn('state');
            });
        }

        if (Schema::hasTable('restaurants')) {
            Schema::table('restaurants', function (Blueprint $table) {
                if (Schema::hasColumn('restaurants', 'state')) {
                    $table->dropColumn('state');
                }
                if (Schema::hasColumn('restaurants', 'city')) {
                    $table->dropColumn('city');
                }
            });
        }
    }
};
