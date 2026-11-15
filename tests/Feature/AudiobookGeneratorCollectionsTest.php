<?php

namespace Tests\Feature;

use App\Livewire\Admin\AudioBookGenerator;
use App\Models\TtsAudiobook;
use App\Services\AudiobookCollectionGrouping;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{Bus, DB, Http, Schema, Storage};
use Tests\TestCase;

class AudiobookGeneratorCollectionsTest extends TestCase
{
    private string $editorialRoot;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default' => 'generator_collections_test',
            'database.connections.generator_collections_test' => [
                'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
            ],
            'cache.default' => 'array', 'session.driver' => 'array',
        ]);
        DB::purge('generator_collections_test');
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        Storage::fake('local');
        Http::preventStrayRequests();
        Bus::fake();

        Schema::create('product_categories', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->integer('sort_order');
            $t->boolean('is_audiobook_collection');
        });
        Schema::create('products', function (Blueprint $t) {
            $t->id(); $t->integer('category_id')->nullable();
            $t->integer('linked_audiobook_id')->nullable(); $t->boolean('is_bundle');
            $t->integer('sort_order');
        });
        Schema::create('tts_audiobooks', function (Blueprint $t) {
            $t->id();
            foreach ((new TtsAudiobook)->getFillable() as $field) {
                $t->text($field)->nullable();
            }
            $t->timestamps();
        });

        Schema::create('tts_audiobook_chapters', function (Blueprint $t) {
            $t->id(); $t->integer('audiobook_id'); $t->integer('chapter_number');
            foreach (['title', 'plain_content', 'ssml_content', 'chunk_manifest', 'status', 'audio_path', 'audio_url'] as $field) {
                $t->text($field)->nullable();
            }
            $t->timestamps();
        });

        $this->editorialRoot = Storage::disk('local')->path('editorial');
        Storage::disk('local')->put('editorial/catalogue.json', json_encode([
            'groups' => [[
                'name' => 'Old category name', 'category_id' => 8, 'order' => 1,
                'titles' => [
                    ['editions' => [['id' => 19], ['id' => 20]]],
                    ['editions' => [['id' => 25]]],
                ],
            ]],
        ]));
        Storage::disk('local')->put('editorial/core-practice-collection/collection-plan.json', json_encode([
            'name' => 'Core Practice', 'publication_status' => 'unpublished',
            'titles' => [['editions' => [['id' => 59], ['id' => 60]]]],
        ]));
        DB::table('product_categories')->insert([
            ['id' => 8, 'name' => 'Confidence & Growth', 'sort_order' => 1, 'is_audiobook_collection' => 1],
            ['id' => 9, 'name' => 'Calm', 'sort_order' => 2, 'is_audiobook_collection' => 1],
            ['id' => 7, 'name' => 'Audio Books', 'sort_order' => 0, 'is_audiobook_collection' => 0],
        ]);
        foreach ([19, 20] as $id) {
            DB::table('products')->insert([
                'category_id' => 8, 'linked_audiobook_id' => $id,
                'is_bundle' => false, 'sort_order' => 1,
            ]);
        }
        $this->app->instance(AudiobookCollectionGrouping::class, new AudiobookCollectionGrouping($this->editorialRoot));
    }

    private function book(int $id, string $title, string $language = 'en-IN'): void
    {
        DB::table('tts_audiobooks')->insert([
            'id' => $id, 'book_title' => $title, 'book_author' => 'Author',
            'language' => $language,
            'variant_name' => $language === 'en-IN' ? 'English India' : 'English US',
            'public_speaker_name' => $language === 'en-IN' ? 'Rohan' : 'Ryan',
            'speaker' => 'test', 'engine' => 'azure',
            'prosody_rate' => 'medium', 'prosody_pitch' => 'medium', 'prosody_volume' => '110%',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function makeGenerator(): AudioBookGenerator
    {
        $this->book(19, 'First');
        $this->book(20, 'First', 'en-US');
        $this->book(25, 'Second');
        $this->book(99, 'Legacy');
        $component = new AudioBookGenerator();
        (new \ReflectionMethod($component, 'loadSavedBooksList'))->invoke($component);
        return $component;
    }

    public function test_database_assignments_override_editorial_data_and_rename_fallback_members(): void
    {
        $service = $this->app->make(AudiobookCollectionGrouping::class);
        $map = $service->membershipByBookId();
        $this->assertSame('Confidence & Growth', $map[19]['collection_name']);
        $this->assertSame('Confidence & Growth', $map[25]['collection_name']);
        $this->assertSame(2, $map[25]['title_order']);
        DB::table('products')->where('linked_audiobook_id', 19)->update(['category_id' => 9, 'sort_order' => 20]);
        $map = $service->membershipByBookId();
        $this->assertSame('category:9', $map[19]['collection_key']);
        $this->assertSame('Calm', $map[19]['collection_name']);
        $this->assertSame(20, $map[19]['title_order']);
    }

    public function test_moving_to_non_collection_does_not_restore_stale_editorial_membership(): void
    {
        DB::table('products')->where('linked_audiobook_id', 19)->update(['category_id' => 7]);
        $map = $this->app->make(AudiobookCollectionGrouping::class)->membershipByBookId();
        $this->assertArrayNotHasKey(19, $map);
        $this->assertSame('category:8', $map[20]['collection_key']);
    }

    public function test_unpublished_core_plan_is_available_without_creating_products(): void
    {
        $before = DB::table('products')->count();
        $map = $this->app->make(AudiobookCollectionGrouping::class)->membershipByBookId();
        $this->assertSame('editorial:core-practice-collection', $map[59]['collection_key']);
        $this->assertSame('Core Practice', $map[60]['collection_name']);
        $this->assertSame($before, DB::table('products')->count());
        Bus::assertNothingDispatched();
    }

    public function test_missing_or_malformed_plans_keep_database_members_and_standalone_books_visible(): void
    {
        Storage::disk('local')->put('editorial/catalogue.json', 'not JSON');
        Storage::disk('local')->delete('editorial/core-practice-collection/collection-plan.json');
        $component = $this->makeGenerator();
        $data = $component->render()->getData();
        $ids = collect($data['collectionGroups'])->flatMap(fn ($group) => $group['variants'])->pluck('id')->all();
        $this->assertEqualsCanonicalizing([19, 20, 25, 99], $ids);
        $this->assertCount(4, array_unique($ids));
        $this->assertSame('standalone', collect($data['collectionGroups'])->last()['key']);
    }

    public function test_filter_preserves_open_draft_and_loaded_book_and_clears_hidden_bulk_selection(): void
    {
        $component = $this->makeGenerator();
        $draft = [['id' => 1, 'title' => 'Unchanged draft', 'plain_content' => 'Keep me',
            'ssml_content' => 'Keep me', 'speech_chars' => 7, 'status' => 'pending']];
        $component->chapters = $draft;
        $component->savedBookId = 99;
        $component->bookTitle = 'Unsaved title';
        $component->selectedVariantIds = [99];
        $component->collectionFilter = 'category:8';
        $component->updatedCollectionFilter();
        $data = $component->render()->getData();
        $this->assertSame($draft, $component->chapters);
        $this->assertSame(99, $component->savedBookId);
        $this->assertSame('Unsaved title', $component->bookTitle);
        $this->assertSame([], $component->selectedVariantIds);
        $this->assertSame(2, $data['visibleBookCount']);
        $this->assertSame(3, $data['visibleNarrationCount']);
        $this->assertFalse($data['selectedBookVisible']);
        $this->assertSame('standalone', $data['loadedSavedVariant']['collection_key']);
        $this->assertSame([19, 20, 25], array_column($data['visibleCollectionGroups'][0]['variants'], 'id'));
        $this->assertSame(3, collect($data['visibleSavedBooks'])->sum(fn ($group) => count($group['variants'])));
        Bus::assertNothingDispatched();
    }

    public function test_picker_names_collection_book_and_voice_and_marks_loaded_book_outside_filter(): void
    {
        $component = $this->makeGenerator();
        $component->collectionFilter = 'category:8';
        $component->savedBookId = 99;
        $data = $component->render()->getData();
        $html = view('livewire.admin.audiobook-collection-picker', $data + [
            'collectionFilter' => $component->collectionFilter,
            'savedBookId' => $component->savedBookId,
        ])->render();
        $text = preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html)));
        $this->assertStringContainsString('optgroup label="Confidence &amp; Growth"', $html);
        $this->assertStringContainsString('1. First — English India | en-IN | Rohan', $text);
        $this->assertStringContainsString('1. First — English US | en-US | Ryan', $text);
        $this->assertStringContainsString('2. Second — English India', $text);
        $this->assertStringContainsString('loaded book belongs to another collection', $text);
        $this->assertStringNotContainsString('<option value="99"', $html);
        $this->assertStringNotContainsString('<option value="59"', $html);
        $this->assertStringContainsString('Generation buttons apply to the loaded narration', $text);
    }

    public function test_display_numbers_follow_title_order_instead_of_using_sort_values_as_ordinals(): void
    {
        $variant = fn ($id, $title, $order, $language) => [
            'id' => $id, 'book_title' => $title, 'title_order' => $order,
            'language' => $language, 'label' => $language,
            'collection_key' => 'category:9', 'collection_name' => 'Calm', 'collection_order' => 2,
        ];
        $groups = $this->app->make(AudiobookCollectionGrouping::class)->groups([
            ['variants' => [
                $variant(3, 'Later', 50, 'en-IN'),
                $variant(2, 'Earlier', 10, 'en-US'),
                $variant(1, 'Earlier', 10, 'en-IN'),
            ]],
        ]);
        $this->assertSame([1, 2, 3], array_column($groups[0]['variants'], 'id'));
        $this->assertSame([1, 1, 2], array_column($groups[0]['variants'], 'collection_position'));
        $this->assertSame(2, $groups[0]['books_count']);
    }
    public function test_full_livewire_screen_filters_and_loads_without_switching_or_generating_on_filter_change(): void
    {
        $this->makeGenerator();
        $this->book(59, 'Core First');
        $this->book(60, 'Core First', 'en-US');
        $this->mock(\App\Services\AzureVoiceCatalogService::class, function ($mock) {
            $mock->shouldReceive('languages')->andReturn(['en-IN', 'en-US']);
            $mock->shouldReceive('speakerNamesForLanguage')->andReturn(['test']);
            $mock->shouldReceive('metadata')->andReturn([
                'styles' => [], 'roles' => [], 'personalities' => [], 'scenarios' => [],
            ]);
        });
        $this->mock(\App\Services\BackgroundMusicService::class, function ($mock) {
            $mock->shouldReceive('availableTrackNames')->andReturn([]);
        });
        DB::table('tts_audiobook_chapters')->insert([
            'audiobook_id' => 19, 'chapter_number' => 1, 'title' => 'Opening',
            'plain_content' => 'Fixture text.', 'ssml_content' => 'Fixture text. [pause:600]',
            'status' => 'pending', 'created_at' => now(), 'updated_at' => now(),
        ]);
        \Livewire\Livewire::test(AudioBookGenerator::class)
            ->assertSee('Book and narration')
            ->set('collectionFilter', 'category:8')
            ->assertSeeText('First')
            ->assertDontSeeText('Legacy')
            ->call('loadBook', 19)
            ->assertSet('savedBookId', 19)
            ->assertSet('bookTitle', 'First')
            ->set('bookTitle', 'Unsaved edited title')
            ->set('collectionFilter', 'editorial:core-practice-collection')
            ->assertSeeText('Core First')
            ->assertSeeText('loaded book belongs to another collection')
            ->assertSet('savedBookId', 19)
            ->assertSet('bookTitle', 'Unsaved edited title');
        Bus::assertNothingDispatched();
    }

    public function test_chapter_title_input_follows_chapter_and_book_identity_without_renaming_saved_content(): void
    {
        $this->makeGenerator();
        $this->mock(\App\Services\AzureVoiceCatalogService::class, function ($mock) {
            $mock->shouldReceive('languages')->andReturn(['en-IN', 'en-US']);
            $mock->shouldReceive('speakerNamesForLanguage')->andReturn(['test']);
            $mock->shouldReceive('metadata')->andReturn([
                'styles' => [], 'roles' => [], 'personalities' => [], 'scenarios' => [],
            ]);
        });
        $this->mock(\App\Services\BackgroundMusicService::class, function ($mock) {
            $mock->shouldReceive('availableTrackNames')->andReturn([]);
        });
        foreach ([[19, 1, 'Opening'], [19, 2, 'Second chapter'], [25, 1, 'Other book opening']] as [$book, $number, $title]) {
            DB::table('tts_audiobook_chapters')->insert([
                'audiobook_id' => $book, 'chapter_number' => $number, 'title' => $title,
                'plain_content' => $title . ' text.', 'ssml_content' => $title . ' text. [pause:600]',
                'status' => 'pending', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        $input = function ($html) {
            $dom = new \DOMDocument();
            $dom->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);
            return (new \DOMXPath($dom))->query('//input[@aria-label="Chapter title"]')->item(0);
        };
        $test = \Livewire\Livewire::test(AudioBookGenerator::class)->call('loadBook', 19);
        $first = $input($test->html());
        $this->assertSame('Opening', $first->getAttribute('value'));
        $test->call('setActiveChapter', 2)->assertSeeText('Chapter 2 of 2 in First');
        $second = $input($test->html());
        $this->assertSame('Second chapter', $second->getAttribute('value'));
        $this->assertNotSame($first->getAttribute('wire:key'), $second->getAttribute('wire:key'));
        $test->set('chapters.1.title', 'Unsaved chapter title');
        $this->assertSame('Unsaved chapter title', $input($test->html())->getAttribute('value'));
        $this->assertSame('Second chapter', DB::table('tts_audiobook_chapters')->where('audiobook_id', 19)->where('chapter_number', 2)->value('title'));
        $test->call('loadBook', 25)->assertSeeText('Chapter 1 of 1 in Second');
        $other = $input($test->html());
        $this->assertSame('Other book opening', $other->getAttribute('value'));
        $this->assertNotSame($first->getAttribute('wire:key'), $other->getAttribute('wire:key'));
        Bus::assertNothingDispatched();
    }

}
