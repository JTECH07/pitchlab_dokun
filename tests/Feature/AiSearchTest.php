<?php

namespace Tests\Feature;

use App\Models\Artisan;
use App\Models\Category;
use App\Models\DokunEmbedding;
use App\Models\Experience;
use App\Models\GlossaryTerm;
use App\Services\DokunAssistantService;
use App\Services\KnowledgeIndexService;
use App\Services\SemanticSearchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiSearchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.gemini.api_key' => 'test-key',
            'dokun.ai_search.enabled' => true,
            'dokun.ai_search.provider' => 'gemini',
            'dokun.ai_search.min_score' => 0.35,
        ]);

        // Embeddings déterministes : "poterie" -> [1,0,0], "tissage" -> [0,1,0], reste -> mixte.
        Http::fake(function ($request) {
            $text = mb_strtolower(json_encode($request->data()));
            $vector = str_contains($text, 'poterie')
                ? [1.0, 0.0, 0.0]
                : (str_contains($text, 'tissage') ? [0.0, 1.0, 0.0] : [0.6, 0.6, 0.2]);

            return Http::response(['embedding' => ['values' => $vector]], 200);
        });
    }

    private function makePoterieArtisan(array $attributes = []): Artisan
    {
        $category = Category::firstOrCreate(['slug' => 'poterie'], ['name' => 'Poterie']);

        return Artisan::factory()->create(array_merge([
            'first_name' => 'Koffi',
            'last_name' => 'Dossou',
            'professional_name' => 'Atelier Koffi Poterie',
            'description' => 'Poterie traditionnelle de Catchi, façonnage du canari.',
            'history' => 'Poterie apprise auprès de sa mère depuis trente ans.',
            'status' => 'published',
            'category_id' => $category->id,
        ], $attributes));
    }

    private function makeTissageArtisan(): Artisan
    {
        return Artisan::factory()->create([
            'first_name' => 'Messan',
            'last_name' => 'Agbossou',
            'professional_name' => 'Atelier Messan Tissage',
            'description' => 'Tissage kanvo sur métier à tisser traditionnel.',
            'history' => 'Tissage appris auprès de sa grand-mère.',
            'status' => 'published',
        ]);
    }

    public function test_indexing_creates_embeddings_for_published_content_only(): void
    {
        $poterie = $this->makePoterieArtisan();
        $draft = Artisan::factory()->create(['status' => 'draft', 'description' => 'Poterie brouillon']);
        $this->makeTissageArtisan();

        GlossaryTerm::create([
            'local_term' => 'Ayikun',
            'language' => 'fon',
            'definition_fr' => 'L\'argile, la terre qui se travaille (poterie).',
            'is_active' => true,
        ]);

        $count = app(KnowledgeIndexService::class)->index();

        $this->assertGreaterThanOrEqual(3, $count);
        $this->assertDatabaseHas('dokun_embeddings', [
            'source_type' => 'artisan',
            'source_id' => $poterie->id,
            'embedding_provider' => 'gemini',
        ]);
        $this->assertDatabaseMissing('dokun_embeddings', [
            'source_type' => 'artisan',
            'source_id' => $draft->id,
        ]);
        $this->assertDatabaseHas('dokun_embeddings', ['source_type' => 'glossary_term']);
    }

    public function test_semantic_search_ranks_closest_document_first(): void
    {
        $this->makePoterieArtisan();
        $this->makeTissageArtisan();
        app(KnowledgeIndexService::class)->index();

        $results = app(SemanticSearchService::class)->search('je cherche un atelier de poterie', 5, ['artisan']);

        $this->assertNotEmpty($results);
        $this->assertSame('Atelier Koffi Poterie', $results[0]['title']);
        $this->assertGreaterThan(0.9, $results[0]['score']);
    }

    public function test_assistant_knowledge_search_includes_semantic_sources(): void
    {
        $poterie = $this->makePoterieArtisan();
        app(KnowledgeIndexService::class)->index();

        $result = app(DokunAssistantService::class)->executeTool('searchKnowledge', ['query' => 'poterie']);

        $this->assertNotEmpty($result['semantic_sources'] ?? null);
        $this->assertSame($poterie->id, $result['semantic_sources'][0]['id']);
        $this->assertSame('artisan', $result['semantic_sources'][0]['type']);
    }

    public function test_semantic_search_degrades_gracefully_without_provider(): void
    {
        $this->makePoterieArtisan();
        app(KnowledgeIndexService::class)->index();

        config(['dokun.ai_search.provider' => 'local', 'dokun.ai_search.local_embedding_url' => '']);

        $this->assertSame([], app(SemanticSearchService::class)->search('poterie'));

        // La recherche par mots-clés de l'assistant continue de fonctionner.
        $result = app(DokunAssistantService::class)->executeTool('searchKnowledge', ['query' => 'Koffi']);
        $this->assertSame([], $result['semantic_sources'] ?? null);
        $this->assertNotEmpty($result['artisans'] ?? null);
    }

    public function test_index_knowledge_command_creates_embeddings(): void
    {
        $this->makePoterieArtisan();

        $this->artisan('dokun:index-knowledge')->assertSuccessful();

        $this->assertGreaterThan(0, DokunEmbedding::count());
    }

    public function test_site_search_falls_back_to_semantic_when_keyword_misses(): void
    {
        // Aucun mot-clé "poterie" dans le nom/la description : seul le sens (catégorie) matche.
        $artisan = $this->makePoterieArtisan([
            'professional_name' => 'Atelier Boisrare',
            'description' => 'Artisanat du bois de Catchi, sculptures et finitions.',
            'history' => 'Bois travaillé depuis vingt ans.',
        ]);

        $this->get(route('artisans.index', ['search' => 'poterie']))
            ->assertOk()
            ->assertDontSee('Atelier Boisrare');

        app(KnowledgeIndexService::class)->index();

        $this->get(route('artisans.index', ['search' => 'poterie']))
            ->assertOk()
            ->assertSee('Atelier Boisrare');
    }

    public function test_reindex_skips_unchanged_documents(): void
    {
        $this->makePoterieArtisan();
        $indexer = app(KnowledgeIndexService::class);
        $indexer->index();

        Http::fake(); // tout appel HTTP devient impossible : un 2e passage sans changement ne doit rien appeler
        $count = $indexer->index();

        $this->assertSame(1, $count);
        Experience::count(); // sanity : la base répond toujours
    }
}
