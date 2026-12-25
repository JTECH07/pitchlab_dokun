<?php

namespace App\Services;

use App\Models\AiConversation;
use App\Models\Artisan;
use App\Models\Event;
use App\Models\Experience;
use App\Models\GlossaryTerm;
use App\Models\ReservationRequest;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

class DokunAssistantService
{
    private ?array $pendingBooking = null;

    private array $executedTools = [];

    public function chat(User $user, string $message, ?string $sessionId = null): array
    {
        $this->pendingBooking = null;
        $this->executedTools = [];

        $sessionId = $sessionId ?: (string) Str::uuid();

        $history = AiConversation::where('user_id', $user->id)
            ->where('session_id', $sessionId)
            ->orderByDesc('id')
            ->limit(12)
            ->get()
            ->reverse()
            ->values();

        AiConversation::create([
            'user_id' => $user->id,
            'session_id' => $sessionId,
            'role' => 'user',
            'content' => $message,
        ]);

        $apiKey = (string) config('services.gemini.api_key');
        if ($apiKey === '') {
            $reply = "L'assistant culturel ƉƆKUN n'est pas encore configuré. Réessayez plus tard.";
            $this->storeAssistantMessage($user, $sessionId, $reply, []);

            return [
                'reply' => $reply,
                'session_id' => $sessionId,
                'pending_booking' => null,
                'tool_calls' => [],
            ];
        }

        $contents = [];
        foreach ($history as $entry) {
            $contents[] = [
                'role' => $entry->role === 'assistant' ? 'model' : 'user',
                'parts' => [['text' => $entry->content]],
            ];
        }
        $contents[] = ['role' => 'user', 'parts' => [['text' => $message]]];

        $model = (string) config('services.gemini.model', 'gemini-3.5-flash-lite');
        $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";

        for ($round = 0; $round < 5; $round++) {
            $payload = [
                'system_instruction' => ['parts' => [['text' => $this->systemPrompt()]]],
                'contents' => $contents,
                'tools' => [['functionDeclarations' => $this->functionDeclarations()]],
                'toolConfig' => ['functionCallingConfig' => ['mode' => 'AUTO']],
                'generationConfig' => [
                    'temperature' => 0.3,
                    'maxOutputTokens' => 800,
                ],
            ];

            $response = Http::withHeaders(['Content-Type' => 'application/json'])
                ->timeout(45)
                ->retry(2, 1000)
                ->post($endpoint, $payload);

            if (! $response->successful()) {
                Log::warning('Dokun Assistant Gemini HTTP error', [
                    'status' => $response->status(),
                    'body' => substr($response->body(), 0, 500),
                ]);
                throw new RuntimeException('Le service IA est temporairement indisponible.');
            }

            $parts = $response->json('candidates.0.content.parts', []);
            $functionCalls = array_values(array_filter($parts, fn ($part) => isset($part['functionCall'])));

            if ($functionCalls !== []) {
                $contents[] = ['role' => 'model', 'parts' => $parts];

                $responseParts = [];
                foreach ($functionCalls as $part) {
                    $call = $part['functionCall'];
                    $name = (string) ($call['name'] ?? '');
                    $args = is_array($call['args'] ?? null) ? $call['args'] : [];

                    $result = $this->executeTool($name, $args, $user);
                    $this->executedTools[] = ['name' => $name, 'args' => $args];
                    $responseParts[] = [
                        'functionResponse' => [
                            'name' => $name,
                            'response' => ['result' => $result],
                        ],
                    ];
                }

                $contents[] = ['role' => 'user', 'parts' => $responseParts];
                continue;
            }

            $text = trim(implode("\n", array_filter(array_map(
                fn ($part) => $part['text'] ?? null,
                $parts
            ))));

            if ($text === '') {
                throw new RuntimeException('Réponse vide du service IA.');
            }

            $this->storeAssistantMessage($user, $sessionId, $text, $this->executedTools);

            return [
                'reply' => $text,
                'session_id' => $sessionId,
                'pending_booking' => $this->pendingBooking,
                'tool_calls' => array_column($this->executedTools, 'name'),
            ];
        }

        throw new RuntimeException("L'assistant n'a pas pu terminer sa réponse.");
    }

