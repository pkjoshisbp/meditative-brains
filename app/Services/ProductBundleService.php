<?php
namespace App\Services;
use App\Models\Product;
use Illuminate\Validation\ValidationException;

class ProductBundleService
{
 public function validateComposition(Product $bundle, array $ids): array
 {
  $ids=array_values(array_map('intval',$ids));
  $items=Product::whereIn('id',$ids)->get()->keyBy('id');
  $invalid=count($ids)!==count(array_unique($ids)) || $items->count()!==count($ids) || !$ids;
  if($bundle->category?->is_audiobook_collection && count($ids)!==5) $invalid=true;
  foreach($ids as $id) {
   $item=$items->get($id);
   if(!$item || $id===$bundle->id || $item->is_bundle || !$item->linked_audiobook_id
    || $item->category_id!=$bundle->category_id || !$bundle->edition_language
    || $item->edition_language!==$bundle->edition_language) $invalid=true;
  }
  if($invalid) throw ValidationException::withMessages(['bundle_item_ids'=>'Choose five distinct individual audiobooks from the same collection and narration edition. Bundles cannot include other bundles.']);
  return $ids;
 }
 public function sync(Product $bundle,array $ids): void
 {
  $ids=$this->validateComposition($bundle,$ids);
  $links=[];foreach($ids as $position=>$id)$links[$id]=['position'=>$position+1];
  $bundle->bundleItems()->sync($links);
  $bundle->unsetRelation('bundleItems');
 }
 public function snapshot(Product $product): array
 {
  if(!$product->is_bundle)return [];
  // Use fresh membership when starting payment, never membership supplied by a browser.
  $ids=$product->bundleItems()->pluck('products.id')->map(fn($id)=>(int)$id)->all();
  return ['included_product_ids'=>$this->validateComposition($product,$ids)];
 }
 public static function purchasedIds(iterable $orders): array
 {
  $ids=[];
  foreach($orders as $items) {
   if(is_string($items))$items=json_decode($items,true);
   if(!is_array($items))continue;
   foreach($items as $item) {
    if(!is_array($item))continue;
    $values=array_merge([$item['product_id']??null],is_array($item['included_product_ids']??null)?$item['included_product_ids']:[]);
    foreach($values as $id)if(filter_var($id,FILTER_VALIDATE_INT)!==false && (int)$id>0)$ids[]=(int)$id;
   }
  }
  return array_values(array_unique($ids));
 }
}
