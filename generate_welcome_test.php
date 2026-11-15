<?php
require __DIR__.'/vendor/autoload.php';
require __DIR__.'/bootstrap/app.php';
app(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$text=file_get_contents(__DIR__.'/welcome_test_text.txt');
try {
 $result=app(App\Services\TtsAudioGeneratorService::class)->generateForMessage($text,[
 'engine'=>'azure','language'=>'en-IN','speaker'=>'en-IN-RehaanNeural','prosodyRate'=>'-5%','category'=>'welcome-happiness-test-700ms']);
 $destination=public_path('audio/welcome/happiness-rehaan-slower-test.m4a');
 copy($result['absolutePath'],$destination);
 echo 'Created '.filesize($destination).' bytes'.PHP_EOL;
} catch(Throwable $e){echo 'Error '.$e->getMessage().PHP_EOL;exit(1);}
