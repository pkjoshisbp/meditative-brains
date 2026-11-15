<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('marketing_visits', function (Blueprint $table) {
            $table->string('region', 120)->nullable()->after('country');
            $table->string('city', 120)->nullable()->after('region');
        });
    }
    public function down(): void {
        Schema::table('marketing_visits', function (Blueprint $table) {
            $table->dropColumn(['region','city']);
        });
    }
};
