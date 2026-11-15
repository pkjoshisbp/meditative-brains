<?php
namespace Tests\Feature;
use Tests\TestCase;
use App\Models\{User,Product,ProductCategory,Order,TtsAudiobook,TtsAudiobookChapter};
use App\Services\ProductBundleService;
use Illuminate\Support\Facades\{DB,Schema,Storage,Http};
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

class AudiobookCollectionsTest extends TestCase
{
 private int $counter=0;
 protected function setUp(): void
 {
  parent::setUp();
  config(['database.default'=>'collection_test','database.connections.collection_test'=>[
   'driver'=>'sqlite','database'=>':memory:','prefix'=>'','foreign_key_constraints'=>true],
   'session.driver'=>'array','cache.default'=>'array','mail.default'=>'array']);
  DB::purge('collection_test');
  $this->assertSame(':memory:',DB::connection()->getDatabaseName());
  Storage::fake('local');Storage::fake('public');Http::preventStrayRequests();
  Schema::create('users',function(Blueprint $t){$t->id();$t->string('name');$t->string('email');$t->string('password');$t->string('student_status')->nullable();$t->timestamp('student_expires_at')->nullable();$t->timestamps();});
  Schema::create('product_categories',function(Blueprint $t){$t->id();$t->string('name');$t->string('slug');$t->text('description')->nullable();$t->text('meta_title')->nullable();$t->text('meta_description')->nullable();$t->text('meta_keywords')->nullable();$t->string('tagline')->nullable();$t->string('cover_image')->nullable();$t->boolean('is_active')->default(true);$t->boolean('is_audiobook_collection')->default(true);$t->integer('parent_id')->nullable();$t->integer('sort_order')->default(1);$t->timestamps();});
  Schema::create('products',function(Blueprint $t){
   $t->id();$t->boolean('is_bundle')->default(false);$t->boolean('is_active')->default(true);
   $t->boolean('is_purchasable')->default(true);$t->boolean('editorial_ready')->default(true);
   foreach((new Product)->getFillable() as $key)if(!in_array($key,['id','is_bundle','is_active','is_purchasable','editorial_ready']))$t->text($key)->nullable();
   $t->timestamps();
  });
  Schema::create('product_bundle_items',function(Blueprint $t){$t->id();$t->integer('bundle_product_id');$t->integer('included_product_id');$t->integer('position');$t->unique(['bundle_product_id','included_product_id'],'bundle_member_unique');});
  Schema::create('tts_audiobooks',function(Blueprint $t){$t->id();foreach((new TtsAudiobook)->getFillable() as $key)$t->text($key)->nullable();$t->timestamps();});
  Schema::create('tts_audiobook_chapters',function(Blueprint $t){$t->id();$t->integer('audiobook_id');$t->integer('chapter_number');foreach(['title','plain_content','ssml_content','chunk_manifest','audio_path','audio_url','status'] as $key)$t->text($key)->nullable();$t->timestamps();});
  Schema::create('orders',function(Blueprint $t){$t->id();foreach((new Order)->getFillable() as $key)$t->text($key)->nullable();$t->timestamps();});
  Schema::create('subscriptions',function(Blueprint $t){$t->id();$t->integer('user_id');$t->string('status');$t->string('plan_type')->nullable();$t->timestamp('ends_at')->nullable();$t->timestamps();});
  Schema::create('music_access_controls',function(Blueprint $t){$t->id();$t->integer('user_id');$t->string('content_type');$t->string('content_identifier');$t->boolean('is_active')->default(true);$t->timestamp('expires_at')->nullable();});
  Schema::create('tts_audio_products',function(Blueprint $t){$t->id();$t->integer('linked_audiobook_id')->nullable();$t->boolean('is_active')->default(true);});
  Schema::create('tts_product_purchases',function(Blueprint $t){$t->id();$t->integer('user_id');$t->integer('tts_audio_product_id');$t->string('status');$t->timestamp('purchased_at')->nullable();});
  Schema::create('media',function(Blueprint $t){$t->id();$t->string('model_type');$t->integer('model_id');$t->string('collection_name');$t->string('name')->nullable();$t->string('file_name')->nullable();$t->string('disk')->nullable();$t->string('conversions_disk')->nullable();$t->text('custom_properties')->nullable();$t->text('generated_conversions')->nullable();$t->text('responsive_images')->nullable();$t->text('manipulations')->nullable();$t->integer('order_column')->nullable();$t->timestamps();});
  $this->mock(\App\Services\MarketingTracker::class,function($mock){$mock->shouldReceive('record')->andReturn(new \App\Models\MarketingEvent);$mock->shouldReceive('currentVisit')->andReturn(null);});
  $this->withoutMiddleware();
 }
 private function category(): ProductCategory
 {
  $n=++$this->counter;
  return ProductCategory::create(['name'=>"Collection $n",'slug'=>"collection-$n",'is_active'=>true,'is_audiobook_collection'=>true,'tagline'=>'Practical everyday skills']);
 }
 private function book(ProductCategory $category,string $language='en-IN'): Product
 {
  $n=++$this->counter;
  $book=TtsAudiobook::create(['book_title'=>"Book $n",'language'=>$language,'speaker'=>'test','engine'=>'azure']);
  for($i=1;$i<=8;$i++){
   $path="test/$n-$i.enc";Storage::disk('local')->put($path,'test fixture');
   TtsAudiobookChapter::create(['audiobook_id'=>$book->id,'chapter_number'=>$i,'title'=>"Chapter $i",'plain_content'=>'PRIVATE MANUSCRIPT SENTINEL','ssml_content'=>'PRIVATE MANUSCRIPT SENTINEL [pause:300]','status'=>'done','audio_path'=>$path]);
  }
  return Product::create(['name'=>"Book $n — $language",'display_title'=>"Book $n",'slug'=>"book-$n-$language",'catalogue_key'=>"book-$n",'edition_language'=>$language,'category_id'=>$category->id,'linked_audiobook_id'=>$book->id,'content_type'=>'audio','type'=>'digital','price'=>10,'inr_price'=>100,'is_active'=>true,'is_purchasable'=>true,'editorial_ready'=>true,'is_bundle'=>false,'sort_order'=>$n]);
 }
 private function bundle(ProductCategory $category): array
 {
  $books=new \Illuminate\Database\Eloquent\Collection;for($i=0;$i<5;$i++)$books->push($this->book($category));
  $n=++$this->counter;
  $bundle=Product::create(['name'=>"Bundle $n",'display_title'=>"Collection $n",'slug'=>"bundle-$n",'catalogue_key'=>"bundle-$n",'edition_language'=>'en-IN','category_id'=>$category->id,'is_bundle'=>true,'is_active'=>true,'is_purchasable'=>true,'editorial_ready'=>true,'is_featured'=>false,'sort_order'=>100,'price'=>40,'inr_price'=>400,'type'=>'digital','content_type'=>'audio']);
  app(ProductBundleService::class)->sync($bundle,$books->modelKeys());
  return [$bundle,$books];
 }
 private function user(): User {return User::forceCreate(['name'=>'Reader','email'=>'reader@example.test','password'=>'test']);}
 private function order(User $user,Product $bundle,string $status='completed'): Order
 {
  return Order::create(['user_id'=>$user->id,'status'=>$status,'payment_status'=>$status,'total_amount'=>40,'order_items'=>[['product_id'=>$bundle->id]+app(ProductBundleService::class)->snapshot($bundle)]]);
 }
 public function test_snapshot_unlocks_only_the_five_purchased_books_and_survives_membership_edits(): void
 {
  [$bundle,$books]=$this->bundle($this->category());$user=$this->user();$this->order($user,$bundle);
  $other=$this->book($bundle->category);
  $this->assertTrue($user->hasMusicProductAccess($books[0]->id));
  $this->assertFalse($user->hasMusicProductAccess($other->id));
  app(ProductBundleService::class)->sync($bundle,[$other->id,...$books->slice(1)->modelKeys()]);
  $this->assertTrue($user->hasPurchased($books[0]->id));
  $this->assertFalse($user->hasPurchased($other->id));
  $this->assertEqualsCanonicalizing($books->modelKeys(),$user->getPurchasedProducts()->modelKeys());
 }
 public function test_pending_and_refunded_orders_do_not_unlock_books(): void
 {
  [$bundle,$books]=$this->bundle($this->category());$user=$this->user();$order=$this->order($user,$bundle,'pending');
  $this->assertFalse($user->hasMusicProductAccess($books[0]->id));
  $order->update(['status'=>'completed']);$this->assertTrue($user->hasPurchased($books[0]->id));
  $order->update(['status'=>'refunded']);$this->assertFalse($user->hasPurchased($books[0]->id));
  $this->assertCount(0,$user->getPurchasedProducts());
 }
 public function test_existing_single_product_purchase_still_works(): void
 {
  $product=$this->book($this->category());$user=$this->user();
  Order::create(['user_id'=>$user->id,'status'=>'completed','order_items'=>[['product_id'=>$product->id]]]);
  $this->assertTrue($user->hasMusicProductAccess($product->id));
  $this->assertSame([$product->id],$user->getPurchasedProducts()->modelKeys());
 }
 public function test_bundle_rejects_duplicate_cross_collection_cross_edition_and_nested_members(): void
 {
  [$bundle,$books]=$this->bundle($this->category());
  $wrongCollection=$this->book($this->category());$wrongEdition=$this->book($bundle->category,'en-US');
  foreach([$books->slice(1)->modelKeys(),[$books[0]->id,...$books->slice(0,4)->modelKeys()],[$wrongCollection->id,...$books->slice(1)->modelKeys()],[$wrongEdition->id,...$books->slice(1)->modelKeys()],[$bundle->id,...$books->slice(1)->modelKeys()]] as $ids){
   try{app(ProductBundleService::class)->sync($bundle,$ids);$this->fail('Invalid members accepted');}catch(ValidationException $e){$this->assertArrayHasKey('bundle_item_ids',$e->errors());}
  }
  $this->assertSame($books->modelKeys(),$bundle->bundleItems()->pluck('products.id')->all());
 }
 public function test_release_requires_approval_recordings_prices_and_every_member_enabled(): void
 {
  [$bundle,$books]=$this->bundle($this->category());$this->assertTrue($bundle->canBePurchased());
  $books[0]->update(['editorial_ready'=>false]);$this->assertFalse($bundle->fresh()->canBePurchased());
  $books[0]->update(['editorial_ready'=>true,'is_purchasable'=>false]);$this->assertFalse($bundle->fresh()->canBePurchased());
  $books[0]->update(['is_purchasable'=>true,'price'=>0]);$this->assertFalse($bundle->fresh()->canBePurchased());
  $books[0]->update(['price'=>10]);$path=$books[0]->linkedAudiobook->chapters->first()->audio_path;
  Storage::disk('local')->delete($path);$this->assertFalse($bundle->fresh()->canBePurchased());
 }
 public function test_draft_cannot_be_added_through_direct_cart_or_api_payment_calls(): void
 {
  $book=$this->book($this->category());$book->update(['is_active'=>false,'is_purchasable'=>false]);
  $this->postJson(route('cart.add'),['product_id'=>$book->id,'included_product_ids'=>[999]])->assertStatus(422);
  $request=\Illuminate\Http\Request::create('/','POST',['product_id'=>$book->id]);$user=$this->user();$this->actingAs($user);
  try{app(\App\Http\Controllers\Api\PaymentController::class)->createProductPayment($request);$this->fail('Draft payment accepted');}
  catch(\Symfony\Component\HttpKernel\Exception\HttpException $e){$this->assertSame(422,$e->getStatusCode());}
  Http::assertNothingSent();
 }
 public function test_checkout_builds_membership_on_server_and_drops_stale_drafts(): void
 {
  [$bundle,$books]=$this->bundle($this->category());
  $controller=app(\App\Http\Controllers\CartController::class);
  $method=new \ReflectionMethod($controller,'buildOrderItems');
  $items=$method->invoke($controller,collect([(object)['product_id'=>$bundle->id,'product'=>$bundle,'quantity'=>1,'price_usd'=>40,'price_inr'=>400,'included_product_ids'=>[999]]]),'INR');
  $this->assertSame($books->modelKeys(),$items[0]['included_product_ids']);$this->assertSame(400.0,$items[0]['total']);
  session()->put('cart',[$bundle->id=>['quantity'=>1,'price'=>40]]);
  $bundle->update(['is_purchasable'=>false]);
  $get=new \ReflectionMethod($controller,'getCartItems');$this->assertCount(0,$get->invoke($controller));
 }
 public function test_public_pages_show_one_title_card_and_never_manuscript_or_buy_button_for_drafts(): void
 {
  $category=$this->category();[$bundle,$books]=$this->bundle($category);
  Product::query()->update(['is_active'=>false,'is_purchasable'=>false]);
  $this->get(route('audiobooks.index'))->assertOk()->assertSee($books[0]->display_title)->assertDontSee('PRIVATE MANUSCRIPT SENTINEL');
  $this->get(route('audiobooks.collection',$category->slug))->assertOk()->assertSee('All 5 audiobooks')->assertSee('Coming soon')->assertDontSee('name="product_id"',false);
  $this->get(route('audiobooks.book',$books[0]->catalogue_key))->assertOk()->assertSee('Chapter 1')->assertDontSee('PRIVATE MANUSCRIPT SENTINEL');
  $this->get(route('audiobooks.collection',['slug'=>$category->slug,'edition'=>'xx']))->assertStatus(422);
 }
 public function test_api_library_expands_bundle_and_rejects_unpurchased_audio(): void
 {
  [$bundle,$books]=$this->bundle($this->category());$other=$this->book($bundle->category);$user=$this->user();$this->order($user,$bundle);
  $this->actingAs($user);
  $this->getJson('/api/library')->assertOk()->assertJsonCount(5,'items');
  $request=\Illuminate\Http\Request::create('/api/library/audiobooks');$request->setUserResolver(fn()=>$user);
  $controller=app(\App\Http\Controllers\Api\LibraryController::class);
  try{$controller->audiobook($request,$other->linkedAudiobook);$this->fail('Unpurchased audio allowed');}
  catch(\Symfony\Component\HttpKernel\Exception\HttpException $e){$this->assertSame(403,$e->getStatusCode());}
  $this->assertSame(200,$controller->audiobook($request,$books[0]->linkedAudiobook)->getStatusCode());
 }
 public function test_admin_reorders_bundle_without_changing_purchase_snapshot(): void
 {
  [$bundle,$books]=$this->bundle($this->category());$user=$this->user();$this->order($user,$bundle);
  Livewire::test(\App\Livewire\Admin\ProductManager::class)->call('edit',$bundle->id)->call('moveBundleItem',0,1)->call('save')->assertHasNoErrors();
  $this->assertSame([$books[1]->id,$books[0]->id,...$books->slice(2)->modelKeys()],$bundle->bundleItems()->pluck('products.id')->all());
  $this->assertEqualsCanonicalizing($books->modelKeys(),$user->getPurchasedProducts()->modelKeys());
 }
 public function test_ready_bundle_displays_configured_price_savings_and_purchase_form(): void
 {
  $category=$this->category();[$bundle,$books]=$this->bundle($category);
  $this->get(route('audiobooks.collection',$category->slug))->assertOk()->assertSee('40.00')->assertSee('Save $10.00')->assertSee('name="product_id"',false);
  $this->withSession(['user_currency'=>'INR'])->get(route('audiobooks.collection',$category->slug))->assertOk()->assertSee('400.00')->assertSee('Save ₹100.00');
 }

