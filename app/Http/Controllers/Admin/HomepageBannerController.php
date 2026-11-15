<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
class HomepageBannerController extends Controller {
 private function path(): string {return storage_path('app/homepage-banners.json');}
 public static function banners(): array {
  $p=storage_path('app/homepage-banners.json');
  if(!is_file($p))return [];
  $items=json_decode(file_get_contents($p),true);
  return is_array($items)?array_values($items):[];
 }
 private function persist(array $items): void {
  $p=$this->path(); if(!is_dir(dirname($p)))mkdir(dirname($p),0755,true);
  $tmp=$p.'.tmp';file_put_contents($tmp,json_encode(array_values($items),JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES),LOCK_EX);rename($tmp,$p);
 }
 public function index(){return view('admin.homepage-banners',['banners'=>self::banners()]);}
 public function store(Request $request){
  $data=$request->validate([
   'id'=>'nullable|string|max:80','title'=>'required|string|max:170','accent'=>'nullable|string|max:80','intro'=>'nullable|string|max:300','detail'=>'nullable|string|max:300',
   'desktop'=>'nullable|image|max:8192','mobile'=>'nullable|image|max:8192','display_order'=>'nullable|integer|min:0|max:1000',
   'mode'=>'required|in:overlay,complete','button1_text'=>'nullable|string|max:80','button1_url'=>'nullable|string|max:500','button2_text'=>'nullable|string|max:80','button2_url'=>'nullable|string|max:500']);
  $items=self::banners();$id=$data['id']?: (string)Str::uuid();$pos=null;
  foreach($items as $k=>$item){if($item['id']===$id){$pos=$k;break;}}
  $old=$pos!==null?$items[$pos]:[];
  if($pos===null && (!$request->hasFile('desktop') || !$request->hasFile('mobile'))) {
   if($request->expectsJson())return response()->json(['message'=>'Both desktop and mobile images are needed for a new banner.'],422);
   return back()->withErrors(['desktop'=>'Both desktop and mobile images are needed for a new banner.']);
  }
  $item=array_merge($old,[
   'id'=>$id,'title'=>$data['title'],'accent'=>$data['accent']??'','intro'=>$data['intro']??'','detail'=>$data['detail']??'','mode'=>$data['mode'],
   'order'=>(int)($data['display_order']??0),'active'=>$request->boolean('active'),
   'button1_text'=>$data['button1_text']??'Browse Store','button1_url'=>$data['button1_url']??'/products',
   'button2_text'=>$data['button2_text']??'Explore Practicing Happiness','button2_url'=>$data['button2_url']??'/about',
  ]);
  foreach(['desktop','mobile'] as $kind) if ($request->hasFile($kind)) {
   try {
    $item[$kind] = $this->optimizeImage($request->file($kind), $kind);
   } catch (\Throwable $e) {
    report($e);
    if ($request->expectsJson()) return response()->json(['message'=>'Could not optimize the '. $kind .' image. Please upload a valid JPG, PNG or WebP file.'], 422);
    return back()->withErrors([$kind=>'Could not optimize image. Please use JPG, PNG or WebP.']);
   }
  }
  if($pos===null)$items[]=$item;else $items[$pos]=$item;
  $this->persist($items);
  if($request->expectsJson())return response()->json(['message'=>'Homepage banner saved.','banners'=>self::banners()]);
  return redirect()->route('admin.homepage-banners')->with('success','Homepage banner saved.');
 }
 private function optimizeImage(\Illuminate\Http\UploadedFile $file, string $kind): string {
  $source = $file->getRealPath();
  $info = getimagesize($source);
  if (!$info || !in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG, IMAGETYPE_WEBP], true)) {
   throw new \RuntimeException('Unsupported image type');
  }
  $image = match ($info[2]) {
   IMAGETYPE_PNG => imagecreatefrompng($source),
   IMAGETYPE_JPEG => imagecreatefromjpeg($source),
   IMAGETYPE_WEBP => imagecreatefromwebp($source),
  };
  if (!$image) throw new \RuntimeException('Could not decode image');
  try {
   $width=imagesx($image); $height=imagesy($image);
   $maxWidth=$kind==='mobile' ? 900 : 1920;
   $maxHeight=$kind==='mobile' ? 1600 : 1000;
   $scale=min(1, $maxWidth/$width, $maxHeight/$height);
   $newWidth=max(1,(int)round($width*$scale));
   $newHeight=max(1,(int)round($height*$scale));
   $output=imagecreatetruecolor($newWidth,$newHeight);
   if (!$output) throw new \RuntimeException('Could not create image');
   try {
    imagealphablending($output,false);
    imagesavealpha($output,true);
    imagecopyresampled($output,$image,0,0,0,0,$newWidth,$newHeight,$width,$height);
    $name=\Illuminate\Support\Str::uuid().'.webp';
    $destination=public_path('images/hero/uploads/'.$name);
    if (!imagewebp($output,$destination,82)) throw new \RuntimeException('WebP encoding failed');
   } finally { imagedestroy($output); }
  } finally { imagedestroy($image); }
  return 'images/hero/uploads/'.$name;
 }
 public function destroy(string $id){
  $items=array_values(array_filter(self::banners(),fn($item)=>$item['id']!==$id));$this->persist($items);
  return back()->with('success','Banner removed from slider.');
 }
}