    public function confirmBooking(User $user, string $token): ReservationRequest
    {
        $draft = Cache::pull("assistant_booking:{$token}");

        if (! is_array($draft)) {
            throw new RuntimeException('Cette proposition de réservation a expiré. Veuillez refaire votre demande.');
        }

        if ((int) $draft['user_id'] !== (int) $user->id) {
            throw new RuntimeException('Cette proposition ne vous appartient pas.');
        }

        $experience = Experience::where('is_published', true)->find($draft['experience_id']);
        if (! $experience) {
            throw new RuntimeException("Cette expérience n'est plus disponible.");
        }

        $date = (string) $draft['requested_date'];
        $guests = (int) $draft['guests_count'];
        $availability = $this->checkAvailability([
            'experience_id' => $experience->id,
            'date' => $date,
            'guests' => $guests,
        ]);

        if (! ($availability['available'] ?? false)) {
            throw new RuntimeException($availability['message'] ?? "Plus assez de places pour cette date.");
        }

        return ReservationRequest::create([
            'artisan_id' => $experience->artisan_id,
            'experience_id' => $experience->id,
            'user_id' => $user->id,
            'visitor_name' => $draft['visitor_name'],
            'visitor_phone' => $draft['visitor_phone'],
            'visitor_email' => $draft['visitor_email'] ?? null,
            'requested_date' => $date,
            'guests_count' => $guests,
            'experience_type' => $experience->title,
            'message' => $draft['message'] ?? null,
            'status' => 'pending',
            'total_amount' => $experience->price ? (float) $experience->price * $guests : null,
            'currency' => $experience->currency ?? 'XOF',
            'payment_status' => 'not_required',
            'reference' => 'DKN-'.strtoupper(Str::random(8)),
        ]);
    }

    public function executeTool(string $name, array $args, ?User $user = null): array
    {
        try {
            return match ($name) {
                'searchExperiences' => $this->searchExperiences($args),
                'checkAvailability' => $this->checkAvailability($args),
                'recommendExperience' => $this->recommendExperience($args),
                'createReservation' => $this->createReservationDraft($args, $user),
                'searchKnowledge' => $this->searchKnowledge($args),
                default => ['error' => "Outil inconnu : {$name}"],
            };
        } catch (\Throwable $e) {
            return ['error' => $e->getMessage()];
        }
    }

    private function searchExperiences(array $args): array
    {
        $limit = min(max((int) ($args['limit'] ?? 6), 1), 12);
        $query = trim((string) ($args['query'] ?? ''));
        $city = trim((string) ($args['city'] ?? ''));
        $maxPrice = isset($args['max_price']) && is_numeric($args['max_price'])
            ? (float) $args['max_price']
            : null;

        $experiences = Experience::query()
            ->where('is_published', true)
            ->whereHas('artisan', fn ($q) => $q->where('status', 'published'))
            ->with('artisan.category')
            ->when($maxPrice !== null, fn ($q) => $q->whereNotNull('price')->where('price', '<=', $maxPrice))
            ->when($city !== '', fn ($q) => $q->whereHas('artisan', fn ($a) => $a->where('address', 'like', "%{$city}%")))
            ->when($query !== '', function ($q) use ($query) {
                $term = '%'.mb_strtolower($query).'%';
                $q->where(function ($sub) use ($term) {
                    $sub->whereRaw('LOWER(title) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(summary) LIKE ?', [$term])
                        ->orWhereHas('artisan', function ($artisan) use ($term) {
                            $artisan->whereRaw('LOWER(first_name) LIKE ?', [$term])
                                ->orWhereRaw('LOWER(last_name) LIKE ?', [$term])
                                ->orWhereRaw('LOWER(COALESCE(professional_name, \'\')) LIKE ?', [$term])
                                ->orWhereHas('category', fn ($c) => $c->whereRaw('LOWER(name) LIKE ?', [$term]));
                        });
                });
            })
            ->orderBy('price')
            ->limit($limit)
            ->get();

        return [
            'count' => $experiences->count(),
            'experiences' => $experiences->map(fn (Experience $experience) => $this->formatExperience($experience))->all(),
        ];
    }

