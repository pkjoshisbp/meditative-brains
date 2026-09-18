<?php

namespace Tests\Unit;

use App\Livewire\Admin\MotivationMessageForm;
use PHPUnit\Framework\TestCase;

class TtsPlainTextSanitizerTest extends TestCase
{
    public function test_it_removes_tts_and_emphasis_markup_but_keeps_readable_text(): void
    {
        $input = <<<'TEXT'
What is your mind rehearsing right now? [pause:500] If you keep repeating it, **is it a pattern you want to strengthen?**
Notice the [style:cheerful]*current thought*[/style] without fighting it. [silence:500]
TEXT;

        $this->assertSame(
            "What is your mind rehearsing right now? If you keep repeating it, is it a pattern you want to strengthen?\nNotice the current thought without fighting it.",
            MotivationMessageForm::sanitizePlainTextMarkup($input)
        );
    }

    public function test_it_removes_ssml_html_entities_and_supported_custom_wrappers(): void
    {
        $input = '<speak>Slow&nbsp;[rate:-20%]and [pitch:high]steady[/pitch][/rate]. <break time="500ms"/> `Focus`.</speak>';

        $this->assertSame(
            'Slow and steady. Focus.',
            MotivationMessageForm::sanitizePlainTextMarkup($input)
        );
    }
}
