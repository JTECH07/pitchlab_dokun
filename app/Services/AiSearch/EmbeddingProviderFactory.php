<?php

namespace App\Services\AiSearch;

use InvalidArgumentException;

class EmbeddingProviderFactory
{
    public static function make(): EmbeddingProvider
    {
        return match ((string) config('dokun.ai_search.provider', 'gemini')) {
            'gemini' => new GeminiEmbeddingProvider,
            'local' => new LocalEmbeddingProvider,
            default => throw new InvalidArgumentException('Provider d\'embeddings inconnu : ' . config('dokun.ai_search.provider')),
        };
    }
}
