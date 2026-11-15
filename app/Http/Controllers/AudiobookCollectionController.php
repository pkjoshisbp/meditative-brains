<?php
namespace App\Http\Controllers;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Services\StudentPricingService;
use Illuminate\Http\Request;

class AudiobookCollectionController extends Controller
{
 private function edition(Request $request): string {
  $edition=$request->query('edition',session('user_currency') === 'INR' ? 'en-IN' : 'en-US');
  abort_unless(in_array($edition,['en-IN','en-US'],true),422,'Choose an available narration edition.');
  return $edition;
 }
 public function index() {
  $collections=ProductCategory::active()->where('is_audiobook_collection',true)
   ->with(['products'=>fn($q)=>$q->where('is_bundle',false)->where('edition_language','en-IN')->orderBy('sort_order')])
   ->ordered()->get();
  return view('audiobooks.index',compact('collections'));
 }
 public function collection(Request $request,string $slug) {
  $edition=$this->edition($request);
  $collection=ProductCategory::active()->where('is_audiobook_collection',true)->where('slug',$slug)->firstOrFail();
  $books=$collection->products()->where('is_bundle',false)->where('edition_language',$edition)->orderBy('sort_order')->get();
  $bundle=$collection->products()->where('is_bundle',true)->where('edition_language',$edition)->first();
  return view('audiobooks.collection',compact('collection','books','bundle','edition'));
 }
 public function book(Request $request,string $key) {
  $edition=$this->edition($request);
  $product=Product::with(['category','linkedAudiobook.chapters'])->where('catalogue_key',$key)
   ->where('is_bundle',false)->where('edition_language',$edition)
   ->whereHas('category',fn($q)=>$q->active()->where('is_audiobook_collection',true))->firstOrFail();
  return view('audiobooks.book',compact('product','edition'));
 }
}
