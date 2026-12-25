<?php

namespace App\Services\AiSearch;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Provider local : endpoint compatible OpenAI (/embeddings) exposant un
 * modèle multilingue (ex. multilingual-e5) servi en interne.
 * Le $taskType est ignoré (les préfixes e5 éventuels sont gérés côté serveur).
 */
class LocalEmbeddingProvider implements EmbeddingProvider
{
    public function name(): string
    {
        return 'local';
    }

    public function modelName(): string
    {
        return (string) config('dokun.ai_search.local_embedding_model', 'multilingual-e5-base');
    }

    public function embed(string $text, string $taskType = 'RETRIEVAL_DOCUMENT'): array
    {
        $url = (string) config('dokun.ai_search.local_embedding_url', '');
        if ($url === '') {
            throw new RuntimeException('DOKUN_LOCAL_EMBEDDING_URL manquante pour le provider local.');
        }

        $request = Http::withHeaders(['Content-Type' => 'application/json'])->timeout(30);
        $apiKey = (string) config('dokun.ai_search.local_embedding_api_key', '');
        if ($apiKey !== '') {
            $request = $request->withToken($apiKey);
        }

        $response = $request->post($url, [
            'model' => $this->modelName(),
            'input' => [$text],
        ]);

        if (! $response->successful()) {
            throw new RuntimeException('Provider local embeddings HTTP ' . $response->status());
        }

        $values = $response->json('data.0.embedding');
        if (! is_array($values) || $values === []) {
            throw new RuntimeException('Réponse du provider local invalide.');
        }

        return array_map('floatval', $values);
    }
}