    private function checkAvailability(array $args): array
    {
        $experienceId = (int) ($args['experience_id'] ?? 0);
        $date = (string) ($args['date'] ?? '');
        $guests = max(1, (int) ($args['guests'] ?? 1));

        $experience = Experience::where('is_published', true)->find($experienceId);
        if (! $experience) {
            return ['available' => false, 'message' => "Expérience introuvable ou non publiée."];
        }

        if (! $this->isValidFutureDate($date)) {
            return ['available' => false, 'message' => 'La date doit être au format YYYY-MM-DD et être future.'];
        }

        $capacity = $experience->capacity !== null ? (int) $experience->capacity : 8;
        $booked = (int) ReservationRequest::where('experience_id', $experience->id)
            ->whereDate('requested_date', $date)
            ->whereIn('status', ['pending', 'accepted'])
            ->sum('guests_count');

        $remaining = max(0, $capacity - $booked);

        return [
            'available' => $guests <= $remaining,
            'experience_id' => $experience->id,
            'experience_title' => $experience->title,
            'date' => $date,
            'guests' => $guests,
            'capacity' => $capacity,
            'already_booked' => $booked,
            'remaining' => $remaining,
            'message' => $guests <= $remaining
                ? "Disponible : {$remaining} place(s) restante(s) le {$date}."
                : "Indisponible : seulement {$remaining} place(s) restante(s) le {$date}.",
        ];
    }

    private function recommendExperience(array $args): array
    {
        $budget = isset($args['budget']) && is_numeric($args['budget']) ? (float) $args['budget'] : null;
        $interests = trim((string) ($args['interests'] ?? ''));
        $city = trim((string) ($args['city'] ?? ''));

        $experiences = Experience::query()
            ->where('is_published', true)
            ->whereHas('artisan', fn ($q) => $q->where('status', 'published'))
            ->with('artisan.category')
            ->when($budget !== null, fn ($q) => $q->whereNotNull('price')->where('price', '<=', $budget))
            ->when($city !== '', fn ($q) => $q->whereHas('artisan', fn ($a) => $a->where('address', 'like', "%{$city}%")))
            ->limit(30)
            ->get();

        $terms = array_filter(preg_split('/[\s,;]+/', mb_strtolower($interests)) ?: []);
        $scored = $experiences->map(function (Experience $experience) use ($terms) {
            $haystack = mb_strtolower(implode(' ', [
                $experience->title,
                $experience->summary ?? '',
                $experience->artisan?->category?->name ?? '',
            ]));
            $score = 0;
            foreach ($terms as $term) {
                if (mb_strlen($term) >= 3 && str_contains($haystack, $term)) {
                    $score += 10;
                }
            }

            return ['experience' => $experience, 'score' => $score];
        })->sortBy([
            ['score', 'desc'],
            ['experience.price', 'asc'],
        ])->take(5);

        $events = Event::where('status', 'published')
            ->where('start_at', '>=', now())
            ->when($city !== '', fn ($q) => $q->where('city', 'like', "%{$city}%"))
            ->orderBy('start_at')
            ->limit(3)
            ->get()
            ->map(fn (Event $event) => [
                'id' => $event->id,
                'title' => $event->title,
                'city' => $event->city,
                'start_at' => $event->start_at?->toIso8601String(),
                'price' => $event->price !== null ? (float) $event->price : null,
                'url' => route('events.show', $event),
            ])
            ->all();

        return [
            'criteria' => [
                'budget' => $budget,
                'interests' => $interests ?: null,
                'city' => $city ?: null,
            ],
            'experiences' => $scored->values()
                ->map(fn ($row) => $this->formatExperience($row['experience']))
                ->all(),
            'upcoming_events' => $events,
        ];
    }

