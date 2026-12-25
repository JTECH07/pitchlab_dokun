<?php

namespace App\Services\AiSearch;

interface EmbeddingProvider
{
    /** Nom du provider ("gemini", "local") — stocké avec chaque embedding. */
    public function name(): string;

    /** Identifiant du modèle utilisé — stocké avec chaque embedding. */
    public function modelName(): string;

    /**
     * Vectorise un texte.
     *
     * @param  string  $taskType  "RETRIEVAL_DOCUMENT" ou "RETRIEVAL_QUERY" (Gemini)
     * @return float[]
     */
    public function embed(string $text, string $taskType = 'RETRIEVAL_DOCUMENT'): array;
}
