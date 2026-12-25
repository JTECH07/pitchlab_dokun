<?php

namespace App\Services;

use App\Models\Artisan;
use App\Models\CulturalRoute;
use App\Models\DokunEmbedding;
use App\Models\Experience;
use App\Models\GlossaryTerm;
use App\Models\SavoirFaire;
use App\Models\Story;
use App\Services\AiSearch\EmbeddingProviderFactory;

class KnowledgeIndexService
{
    private const MAX_CHUNK_CHARS = 1000;

    /**
     * Documents indexables : un par entité publiée/active.
     *
     * @return array<int, array{source_type:string, source_id:int, title:?string, content:string}>
     */
    public function documents(): array
    {
        $documents = [];

        Artisan::where('status', 'published')
            ->with(['category', 'savoirFaires'])
            ->get()
            ->each(function (Artisan $artisan) use (&$documents) {
                $name = trim($artisan->first_name . ' ' . $artisan->last_name);
                $documents[] = [
                    'source_type' => 'artisan',
                    'source_id' => $artisan->id,
                    'title' => $artisan->professional_name ?: $name,
                    'content' => $this->joinParts([
                        $artisan->professional_name ?: $name,
                        $artisan->category?->name,
                        $artisan->savoirFaires->pluck('name')->implode(', '),
                        $artisan->description,
                        $artisan->history,
                        $artisan->address,
                    ]),
                ];
            });

        SavoirFaire::with('category')->get()->each(function (SavoirFaire $savoirFaire) use (&$documents) {
            $documents[] = [
                'source_type' => 'savoir_faire',
                'source_id' => $savoirFaire->id,
                'title' => $savoirFaire->name,
                'content' => $this->joinParts([
                    $savoirFaire->name,
                    $savoirFaire->category?->name,
                    $savoirFaire->description,
                ]),
            ];
        });

        Experience::where('is_published', true)
            ->with('artisan.category')
            ->get()
            ->each(function (Experience $experience) use (&$documents) {
                $documents[] = [
                    'source_type' => 'experience',
                    'source_id' => $experience->id,
                    'title' => $experience->title,
                    'content' => $this->joinParts([
                        $experience->title,
                        $experience->summary,
                        $experience->artisan ? trim($experience->artisan->first_name . ' ' . $experience->artisan->last_name) : null,
                        $experience->artisan?->category?->name,
                    ]),
                ];
            });

        GlossaryTerm::active()->get()->each(function (GlossaryTerm $term) use (&$documents) {
            $documents[] = [
                'source_type' => 'glossary_term',
                'source_id' => $term->id,
                'title' => $term->local_term,
                'content' => $this->joinParts([
                    $term->local_term,
                    $term->language,
                    $term->pronunciation,
                    $term->definition_fr,
                    $term->definition_en,
                    $term->context_fr,
                    $term->context_en,
                ]),
            ];
        });

        Story::where('is_published', true)
            ->with('artisan')
            ->get()
            ->each(function (Story $story) use (&$documents) {
                $documents[] = [
                    'source_type' => 'story',
                    'source_id' => $story->id,
                    'title' => $story->title,
                    'content' => $this->joinParts([
                        $story->title,
                        $story->summary,
                        $story->artisan ? trim($story->artisan->first_name . ' ' . $story->artisan->last_name) : null,
                    ]),
                ];
            });

        CulturalRoute::where('is_published', true)
            ->with('steps')
            ->get()
            ->each(function (CulturalRoute $route) use (&$documents) {
                $documents[] = [
                    'source_type' => 'cultural_route',
                    'source_id' => $route->id,
                    'title' => $route->title,
                    'content' => $this->joinParts([
                        $route->title,
                        $route->summary,
                        $route->description,
                        'Étapes : ' . $route->steps->map(fn ($s) => $s->display_title)->filter()->implode(' → '),
                    ]),
                ];
            });

        return $documents;
    }

    /**
     * Indexe (ou ré-indexe si le contenu a changé) tous les documents.
     * Retourne le nombre de chunks présents en base après indexation.
     */
    public function index(bool $force = false): int
    {
        $provider = EmbeddingProviderFactory::make();
        $seen = [];

        foreach ($this->documents() as $document) {
            $key = $document['source_type'] . ':' . $document['source_id'];
            $seen[$key] = true;

            $existing = DokunEmbedding::where('source_type', $document['source_type'])
                ->where('source_id', $document['source_id'])
                ->get()
                ->keyBy('chunk_index');

            $chunks = $this->chunk($document['content']);

            foreach ($chunks as $i => $chunk) {
                $hash = hash('sha256', $chunk);
                $current = $existing->get($i);

                if (! $force && $current && $current->content_hash === $hash
                    && $current->embedding_provider === $provider->name()
                    && $current->embedding_model === $provider->modelName()) {
                    continue;
                }

                DokunEmbedding::updateOrCreate(
                    [
                        'source_type' => $document['source_type'],
                        'source_id' => $document['source_id'],
                        'chunk_index' => $i,
                    ],
                    [
                        'title' => $document['title'],
                        'content' => $chunk,
                        'content_hash' => $hash,
                        'embedding' => $provider->embed($chunk, 'RETRIEVAL_DOCUMENT'),
                        'embedding_provider' => $provider->name(),
                        'embedding_model' => $provider->modelName(),
                    ]
                );
            }

            DokunEmbedding::where('source_type', $document['source_type'])
                ->where('source_id', $document['source_id'])
                ->where('chunk_index', '>=', count($chunks))
                ->delete();
        }

        // Purge des sources disparues (entité dépubliée/supprimée).
        DokunEmbedding::get(['source_type', 'source_id'])
            ->groupBy(fn ($e) => $e->source_type . ':' . $e->source_id)
            ->keys()
            ->reject(fn ($k) => isset($seen[$k]))
            ->each(function ($k) {
                [$type, $id] = explode(':', $k);
                DokunEmbedding::where('source_type', $type)->where('source_id', (int) $id)->delete();
            });

        return DokunEmbedding::count();
    }

    /** Découpe un texte en chunks <= ~1000 caractères sur les frontières de phrases. */
    public function chunk(string $text): array
    {
        $text = trim(preg_replace('/\s+/', ' ', $text) ?? '');
        if ($text === '') {
            return [];
        }
        if (mb_strlen($text) <= self::MAX_CHUNK_CHARS) {
            return [$text];
        }

        $sentences = preg_split('/(?<=[.!?…])\s+/', $text) ?: [$text];
        $chunks = [];
        $current = '';

        foreach ($sentences as $sentence) {
            while (mb_strlen($sentence) > self::MAX_CHUNK_CHARS) {
                if ($current !== '') {
                    $chunks[] = $current;
                    $current = '';
                }
                $chunks[] = mb_substr($sentence, 0, self::MAX_CHUNK_CHARS);
                $sentence = mb_substr($sentence, self::MAX_CHUNK_CHARS);
            }

            $candidate = $current === '' ? $sentence : $current . ' ' . $sentence;
            if (mb_strlen($candidate) > self::MAX_CHUNK_CHARS) {
                $chunks[] = $current;
                $current = $sentence;
            } else {
                $current = $candidate;
            }
        }

        if ($current !== '') {
            $chunks[] = $current;
        }

        return $chunks;
    }

    private function joinParts(array $parts): string
    {
        return collect($parts)
            ->map(fn ($p) => trim((string) ($p ?? '')))
            ->filter()
            ->implode('. ');
    }
}