    private function createReservationDraft(array $args, ?User $user): array
    {
        if (! $user) {
            return ['error' => 'Vous devez être connecté pour préparer une réservation.'];
        }

        $experience = Experience::where('is_published', true)->find((int) ($args['experience_id'] ?? 0));
        if (! $experience) {
            return ['error' => "Expérience introuvable ou non publiée."];
        }

        $name = trim((string) ($args['visitor_name'] ?? $user->name));
        $phone = trim((string) ($args['visitor_phone'] ?? ''));
        $date = (string) ($args['requested_date'] ?? '');
        $guests = max(1, min((int) ($args['guests_count'] ?? 1), 20));

        if ($name === '' || $phone === '') {
            return ['error' => 'Le nom et le téléphone du visiteur sont obligatoires.'];
        }

        if (! $this->isValidFutureDate($date)) {
            return ['error' => 'La date doit être au format YYYY-MM-DD et être future.'];
        }

        $availability = $this->checkAvailability([
            'experience_id' => $experience->id,
            'date' => $date,
            'guests' => $guests,
        ]);

        if (! $availability['available']) {
            return ['error' => $availability['message']];
        }

        $token = Str::random(40);
        $draft = [
            'user_id' => $user->id,
            'experience_id' => $experience->id,
            'visitor_name' => $name,
            'visitor_phone' => $phone,
            'visitor_email' => $args['visitor_email'] ?? $user->email,
            'requested_date' => $date,
            'guests_count' => $guests,
            'message' => isset($args['message']) ? mb_substr((string) $args['message'], 0, 1000) : null,
        ];
        Cache::put("assistant_booking:{$token}", $draft, now()->addMinutes(20));

        $this->pendingBooking = [
            'confirm_token' => $token,
            'experience_id' => $experience->id,
            'experience_title' => $experience->title,
            'artisan' => $this->artisanName($experience->artisan),
            'date' => $date,
            'guests' => $guests,
            'visitor_name' => $name,
            'visitor_phone' => $phone,
            'total_amount' => $experience->price ? (float) $experience->price * $guests : null,
            'currency' => $experience->currency ?? 'XOF',
            'expires_in_minutes' => 20,
        ];

        return [
            'status' => 'awaiting_confirmation',
            'message' => "Proposition de réservation préparée. L'utilisateur doit cliquer sur le bouton de confirmation pour l'enregistrer.",
            'draft' => $this->pendingBooking,
        ];
    }

