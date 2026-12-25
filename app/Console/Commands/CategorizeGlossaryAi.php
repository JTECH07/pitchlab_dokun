<?php

namespace App\Console\Commands;

use App\Models\GlossaryTerm;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * Second passage de catégorisation pour les termes restés en "general" après
 * les règles (dokun:categorize-glossary) : classification batchée des
 * définitions françaises uniques via Gemini, liste fermée de catégories.
 * Tout échec API est non bloquant : les règles existantes sont conservées.
 */
class CategorizeGlossaryAi extends Command
{
    protected $signature = 'dokun:categorize-glossary-ai {--batch=200 : Définitions par requête}';

    protected $description = 'Catégorise par IA (Gemini) les termes du glossaire encore en "general" (définitions uniques, par lots)';

    public const CATEGORIES = [
        'greeting', 'commerce', 'craft', 'place', 'body', 'food', 'animals',
        'plants', 'nature', 'health', 'family', 'religion', 'time', 'home', 'general',
    ];

    public function handle(): int
    {
        $apiKey = (string) config('services.gemini.api_key');
        if ($apiKey === '') {
            $this->error('GEMINI_API_KEY manquante : catégorisation IA impossible (les règles restent applicables).');

            return self::FAILURE;
        }

        $model = (string) config('services.gemini.model', 'gemini-3.5-flash-lite');
        $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";
        $batch = max(10, (int) $this->option('batch'));

        $definitions = GlossaryTerm::where('category', 'general')
            ->whereNotNull('definition_fr')
            ->where('definition_fr', '<>', '')
            ->distinct()
            ->pluck('definition_fr');

        $this->info("Définitions uniques à classifier : {$definitions->count()}");

        $updated = 0;
        foreach ($definitions->chunk($batch) as $chunk) {
            try {
                $map = $this->classifyBatch($endpoint, $chunk->values()->all());
            } catch (Throwable $e) {
                $this->warn('Lot ignoré (' . $e->getMessage() . ')');
                continue;
            }

            foreach ($map as $definition => $category) {
                if (! in_array($category, self::CATEGORIES, true) || $category === 'general') {
                    continue;
                }
                $updated += GlossaryTerm::where('definition_fr', $definition)
                    ->where('category', 'general')
                    ->update(['category' => $category]);
            }
        }

        $this->info("Catégorisation IA terminée : {$updated} terme(s) reclassé(s).");

        return self::SUCCESS;
    }

    /** @return array<string,string> définition => catégorie */
    private function classifyBatch(string $endpoint, array $definitions): array
    {
        $list = implode("\n", array_map(fn ($i, $d) => ($i + 1) . '. ' . $d, array_keys($definitions), $definitions));

        $response = Http::withHeaders(['Content-Type' => 'application/json'])
            ->timeout(60)
            ->post($endpoint, [
                'system_instruction' => ['parts' => [[
                    'text' => "Tu catégorises des mots français (définitions d'un glossaire fon-français du Bénin) "
                        . 'dans UNE des catégories suivantes : ' . implode(', ', self::CATEGORIES) . '. '
                        . '"general" = aucun thème dominant (verbes d\'action abstraite, adjectifs, concepts). '
                        . 'Réponds UNIQUEMENT avec un objet JSON : {"mot exact": "categorie", ...} pour chaque mot fourni.',
                ]]],
                'contents' => [[
                    'role' => 'user',
                    'parts' => [['text' => "Catégorise ces mots :\n{$list}"]],
                ]],
                'generationConfig' => ['temperature' => 0, 'maxOutputTokens' => 4000],
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('Gemini HTTP ' . $response->status());
        }

        $text = (string) $response->json('candidates.0.content.parts.0.text', '');
        $text = trim(preg_replace('/^```(?:json)?|```$/m', '', $text) ?? $text);
        $decoded = json_decode($text, true);

        return is_array($decoded) ? $decoded : [];
    }
}
