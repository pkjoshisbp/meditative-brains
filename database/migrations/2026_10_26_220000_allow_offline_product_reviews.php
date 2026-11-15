<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::table('product_reviews', function(Blueprint $table) {
   $table->foreignId('user_id')->nullable()->change();
   $table->string('reviewer_name',120)->nullable();
   $table->string('reviewer_city',120)->nullable();
  });
 }
 public function down(): void {
  Schema::table('product_reviews',function(Blueprint $table) {
   $table->dropColumn(['reviewer_name','reviewer_city']);
  });
 }
};
