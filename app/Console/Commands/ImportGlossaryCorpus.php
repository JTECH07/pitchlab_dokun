<?php

namespace App\Console\Commands;

use App\Models\GlossaryTerm;
use Illuminate\Console\Command;

class ImportGlossaryCorpus extends Command
{
    protected $signature = 'dokun:import-glossary-corpus {path : Fichier JSONL du corpus glossaire}';

    protected $description = 'Importe un corpus glossaire JSONL (local_term, language, pronunciation, definition_fr…) dans glossary_terms, de façon idempotente';

    public function handle(): int
    {
        $path = (string) $this->argument('path');

        if (! is_file($path)) {
            $this->error("Fichier introuvable : {$path}");

            return self::FAILURE;
        }

        $created = $updated = $skipped = 0;

        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            $row = json_decode($line, true);
            if (! is_array($row) || empty($row['local_term']) || empty($row['language'])) {
                $skipped++;
                continue;
            }

            $term = GlossaryTerm::where('local_term', $row['local_term'])
                ->where('language', $row['language'])
                ->first();

            if (! $term) {
                GlossaryTerm::create([
                    'local_term' => $row['local_term'],
                    'language' => $row['language'],
                    'pronunciation' => $row['pronunciation'] ?? $row['local_term'],
                    'definition_fr' => $row['definition_fr'] ?? null,
                    'definition_en' => $row['definition_en'] ?? null,
                    'context_fr' => $row['context_fr'] ?? null,
                    'context_en' => $row['context_en'] ?? null,
                    'category' => $row['category'] ?? null,
                    'is_active' => true,
                    'sort_order' => 0,
                ]);
                $created++;
            } elseif (empty($term->definition_fr) && ! empty($row['definition_fr'])) {
                $updated += $term->update(['definition_fr' => $row['definition_fr']]) ? 1 : 0;
            } else {
                $skipped++;
            }
        }

        $this->info("Import terminé : {$created} créé(s), {$updated} défini(s) complété(s), {$skipped} ignoré(s).");

        return self::SUCCESS;
    }
}
