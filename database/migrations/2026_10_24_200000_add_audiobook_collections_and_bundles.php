<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  if(!Schema::hasColumn('product_categories','is_audiobook_collection')) Schema::table('product_categories', function(Blueprint $t) {
   $t->boolean('is_audiobook_collection')->default(false)->index();
   $t->string('tagline')->nullable();
   $t->string('cover_image')->nullable();
  });
  if(!Schema::hasColumn('products','is_bundle')) Schema::table('products', function(Blueprint $t) {
   $t->boolean('is_bundle')->default(false)->index();
   $t->boolean('is_purchasable')->default(true);
   $t->boolean('editorial_ready')->default(false);
   $t->string('catalogue_key')->nullable()->index();
   $t->string('display_title')->nullable();
   $t->string('edition_language',10)->nullable();
   $t->unique(['catalogue_key','edition_language'],'products_catalogue_edition_unique');
  });
  Schema::create('product_bundle_items', function(Blueprint $t) {
   $t->id();
   $t->foreignId('bundle_product_id')->constrained('products')->cascadeOnDelete();
   $t->foreignId('included_product_id')->constrained('products')->restrictOnDelete();
   $t->unsignedInteger('position')->default(0);
   $t->unique(['bundle_product_id','included_product_id'],'bundle_member_unique');
  });
 }
 public function down(): void {
  Schema::dropIfExists('product_bundle_items');
  Schema::table('products',function(Blueprint $t){
   $t->dropUnique('products_catalogue_edition_unique');
   $t->dropColumn(['is_bundle','is_purchasable','editorial_ready','catalogue_key','display_title','edition_language']);
  });
  Schema::table('product_categories',fn(Blueprint $t)=>$t->dropColumn(['is_audiobook_collection','tagline','cover_image']));
 }
};
