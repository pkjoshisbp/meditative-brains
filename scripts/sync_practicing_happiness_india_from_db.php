<?php
chdir('/var/www/clients/client1/web71/web');
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

$bookId = 1;
$dir = base_path('ebook/practicing-happiness-india-edition');
$rows = DB::table('tts_audiobook_chapters')
    ->where('audiobook_id', $bookId)
    ->orderBy('chapter_number')
    ->get();

if ($rows->count() !== 17) {
    throw new RuntimeException("Expected 17 rows for audiobook {$bookId}; found ".$rows->count());
}

foreach ($rows as $row) {
    $logical = ((int)$row->chapter_number) - 1;
    $isIntro = $logical === 0;
    $filename = $isIntro
        ? 'chapter-00-introduction.html'
        : sprintf('chapter-%02d-%s.html', $logical, Str::slug((string)$row->title));

    $existing = $dir.'/'.$filename;
    $subtitle = $isIntro
        ? 'What Happiness Means — and Why You Do Not Have to Wait for It'
        : existingSubtitle($existing);

    $source = trim((string)($row->ssml_content ?: $row->plain_content));
    $paragraphs = narrationParagraphs($source);

    if (!$isIntro && $paragraphs) {
        if (preg_match('/^Chapter\s+(?:One|Two|Three|Four|Five|Six|Seven|Eight|Nine|Ten|Eleven|Twelve|Thirteen|Fourteen|Fifteen|Sixteen|\d+)/iu', strip_tags($paragraphs[0]))) {
            array_shift($paragraphs);
        }
        if ($paragraphs && mb_strlen(strip_tags($paragraphs[0])) < 140 && !preg_match('/[.!?].+[.!?]/u', strip_tags($paragraphs[0]))) {
            $candidate = trim(strip_tags($paragraphs[0]));
            if ($subtitle === '' || similar_text(mb_strtolower($candidate), mb_strtolower($subtitle)) > 20) {
                $subtitle = $candidate;
                array_shift($paragraphs);
            }
        }
    }

    $body = renderBody($paragraphs, $isIntro);
    $numberLabel = $isIntro ? 'Introduction' : 'Chapter '.$logical;
    $displayTitle = $isIntro ? 'Practicing Happiness' : (string)$row->title;

    file_put_contents($existing, pageTemplate($numberLabel, $displayTitle, $subtitle, $body, $isIntro));
    echo $filename."\n";
}

function narrationParagraphs(string $text): array {
    $text = preg_replace('/\[(?:pause|silence):[^\]]+\]/iu', '', $text);
    $text = preg_replace('/\[\/?(?:personality|rate)(?::[^\]]+)?\]/iu', '', $text);
    $text = str_replace('\\:', ':', $text);
    // Adapt audiobook narration to visual reading without changing the DB source.
    $text = str_ireplace([
        'What you are about to hear',
        'This audiobook has seventeen chapters',
        'as you listen to these words',
        'Now listen carefully',
        'Listen carefully',
        'Listen slowly'
    ], [
        'What you are about to read',
        'This book has seventeen chapters',
        'as you read these words',
        'Now read these reminders carefully',
        'Read carefully',
        'Read slowly'
    ], $text);
    $text = preg_replace("/\r\n?|\n/u", "\n", $text);
    $parts = preg_split('/\n\s*\n/u', trim($text)) ?: [];
    $out = [];
    foreach ($parts as $p) {
        $p = trim(preg_replace('/[ \t]+/u', ' ', $p));
        if ($p !== '') $out[] = inlineMarkup($p);
    }
    return $out;
}

function inlineMarkup(string $text): string {
    $safe = htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $safe = preg_replace('/\*\*(.+?)\*\*/su', '<strong>$1</strong>', $safe);
    $safe = preg_replace('/(?<!\*)\*([^*]+?)\*(?!\*)/su', '<em>$1</em>', $safe);
    $safe = preg_replace('/\n/u', '<br>', $safe);
    return $safe;
}