    private function searchKnowledge(array $args): array
    {
        $query = trim((string) ($args['query'] ?? ''));
        if ($query === '') {
            return ['error' => 'La recherche nécessite un mot-clé.'];
        }

        $term = '%'.mb_strtolower($query).'%';

        $artisans = Artisan::where('status', 'published')
            ->with('category')
            ->where(function ($q) use ($term) {
                $q->whereRaw('LOWER(first_name) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(last_name) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(COALESCE(professional_name, \'\')) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(description) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(history) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(address) LIKE ?', [$term])
                    ->orWhereHas('category', fn ($c) => $c->whereRaw('LOWER(name) LIKE ?', [$term]));
            })
            ->limit(5)
            ->get()
            ->map(fn (Artisan $artisan) => [
                'id' => $artisan->id,
                'name' => $this->artisanName($artisan),
                'craft' => $artisan->category?->name,
                'address' => $artisan->address,
                'description' => Str::limit($artisan->description ?? '', 200),
                'url' => route('artisans.show', $artisan->id),
            ])->all();

        $events = Event::where('status', 'published')
            ->where('start_at', '>=', now())
            ->where(function ($q) use ($term) {
                $q->whereRaw('LOWER(title) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(description) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(location_name) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(COALESCE(city, \'\')) LIKE ?', [$term]);
            })
            ->orderBy('start_at')
            ->limit(5)
            ->get()
            ->map(fn (Event $event) => [
                'id' => $event->id,
                'title' => $event->title,
                'city' => $event->city,
                'start_at' => $event->start_at?->toIso8601String(),
                'url' => route('events.show', $event),
            ])->all();

        $words = DB::table('dokun_learning_words')
            ->whereRaw('LOWER(local_word) LIKE ?', [$term])
            ->orWhereRaw('LOWER(french_translation) LIKE ?', [$term])
            ->orWhereRaw('LOWER(COALESCE(english_translation, \'\')) LIKE ?', [$term])
            ->limit(5)
            ->get(['local_word', 'french_translation', 'english_translation', 'language', 'context'])
            ->map(fn ($word) => (array) $word)
            ->all();

        // Glossaire culturel structuré (prononciation + contexte) : même forme.
        $glossaryTerms = GlossaryTerm::active()
            ->where(function ($q) use ($term) {
                $q->whereRaw('LOWER(local_term) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(definition_fr) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(COALESCE(definition_en, \'\')) LIKE ?', [$term]);
            })
            ->orderBy('sort_order')
            ->limit(5)
            ->get()
            ->map(fn (GlossaryTerm $entry) => [
                'local_word' => $entry->local_term,
                'french_translation' => $entry->definition_fr,
                'english_translation' => $entry->definition_en,
                'language' => $entry->language,
                'context' => $entry->context_fr,
                'pronunciation' => $entry->pronunciation,
            ])
            ->all();

        // RAG sémantique : sources proches par le sens (FR/Fon/Gun/EN),
        // en complément des mots-clés — jamais bloquant si indisponible.
        $semanticSources = app(SemanticSearchService::class)->search($query, 5);

        return [
            'query' => $query,
            'artisans' => $artisans,
            'events' => $events,
            'glossary' => collect($words)->concat($glossaryTerms)
                ->unique('local_word')
                ->take(8)
                ->values()
                ->all(),
            'semantic_sources' => collect($semanticSources)->map(fn ($source) => [
                'type' => $source['source_type'],
                'id' => $source['source_id'],
                'title' => $source['title'],
                'excerpt' => Str::limit($source['content'], 240),
                'score' => round($source['score'], 3),
            ])->all(),
        ];
    }

    private function formatExperience(Experience $experience): array
    {
        return [
            'id' => $experience->id,
            'title' => $experience->title,
            'summary' => Str::limit($experience->summary ?? '', 220),
            'artisan_id' => $experience->artisan_id,
            'artisan' => $this->artisanName($experience->artisan),
            'craft' => $experience->artisan?->category?->name,
            'address' => $experience->artisan?->address,
            'price' => $experience->price !== null ? (float) $experience->price : null,
            'currency' => $experience->currency ?? 'XOF',
            'duration_minutes' => $experience->duration_minutes,
            'capacity' => $experience->capacity,
            'url' => route('artisans.show', $experience->artisan_id),
        ];
    }

    private function artisanName(?Artisan $artisan): string
    {
        if (! $artisan) {
            return '';
        }

        return $artisan->professional_name ?: trim($artisan->first_name.' '.$artisan->last_name);
    }

    private function isValidFutureDate(string $date): bool
    {
        $parsed = \DateTime::createFromFormat('Y-m-d', $date);
        if (! $parsed || $parsed->format('Y-m-d') !== $date) {
            return false;
        }

        return $date > now()->toDateString();
    }

    private function storeAssistantMessage(User $user, string $sessionId, string $reply, array $toolCalls): void
    {
        AiConversation::create([
            'user_id' => $user->id,
            'session_id' => $sessionId,
            'role' => 'assistant',
            'content' => $reply,
            'tool_calls' => $toolCalls,
        ]);
    }

