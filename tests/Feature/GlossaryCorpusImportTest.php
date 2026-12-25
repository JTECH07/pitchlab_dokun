<?php

namespace Tests\Feature;

use App\Models\GlossaryTerm;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class GlossaryCorpusImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_import_creates_terms_and_is_idempotent(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'glossaire_') . '.jsonl';
        file_put_contents($path, implode("\n", [
            json_encode(['local_term' => 'zèmɔ̀', 'language' => 'fon', 'pronunciation' => 'zèmɔ̀', 'definition_fr' => 'marché', 'source' => 'test'], JSON_UNESCAPED_UNICODE),
            json_encode(['local_term' => 'gbìgbɛ', 'language' => 'fon', 'pronunciation' => 'gbìgbɛ', 'definition_fr' => 'abandon', 'source' => 'test'], JSON_UNESCAPED_UNICODE),
            json_encode(['local_term' => '', 'language' => 'fon'], JSON_UNESCAPED_UNICODE),
            'ligne invalide',
        ]));

        try {
            $this->assertSame(0, Artisan::call('dokun:import-glossary-corpus', ['path' => $path]));
            $this->assertSame(2, GlossaryTerm::count());
            $this->assertDatabaseHas('glossary_terms', ['local_term' => 'zèmɔ̀', 'definition_fr' => 'marché']);

            // Deuxième passage : aucun doublon (contrainte unique local_term+language).
            $this->assertSame(0, Artisan::call('dokun:import-glossary-corpus', ['path' => $path]));
            $this->assertSame(2, GlossaryTerm::count());
        } finally {
            @unlink($path);
        }
    }

    public function test_import_completes_empty_definition_without_overwriting(): void
    {
        GlossaryTerm::create([
            'local_term' => 'Ayikun',
            'language' => 'fon',
            'definition_fr' => '',
            'is_active' => true,
        ]);
        GlossaryTerm::create([
            'local_term' => 'Ina',
            'language' => 'fon',
            'definition_fr' => 'Le feu (définition manuelle)',
            'is_active' => true,
        ]);

        $path = tempnam(sys_get_temp_dir(), 'glossaire_') . '.jsonl';
        file_put_contents($path, implode("\n", [
            json_encode(['local_term' => 'Ayikun', 'language' => 'fon', 'definition_fr' => 'L\'argile'], JSON_UNESCAPED_UNICODE),
            json_encode(['local_term' => 'Ina', 'language' => 'fon', 'definition_fr' => 'Feu (dictionnaire)'], JSON_UNESCAPED_UNICODE),
        ]));

        try {
            $this->assertSame(0, Artisan::call('dokun:import-glossary-corpus', ['path' => $path]));
            $this->assertEquals("L'argile", GlossaryTerm::where('local_term', 'Ayikun')->value('definition_fr'));
            $this->assertEquals('Le feu (définition manuelle)', GlossaryTerm::where('local_term', 'Ina')->value('definition_fr'));
        } finally {
            @unlink($path);
        }
    }
}
