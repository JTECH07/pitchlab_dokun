<?php

namespace Tests\Feature;

use App\Models\GlossaryTerm;
use App\Services\FonPronunciation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CategorizeGlossaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_syllabify_matches_manual_glossary_style(): void
    {
        $this->assertSame('kou-a-bo', FonPronunciation::syllabify('Kouabo'));
        $this->assertSame('a-yi-kun', FonPronunciation::syllabify('Ayikun'));
        $this->assertSame('a-lɔ-nu-zɔ', FonPronunciation::syllabify('Alɔnuzɔ'));
        $this->assertSame('a-gbá-dò', FonPronunciation::syllabify('Agbádò'));
        $this->assertSame('lan-hu-tɛn', FonPronunciation::syllabify('lanhutɛn'));
    }

    public function test_fix_pronunciations_only_touches_imported_terms(): void
    {
        GlossaryTerm::create([
            'local_term' => 'Ayikun', 'language' => 'fon', 'pronunciation' => 'a-yi-kun',
            'definition_fr' => 'Argile', 'category' => 'craft', 'is_active' => true, 'sort_order' => 9,
        ]);
        GlossaryTerm::create([
            'local_term' => 'lanhutɛn', 'language' => 'fon', 'pronunciation' => 'lanhutɛn',
            'definition_fr' => 'abattoir', 'is_active' => true,
        ]);

        $this->assertSame(0, Artisan::call('dokun:fix-glossary-pronunciations'));

        $this->assertEquals('lan-hu-tɛn', GlossaryTerm::where('local_term', 'lanhutɛn')->value('pronunciation'));
        $this->assertEquals('a-yi-kun', GlossaryTerm::where('local_term', 'Ayikun')->value('pronunciation'));
    }

    public function test_categorize_assigns_categories_by_rules(): void
    {
        GlossaryTerm::create([
            'local_term' => 'kede', 'language' => 'fon', 'pronunciation' => 'ke-de',
            'definition_fr' => 'abeille', 'is_active' => true,
        ]);
        GlossaryTerm::create([
            'local_term' => 'zɔn', 'language' => 'fon', 'pronunciation' => 'zɔn',
            'definition_fr' => 'fièvre et maladie', 'is_active' => true,
        ]);

        $this->assertSame(0, Artisan::call('dokun:categorize-glossary'));

        $this->assertEquals('animals', GlossaryTerm::where('local_term', 'kede')->value('category'));
        $this->assertEquals('health', GlossaryTerm::where('local_term', 'zɔn')->value('category'));
    }

    public function test_ai_categorize_reclassifies_general_terms(): void
    {
        GlossaryTerm::create([
            'local_term' => 'lanhutɛn', 'language' => 'fon', 'pronunciation' => 'lan-hu-tɛn',
            'definition_fr' => 'abattoir', 'category' => 'general', 'is_active' => true,
        ]);

        config(['services.gemini.api_key' => 'test-key']);
        Http::fake([
            '*generateContent*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => '{"abattoir": "place"}']]],
                ]],
            ], 200),
        ]);

        $this->assertSame(0, Artisan::call('dokun:categorize-glossary-ai'));
        $this->assertEquals('place', GlossaryTerm::where('local_term', 'lanhutɛn')->value('category'));
    }
}
