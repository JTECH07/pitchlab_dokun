<?php

namespace App\Services\AiSearch;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class GeminiEmbeddingProvider implements EmbeddingProvider
{
    public function name(): string
    {
        return 'gemini';
    }

    public function modelName(): string
    {
        return (string) config('dokun.ai_search.gemini_embedding_model', 'gemini-embedding-001');
    }

    public function embed(string $text, string $taskType = 'RETRIEVAL_DOCUMENT'): array
    {
        $apiKey = (string) config('services.gemini.api_key');
        if ($apiKey === '') {
            throw new RuntimeException('GEMINI_API_KEY manquante pour les embeddings.');
        }

        $model = $this->modelName();
        $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:embedContent?key={$apiKey}";

        $response = Http::withHeaders(['Content-Type' => 'application/json'])
            ->timeout(30)
            ->post($endpoint, [
                'model' => "models/{$model}",
                'content' => ['parts' => [['text' => $text]]],
                'taskType' => $taskType,
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('Gemini embeddings HTTP ' . $response->status());
        }

        $values = $response->json('embedding.values');
        if (! is_array($values) || $values === []) {
            throw new RuntimeException('Réponse Gemini embeddings invalide.');
        }

        return array_map('floatval', $values);
    }
}
