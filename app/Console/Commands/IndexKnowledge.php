<?php

namespace App\Console\Commands;

use App\Services\KnowledgeIndexService;
use Illuminate\Console\Command;
use Throwable;

class IndexKnowledge extends Command
{
    protected $signature = 'dokun:index-knowledge {--force : Ré-embedder tous les documents, même inchangés}';

    protected $description = 'Indexe les contenus publiés ƉƆKUN (artisans, savoir-faire, expériences, glossaire…) dans le store sémantique RAG';

    public function handle(KnowledgeIndexService $indexer): int
    {
        try {
            $count = $indexer->index(force: (bool) $this->option('force'));
        } catch (Throwable $e) {
            $this->error('Indexation impossible : ' . $e->getMessage());

            return self::FAILURE;
        }

        $this->info("Indexation terminée : {$count} chunk(s) en base.");

        return self::SUCCESS;
    }
}
