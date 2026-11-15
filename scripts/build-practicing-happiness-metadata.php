<?php
require __DIR__.'/../vendor/autoload.php';
$app=require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$editions=[
  'en-in'=>['audio'=>1,'html'=>'ebook/practicing-happiness-india-edition/practicing-happiness-complete-reader.html'],
  'hi'=>['audio'=>18,'html'=>'ebook/practicing-happiness-hindi-edition/practicing-happiness-complete-reader.html'],
  'en-us'=>['audio'=>null,'html'=>'ebook/practicing-happiness-us-edition/practicing-happiness-complete-reader.html'],
];
$result=[];
foreach($editions as $locale=>$info){
  $html=file_get_contents(base_path($info['html']));
  $doc=new DOMDocument();
  libxml_use_internal_errors(true);
  $doc->loadHTML('<?xml encoding="UTF-8">'.$html);
  libxml_clear_errors();
  $xpath=new DOMXPath($doc);
  foreach($xpath->query('//style|//script|//nav') as $node){$node->parentNode?->removeChild($node);}
  $body=$xpath->query('//body')->item(0);
  $plain=preg_replace('/\s+/u',' ', $body?->textContent??'');
  $words=preg_match_all('/[\p{L}\p{N}]+/u',$plain);
  $headings=[];
  foreach($xpath->query('//*[contains(concat(" ",normalize-space(@class)," ")," chapter-section ")]') as $section){
    $titleNode=(new DOMXPath($doc))->query('.//*[contains(concat(" ",normalize-space(@class)," ")," chapter-title ")]',$section)->item(0);
    if($titleNode){$headings[]=trim($titleNode->textContent);}
  }
  $sectionCount=$xpath->query('//*[contains(concat(" ",normalize-space(@class)," ")," chapter-section ")]')->length;
  $result[$locale]=['word_count'=>$words,'reading_section_count'=>$sectionCount,'reading_chapters'=>$headings,'audio_chapters'=>[],'audio_total_seconds'=>0];
  if($info['audio']){
    $book=App\Models\TtsAudiobook::with('chapters')->findOrFail($info['audio']);
    $security=app(App\Services\AudioSecurityService::class);
    foreach($book->chapters as $chapter){
      if(!$chapter->audio_path || !Illuminate\Support\Facades\Storage::disk('local')->exists($chapter->audio_path)){continue;}
      $tmp=tempnam(sys_get_temp_dir(),'mf_duration_');
      try{
        file_put_contents($tmp,$security->decryptAudio($chapter->audio_path));
        chmod($tmp,0600);
        $cmd='ffprobe -v error -show_entries format=duration -of default=noprint_wrappers=1:nokey=1 '.escapeshellarg($tmp);
        $seconds=max(0,(int)round((float)trim((string)shell_exec($cmd))));
        $result[$locale]['audio_chapters'][]=['number'=>$chapter->chapter_number,'title'=>$chapter->title,'seconds'=>$seconds];
        $result[$locale]['audio_total_seconds']+=$seconds;
        echo $locale.' '.$chapter->chapter_number.' '.gmdate('H:i:s',$seconds)."\n";
      }finally{if(is_file($tmp))unlink($tmp);}
    }
  }
}
$path=storage_path('app/practicing-happiness-metadata.json');
file_put_contents($path,json_encode($result,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));
chmod($path,0644);
echo "Saved metadata: ".$path."\n";
