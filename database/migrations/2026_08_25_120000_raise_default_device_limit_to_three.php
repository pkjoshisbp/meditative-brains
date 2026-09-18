<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'device_limit')) {
            return;
        }

        DB::table('users')
            ->whereNull('device_limit')
            ->orWhere('device_limit', '<', 3)
            ->update(['device_limit' => 3]);

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE users MODIFY device_limit TINYINT UNSIGNED NOT NULL DEFAULT 3');
        } elseif (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE users ALTER COLUMN device_limit SET DEFAULT 3');
        }
    }

    public function down(): void
    {
        // Existing accounts are deliberately not reduced on rollback.
        if (Schema::hasColumn('users', 'device_limit') && DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE users MODIFY device_limit TINYINT UNSIGNED NOT NULL DEFAULT 2');
        } elseif (Schema::hasColumn('users', 'device_limit') && DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE users ALTER COLUMN device_limit SET DEFAULT 2');
        }
    }
};
