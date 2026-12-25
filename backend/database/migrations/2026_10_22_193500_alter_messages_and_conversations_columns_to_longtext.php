<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('messages')) {
            try {
                DB::statement('ALTER TABLE messages MODIFY content LONGTEXT NOT NULL');
                DB::statement('ALTER TABLE messages MODIFY image LONGTEXT NULL');
                DB::statement('ALTER TABLE messages MODIFY file LONGTEXT NULL');
                DB::statement('ALTER TABLE messages MODIFY audio LONGTEXT NULL');
            } catch (\Exception $e) {
                Schema::table('messages', function (Blueprint $table) {
                    $table->longText('content')->change();
                    $table->longText('image')->nullable()->change();
                    $table->longText('file')->nullable()->change();
                    $table->longText('audio')->nullable()->change();
                });
            }
        }

        if (Schema::hasTable('conversations')) {
            try {
                DB::statement('ALTER TABLE conversations MODIFY last_message MEDIUMTEXT NULL');
            } catch (\Exception $e) {
                Schema::table('conversations', function (Blueprint $table) {
                    $table->mediumText('last_message')->nullable()->change();
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('messages')) {
            try {
                DB::statement('ALTER TABLE messages MODIFY content TEXT NOT NULL');
                DB::statement('ALTER TABLE messages MODIFY image TEXT NULL');
                DB::statement('ALTER TABLE messages MODIFY file TEXT NULL');
                DB::statement('ALTER TABLE messages MODIFY audio TEXT NULL');
            } catch (\Exception $e) {
                // Ignore rollback failure
            }
        }

        if (Schema::hasTable('conversations')) {
            try {
                DB::statement('ALTER TABLE conversations MODIFY last_message TEXT NULL');
            } catch (\Exception $e) {
                // Ignore rollback failure
            }
        }
    }
};