    private function systemPrompt(): string
    {
        return <<<'PROMPT'
Tu es l'assistant culturel de la plateforme ƉƆKUN (Porto-Novo, Bénin). Tu aides les visiteurs à découvrir les artisans, savoir-faire, expériences, événements et mots locaux.

Règles absolues :
- N'invente jamais une tradition, une histoire, une origine, un prix, un artisan, une expérience ou un événement.
- Utilise systématiquement les outils fournis (searchExperiences, searchKnowledge, recommendExperience, checkAvailability, createReservation) avant d'affirmer un fait vérifiable.
- Si aucune information vérifiée n'est trouvée, réponds exactement : « Je ne dispose pas d'une information vérifiée sur ce point. »
- Pour créer une réservation, tu dois d'abord vérifier la disponibilité, puis appeler createReservation avec les informations du visiteur. La réservation n'est enregistrée qu'après confirmation explicite du visiteur via le bouton prévu ; ne prétends jamais qu'elle est déjà confirmée.
- Ne divulgue jamais de données personnelles d'autres utilisateurs.
- Réponds de façon chaleureuse, concise (3 à 6 phrases), dans la langue de l'utilisateur (français ou anglais), et propose des liens ou actions concrètes issues des outils.
- Tu peux suggérer un parcours personnalisé selon le budget, la durée et les centres d'intérêt.
PROMPT;
    }

    private function functionDeclarations(): array
    {
        return [
            [
                'name' => 'searchExperiences',
                'description' => 'Recherche des expériences publiées par mot-clé, ville et prix maximum.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'query' => ['type' => 'string', 'description' => 'Mot-clé (poterie, tissage, visite...)'],
                        'city' => ['type' => 'string', 'description' => 'Ville ou quartier souhaité'],
                        'max_price' => ['type' => 'number', 'description' => 'Prix maximum par personne en XOF'],
                        'limit' => ['type' => 'integer', 'description' => 'Nombre maximal de résultats (1 à 12)'],
                    ],
                ],
            ],
            [
                'name' => 'checkAvailability',
                'description' => 'Vérifie les places disponibles pour une expérience à une date donnée.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'experience_id' => ['type' => 'integer'],
                        'date' => ['type' => 'string', 'description' => 'Date au format YYYY-MM-DD'],
                        'guests' => ['type' => 'integer', 'description' => 'Nombre de personnes'],
                    ],
                    'required' => ['experience_id', 'date', 'guests'],
                ],
            ],
            [
                'name' => 'recommendExperience',
                'description' => 'Recommande des expériences et événements selon le budget, les centres d\'intérêt et la ville.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'budget' => ['type' => 'number', 'description' => 'Budget en XOF'],
                        'interests' => ['type' => 'string', 'description' => 'Centres d\'intérêt'],
                        'city' => ['type' => 'string'],
                    ],
                ],
            ],
            [
                'name' => 'createReservation',
                'description' => 'Prépare une proposition de réservation en attente de confirmation explicite du visiteur.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'experience_id' => ['type' => 'integer'],
                        'requested_date' => ['type' => 'string', 'description' => 'Date YYYY-MM-DD'],
                        'guests_count' => ['type' => 'integer'],
                        'visitor_name' => ['type' => 'string'],
                        'visitor_phone' => ['type' => 'string'],
                        'visitor_email' => ['type' => 'string'],
                        'message' => ['type' => 'string'],
                    ],
                    'required' => ['experience_id', 'requested_date', 'guests_count', 'visitor_name', 'visitor_phone'],
                ],
            ],
            [
                'name' => 'searchKnowledge',
                'description' => 'Recherche dans les fiches artisans validées, les événements publiés et le glossaire local.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'query' => ['type' => 'string'],
                    ],
                    'required' => ['query'],
                ],
            ],
        ];
    }
}