 public function test_paypal_stores_members_before_payment_and_keeps_them_after_admin_changes(): void
 {
  [$bundle,$books]=$this->bundle($this->category());$user=$this->user();
  $this->mock(\App\Services\AffiliateService::class,function($m){$m->shouldReceive('attributionData')->andReturn([]);$m->shouldReceive('recordOrderConversion')->andReturn(null);});
  Http::fake([
   '*oauth2/token'=>Http::response(['access_token'=>'test-token']),
   '*checkout/orders'=>Http::response(['id'=>'test-order','links'=>[['rel'=>'approve','href'=>'https://example.test/approval']]]),
   '*checkout/orders/test-order/capture'=>Http::response(['status'=>'COMPLETED','purchase_units'=>[['payments'=>['captures'=>[['id'=>'test-capture','amount'=>['value'=>'40.00','currency_code'=>'USD']]]]]]]),
  ]);
  $service=app(\App\Services\PayPalService::class);
  $created=$service->createProductOrder($user,$bundle);$this->assertTrue($created['success']);
  $this->assertSame($books->modelKeys(),$created['order']->order_items[0]['included_product_ids']);
  $other=$this->book($bundle->category);app(ProductBundleService::class)->sync($bundle,[$other->id,...$books->slice(1)->modelKeys()]);
  $this->assertTrue($service->processProductPurchase('test-order',$user,$bundle)['success']);
  $this->assertEqualsCanonicalizing($books->modelKeys(),$user->getPurchasedProducts()->modelKeys());
  $calls=Http::recorded()->count();$this->assertTrue($service->processProductPurchase('test-order',$user,$bundle)['success']);
  $this->assertSame($calls,Http::recorded()->count());
 }
 public function test_payment_callback_rejects_wrong_purchaser_or_product_before_capture(): void
 {
  [$bundle,$books]=$this->bundle($this->category());$user=$this->user();$order=$this->order($user,$bundle,'pending');$order->update(['payment_transaction_id'=>'pending-test']);
  $another=User::forceCreate(['name'=>'Other','email'=>'other@example.test','password'=>'test']);
  $service=app(\App\Services\PayPalService::class);
  $this->assertFalse($service->processProductPurchase('pending-test',$another,$bundle)['success']);
  $this->assertFalse($service->processProductPurchase('pending-test',$user,$books[0])['success']);
  Http::assertNothingSent();
 }

 public function test_admin_updates_collection_description_tagline_and_visibility(): void
 {
  $category=$this->category();
  Livewire::test(\App\Livewire\Admin\CategoryManager::class)->call('edit',$category->id)
   ->set('description','Five practical audiobooks.')->set('tagline','A clearer everyday practice.')
   ->set('is_active',false)->call('save')->assertHasNoErrors();
  $category->refresh();$this->assertSame('A clearer everyday practice.',$category->tagline);
  $this->assertSame('Five practical audiobooks.',$category->description);$this->assertFalse($category->is_active);
 }

}
