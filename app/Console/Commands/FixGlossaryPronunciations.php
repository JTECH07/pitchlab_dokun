<?php

namespace App\Console\Commands;

use App\Models\GlossaryTerm;
use App\Services\FonPronunciation;
use Illuminate\Console\Command;

class FixGlossaryPronunciations extends Command
{
    protected $signature = 'dokun:fix-glossary-pronunciations';

    protected $description = 'Régénère les prononciations syllabifiées des termes importés (pronunciation == local_term), sans toucher aux prononciations manuelles';

    public function handle(): int
    {
        $updated = 0;

        GlossaryTerm::query()
            ->whereColumn('pronunciation', 'local_term')
            ->chunkById(500, function ($terms) use (&$updated) {
                foreach ($terms as $term) {
                    $term->update([
                        'pronunciation' => FonPronunciation::syllabify($term->local_term),
                    ]);
                    $updated++;
                }
            });

        $this->info("Prononciations régénérées : {$updated} terme(s).");

        return self::SUCCESS;
    }
}