function renderBody(array $paras, bool $isIntro): string {
    $html = [];
    $conditioning = false;
    $storyOpen = false;

    if (!$isIntro && count($paras) >= 4) {
        $html[] = '<div class="story-box"><h4>Real-Life Example</h4>';
        $storyOpen = true;
    }

    foreach ($paras as $i => $p) {
        $plain = trim(strip_tags(str_replace('<br>', ' ', $p)));

        if (!$isIntro && $storyOpen && $i >= 7) {
            $html[] = '</div>';
            $storyOpen = false;
        }

        if (!$conditioning && preg_match('/conditioning (?:reminders|statements)/iu', $plain)) {
            if ($storyOpen) { $html[] = '</div>'; $storyOpen = false; }
            $conditioning = true;
            $html[] = '<div class="conditioning-section"><h2>Conditioning Practice</h2>';
        }

        if (preg_match('/^(Step\s+(?:One|Two|Three|Four|Five|Six|Seven|Eight|Nine|Ten)|Practice\s+\d+|Week\s+\d+)/iu', $plain)) {
            $html[] = '<h3>'.$p.'</h3>';
        } elseif (preg_match('/^&quot;.*&quot;$/su', $p) || preg_match('/^[“"].*[”"]$/su', $plain)) {
            $html[] = '<blockquote>'.$p.'</blockquote>';
        } elseif (mb_strlen($plain) < 90 && preg_match('/[:?]$/u', $plain)) {
            $html[] = '<h2>'.$p.'</h2>';
        } else {
            $html[] = '<p>'.$p.'</p>';
        }
    }

    if ($storyOpen) $html[] = '</div>';
    if ($conditioning) $html[] = '</div>';
    return implode("\n", $html);
}

function existingSubtitle(string $file): string {
    if (!is_file($file)) return '';
    $html = file_get_contents($file);
    if (preg_match('/<div class="chapter-subtitle">\s*(.*?)\s*<\/div>/su', $html, $m)) {
        return trim(html_entity_decode(strip_tags($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }
    return '';
}

function pageTemplate(string $number, string $title, string $subtitle, string $body, bool $isIntro): string {
    $prev = $isIntro ? 'index.html' : null;
    return '<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>'.htmlspecialchars($number.' - '.$title.' — Practicing Happiness | India Edition', ENT_QUOTES).'</title>
<style>
*{box-sizing:border-box}body{font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Tahoma,sans-serif;background:#fdf8f2;color:#2c2c2c;margin:0;line-height:1.85}.page-wrapper{max-width:820px;margin:0 auto;padding:40px 30px 80px}.book-header{text-align:center;border-bottom:2px solid #c8a96e;padding-bottom:28px;margin-bottom:42px}.book-title{font-size:12px;letter-spacing:3px;text-transform:uppercase;color:#8a7355}.chapter-number{font-size:40px;font-weight:300;color:#c8a96e;line-height:1.15;margin:8px 0}.chapter-title{font-size:30px;font-weight:700;color:#1a1a2e;margin:6px 0}.chapter-subtitle{font-size:18px;color:#6b6b6b;font-style:italic}p{font-size:18px;margin:0 0 18px}h2{font-size:22px;color:#1a1a2e;margin:42px 0 15px;border-left:4px solid #c8a96e;padding-left:14px}h3{font-size:18px;color:#3a3a5c;margin:30px 0 12px}.story-box{background:#f5ede0;border:1px solid #d4a96a;border-radius:8px;padding:26px 30px;margin:34px 0}.story-box h4{text-transform:uppercase;letter-spacing:2px;color:#a07840;margin:0 0 14px}.conditioning-section{background:#1a1a2e;color:#f5e6c8;padding:34px 32px;border-radius:8px;margin:44px 0}.conditioning-section h2,.conditioning-section p,.conditioning-section h3{color:#f5e6c8}.conditioning-section h2{border-left-color:#c8a96e}blockquote{border-left:5px solid #c8a96e;margin:28px 0;padding:18px 24px;background:#fffbf4;font-size:18px;font-style:italic;color:#3a3a3a}.nav-links{display:flex;justify-content:space-between;gap:16px;margin-top:48px;padding-top:24px;border-top:1px solid #e3d7c4}.nav-links a{color:#8a6a2e;text-decoration:none;font-weight:600}@media(max-width:640px){.page-wrapper{padding:24px 14px 56px}.chapter-number{font-size:30px}.chapter-title{font-size:24px}.chapter-subtitle{font-size:16px}p{font-size:16.5px;line-height:1.75}.story-box,.conditioning-section{padding:20px 18px;margin:28px 0}h2{font-size:19px;margin-top:32px}blockquote{font-size:16px;padding:15px 18px}}
</style>
</head>
<body><div class="page-wrapper">
<div class="book-header"><div class="book-title">Practicing Happiness | India Edition</div><div class="chapter-number">'.htmlspecialchars($number).'</div><div class="chapter-title">'.htmlspecialchars($title).'</div><div class="chapter-subtitle">'.htmlspecialchars($subtitle).'</div></div>
'.$body.'
<div class="nav-links"><a href="index.html">← Table of Contents</a></div>
</div></body></html>';
}
