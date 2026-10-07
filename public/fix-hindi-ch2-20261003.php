<?php
$key = $_GET['key'] ?? '';
if (!hash_equals('ph-ch2-7f93c1', $key)) { http_response_code(403); exit('forbidden'); }
chdir(dirname(__DIR__));
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
$dir = base_path('ebook/practicing-happiness-hindi-edition/tts');
$ssmlPath = $dir.'/03-happiness-and-circumstances-ssml.txt';
$cleanPath = $dir.'/03-happiness-and-circumstances-clean.txt';
$stamp = date('Ymd-His');
@mkdir($dir.'/backups', 0775, true);
copy($ssmlPath, $dir.'/backups/03-happiness-and-circumstances-ssml.txt.'.$stamp.'.bak');
if (file_exists($cleanPath)) copy($cleanPath, $dir.'/backups/03-happiness-and-circumstances-clean.txt.'.$stamp.'.bak');
$lines = preg_split('/\R/u', file_get_contents($ssmlPath));
$opening = preg_split('/\R/u', file_get_contents('/tmp/hindi_ch2_1.txt'));
$opening = array_slice($opening, 0, 5);
$keep = array_merge($opening, array_slice($lines,1,37), array_slice($lines,44,70), array_slice($lines,160,26), array_slice($lines,192,1));
$keep = array_values(array_filter($keep, fn($x) => !str_starts_with(trim($x), '**')));
$text = implode("\n", $keep);
