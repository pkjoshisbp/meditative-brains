<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Services\ProductBundleService;

class AudiobookCollectionsSeeder extends Seeder
{
 public function run(): void
 {
  $root=storage_path('app/editorial/audio-collections');
  $catalogue=json_decode(file_get_contents("$root/catalogue.json"),true,512,JSON_THROW_ON_ERROR);
  $report=DB::transaction(function()use($catalogue,$root){
   $parent=ProductCategory::where('slug','audio-books')->firstOrFail();
   $report=[];
   foreach($catalogue['groups'] as $group){
    $category=ProductCategory::firstOrCreate(['slug'=>Str::slug($group['name'])],[
     'name'=>$group['name'],'parent_id'=>$parent->id,'description'=>'Explore five independent audiobooks with practical examples, exercises, and guided closing practices.',
     'tagline'=>str_replace('Proposed working tagline: ','',$group['tagline']??''),
     'is_audiobook_collection'=>true,'is_active'=>true,'sort_order'=>$group['order'],
    ]);
    if(!$category->is_audiobook_collection)throw new \RuntimeException('Category slug already used for a different purpose.');
    $members=['en-IN'=>[],'en-US'=>[]];$titles=[];
    foreach($group['titles'] as $position=>$title){
     $key=Str::slug($title['title']);$source=json_decode(file_get_contents("$root/$key.json"),true,512,JSON_THROW_ON_ERROR);
     $ids=[];
     foreach($title['editions'] as $edition){
      $book=\App\Models\TtsAudiobook::findOrFail($edition['id']);
      if($book->language!==$edition['language']||$book->book_title!==$title['title'])throw new \RuntimeException('Audiobook mapping mismatch');
      $language=$edition['language'];$label=$language==='en-IN'?'English (India)':'English (US)';
      $product=Product::firstOrCreate(['catalogue_key'=>$key,'edition_language'=>$language],[
       'name'=>$title['title'].' — Audiobook — '.$label,'display_title'=>$title['title'],
       'slug'=>$key.'-'.strtolower($language).'-audio','type'=>'digital','content_type'=>'audio','audio_type'=>'audiobook',
       'short_description'=>$source['subtitle']??$title['focus'],'description'=>$title['focus'].' Eight chapters with everyday examples, exercises, and a guided closing practice.',
       'category_id'=>$category->id,'linked_audiobook_id'=>$book->id,'preview_duration'=>150,
       'price'=>0,'inr_price'=>0,'sale_price'=>null,'inr_sale_price'=>null,
       'is_bundle'=>false,'is_active'=>false,'is_purchasable'=>false,
       'editorial_ready'=>$group['order']<=3,'is_featured'=>false,'sort_order'=>$position+1,
      ]);
      if($product->category_id!=$category->id || $product->linked_audiobook_id!=$book->id)throw new \RuntimeException('Existing product has a different mapping');
      $members[$language][]=$product->id;$ids[$language]=$product->id;
     }
     $titles[]=['title'=>$title['title'],'products'=>$ids];
    }
    $bundles=[];
    foreach($members as $language=>$ids){
     $label=$language==='en-IN'?'English (India)':'English (US)';
     $key=$category->slug.'-collection';
     $bundle=Product::firstOrCreate(['catalogue_key'=>$key,'edition_language'=>$language],[
      'name'=>$group['name'].' — Five-Audiobook Collection — '.$label,'display_title'=>$group['name'],
      'slug'=>$key.'-'.strtolower($language).'-bundle','type'=>'digital','content_type'=>'audio','audio_type'=>'audiobook',
      'short_description'=>'All five audiobooks in '.$label.'.','description'=>'One collection purchase includes the five listed audiobooks. Listen to each title independently in your library.',
      'category_id'=>$category->id,'linked_audiobook_id'=>null,'is_bundle'=>true,'is_active'=>false,'is_purchasable'=>false,
      'editorial_ready'=>$group['order']<=3,'price'=>0,'inr_price'=>0,'sale_price'=>null,'inr_sale_price'=>null,'sort_order'=>100,
     ]);
     if(!$bundle->is_bundle || $bundle->category_id!=$category->id)throw new \RuntimeException('Bundle mapping mismatch');
     if($bundle->wasRecentlyCreated)app(ProductBundleService::class)->sync($bundle,$ids);
     else app(ProductBundleService::class)->validateComposition($bundle,$bundle->bundleItems()->pluck('products.id')->all());
     $bundles[$language]=$bundle->id;
    }
    $report[]=['collection'=>$group['name'],'category_id'=>$category->id,'slug'=>$category->slug,'titles'=>$titles,'bundles'=>$bundles];
   }
   return $report;
  });
  file_put_contents(storage_path('app/editorial/collection-commerce-20261024/catalogue-products.json'),json_encode($report,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES)."\n");
  $this->command?->info('Prepared 4 collection categories, 40 individual narration products, and 8 collection bundles. All purchasing remains disabled; prices await configuration.');
 }
}
