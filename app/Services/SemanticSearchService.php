<?php

namespace App\Services;

use App\Models\DokunEmbedding;
use App\Services\AiSearch\EmbeddingProviderFactory;
use Throwable;

/**
 * Recherche sémantique applicative (cosinus en PHP sur embeddings JSON).
 * Volontairement tolérante : tout échec (provider absent, clé manquante,
 * table vide) dégrade en recherche par mots-clés classique, jamais en erreur.
 */
class SemanticSearchService
{
    /**
     * @param  string[]|null  $types  types de sources à inclure (null = tous)
     * @return array<int, array{source_type:string, source_id:int, title:?string, content:string, score:float}>
     */
    public function search(string $query, int $limit = 5, ?array $types = null): array
    {
        if (! config('dokun.ai_search.enabled', true) || trim($query) === '') {
            return [];
        }

        try {
            $embeddings = DokunEmbedding::query()
                ->when($types, fn ($q) => $q->whereIn('source_type', $types))
                ->get();

            if ($embeddings->isEmpty()) {
                return [];
            }

            $provider = EmbeddingProviderFactory::make();
            $queryVector = $provider->embed($query, 'RETRIEVAL_QUERY');
            $minScore = (float) config('dokun.ai_search.min_score', 0.35);

            return $embeddings
                ->map(fn (DokunEmbedding $e) => [
                    'source_type' => $e->source_type,
                    'source_id' => $e->source_id,
                    'title' => $e->title,
                    'content' => $e->content,
                    'score' => $this->cosine($queryVector, $e->embedding ?? []),
                ])
                ->filter(fn ($r) => $r['score'] !== null && $r['score'] >= $minScore)
                ->sortByDesc('score')
                ->take($limit)
                ->values()
                ->all();
        } catch (Throwable $e) {
            report($e);

            return [];
        }
    }

    /** IDs d'artisans les plus proches sémantiquement (fallback recherche site). */
    public function searchArtisanIds(string $query, int $limit = 12): array
    {
        return collect($this->search($query, $limit, ['artisan']))
            ->pluck('source_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    private function cosine(array $a, array $b): ?float
    {
        if ($a === [] || count($a) !== count($b)) {
            return null;
        }

        $dot = 0.0;
        $normA = 0.0;
        $normB = 0.0;
        foreach ($a as $i => $value) {
            $dot += $value * $b[$i];
            $normA += $value * $value;
            $normB += $b[$i] * $b[$i];
        }

        if ($normA <= 0.0 || $normB <= 0.0) {
            return null;
        }

        return $dot / (sqrt($normA) * sqrt($normB));
    }
}
