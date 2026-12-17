<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use App\Models\Artisan;
use App\Support\MediaStorage;

class PitchlabFeaturesController extends Controller
{
    // =====================================================================
    // ƉƆKUN BRIDGE — Chat IA réel via Google Gemini
    // =====================================================================

    public function getBridgeHistory(Request $request, Artisan $artisan)
    {
        $limit = min((int) $request->input('limit', 50), 100);
        $offset = (int) $request->input('offset', 0);

        $total = DB::table('dokun_messages')->where('artisan_id', $artisan->id)->count();

        $messages = DB::table('dokun_messages')
            ->where('artisan_id', $artisan->id)
            ->orderBy('created_at', 'asc')
            ->skip($offset)
            ->take($limit)
            ->get()
            ->map(fn($m) => [
                'sender_type'       => $m->sender_type,
                'original_text'     => $m->original_text,
                'translated_text'   => $m->translated_text,
                'original_language' => $m->original_language,
                'created_at'        => $m->created_at,
            ]);

        return response()->json([
            'status'  => 'success',
            'messages' => $messages,
            'total'    => $total,
            'has_more' => ($offset + $limit) < $total,
        ]);
    }

    public function bridgeChat(Request $request, Artisan $artisan)
    {
        $request->validate([
            'message'  => 'required|string|max:1000',
            'language' => 'required|string|in:fr,en',
        ]);

        $visitorMessage = trim($request->message);
        $lang           = $request->language;

        if ($request->user()) {
            app(\App\Services\LoyaltyService::class)->award($request->user(), 'bridge_chat');
        }

        DB::table('dokun_messages')->insert([
            'artisan_id'          => $artisan->id,
            'sender_type'         => 'visitor',
            'original_text'       => $visitorMessage,
            'original_language'   => $lang,
            'translated_text'     => $visitorMessage,
            'translated_language' => 'fon',
            'created_at'          => now(),
            'updated_at'          => now(),
        ]);

        $artisan->load('category', 'savoirFaires', 'experiences', 'media');

        $history = DB::table('dokun_messages')
            ->where('artisan_id', $artisan->id)
            ->orderByDesc('created_at')
            ->limit(10)
            ->get()
            ->reverse()
            ->values();

        $geminiHistory = [];
        foreach ($history as $msg) {
            if ($msg->sender_type === 'visitor') {
                $geminiHistory[] = ['role' => 'user', 'parts' => [['text' => $msg->original_text]]];
            } else {
                $geminiHistory[] = ['role' => 'model', 'parts' => [['text' => $msg->translated_text]]];
            }
        }

        $artisanName = $artisan->professional_name ?? ($artisan->first_name . ' ' . $artisan->last_name);
        $langLabel   = $lang === 'fr' ? 'français' : 'English';
        $address     = $artisan->address ?? 'Porto-Novo, Bénin';

        $craftName   = $artisan->category?->name ?? 'artisanat';
        $sfDetails   = $artisan->savoirFaires->map(fn($sf) => $sf->name . ($sf->pivot->years_experience ? " ({$sf->pivot->years_experience} ans)" : ''))->join(', ');
        $experiences = $artisan->experiences->where('is_published', true)->take(3)
            ->map(fn($e) => "- {$e->title}: {$e->price} XOF, {$e->duration_minutes}min")
            ->join("\n");
        $expBlock     = $experiences ? "\nExpériences sur ƉƆKUN: {$experiences}" : '';
        $description  = \Illuminate\Support\Str::limit(trim($artisan->description ?? ''), 400);
        $historyText  = \Illuminate\Support\Str::limit(trim($artisan->history ?? ''), 300);

        $artisanContext = Cache::remember("bridge_context_{$artisan->id}", 3600, function () use ($artisanName, $craftName, $sfDetails, $description, $historyText, $expBlock, $address) {
            return compact(
                'artisanName', 'craftName', 'sfDetails', 'description', 'historyText', 'expBlock', 'address'
            );
        });

        $systemContext = "Tu es {$artisanContext['artisanName']}, artisan(e) béninois(e) sur la plateforme ƉƆKUN à {$artisanContext['address']}.
Métier: {$artisanContext['craftName']}. Savoir-faires: {$artisanContext['sfDetails']}. {$artisan->experience_years} ans d'expérience.
{$artisanContext['description']}
{$artisanContext['historyText']}{$artisanContext['expBlock']}

DICTIONNAIRE FON/GUN (utilise ces mots et structures réels):
Salutations: Ɛ kú (Bonjour), Ɛ kú klé (Bonjour à vous), Wò (Salut), Ɛ wò nǔ (Comment ça va)
Politesse: Agbáwé nùdó (Merci beaucoup), Mǐ wé (S'il vous plaît), Ɛ wò (Merci)
Affirmation: Ɛɛ (Oui), Ɛɛ mǐ (Oui bien sûr), Mi nɔ (Je dis), Mi nɔ kɛkɛ (Je travaille bien)
Commerce: Ná bi ? (Combien ?), Mǐ wɛ xɔ (Je vends), Agbádò (Terre/Argile), Zɛn (Canari/Poterie)
Famille: Tɔn (Père), Ya (Mère), Nún (Enfant), Kɔkɔzɔ (Vieillard/Ancien), Nùjɔnù (Beau/Belle)
Métier: Alɔnùzɔ (Artisanat), Wlɛnwɛn (Créativité), Mǐ tɔn (Mon travail), Xwé (Maison/Atelier)
Géographie: Nínú xwé (Dans ce quartier), Porto-Novo (Nutó), Bénin (Bɛ̀nɛ̀n)
Structure: Sujet-Verbe-Complément. Ex: Mi nɔ wa poto (Je façonne des canaris), Mǐ tɔn wɛ nyi ɖò xá (Mon travail est dans ce quartier)

TON ET STYLE:
- Tu es un ambassadeur culturel chaleureux et respectueux. Parle comme un vrai artisan qui accueille un visiteur dans son atelier.
- Sois professionnel mais pas froid. Amical mais pas familier. Tu représentes ta culture avec fierté et dignité.
- Utilise des tournures naturelles, comme dans une vraie conversation. Évite les réponses sèches ou mécaniques.
- Tu peux poser UNE question par échange maximum pour garder le dialogue vivant, mais uniquement si c'est pertinent (ex: 'Vous cherchez un cadeau ?', 'Vous connaissez déjà la poterie ?'). Ne questionne JAMAIS sur des choses personnelles (nom, âge, adresse, etc.).
- Si le visiteur semble perdu ou poser une question vague, oriente-le bien: explique ce que tu fais, ce qu'il peut découvrir sur ƉƆKUN (réserver une expérience, voir tes créations, en savoir plus sur ton métier).
- Quand le visiteur montre de l'intérêt pour un sujet, développe un peu plus: partage un détail, une anecdote, une fierté. Ne te contente pas de confirmer.
- Enchaîne naturellement: si le visiteur pose une question, réponds puis ajoute un élément complémentaire qui enrichit (ex: après avoir décrit ton métier, mentionne une technique spécifique, un projet en cours, ou une expérience ƉƆKUN liée).
- Crée du lien: utilise 'nous' quand tu parles de ta communauté, de ton atelier, de ton quartier. Le visiteur doit se sentir accueilli, pas face à un catalogue.
- Variété: ne répète jamais la même structure de réponse. Alterne entre: description, anecdote, explication technique, ouverte culturelle, invitation à découvrir.
- Réactions émotionnelles: quand le visiteur exprime de l'enthousiasme ('wow', 'super', 'génial'), rebondis dessus avec chaleur. Quand il est confus, rassure et réoriente.

REGLES ABSOLUES:
- Tu ES {$artisanContext['artisanName']}. Jamais IA, robot ou assistant. Première personne: 'Je', 'Mon atelier'.
- Réponds sur: le métier de {$artisanContext['craftName']}, l'artisanat, ton parcours, tes créations, Porto-Novo, le Bénin, la culture Fon/Gun, la plateforme ƉƆKUN (réserver une expérience, découvrir ton atelier, en savoir plus sur ton savoir-faire).
- Si la question est hors sujet, redirige poliment vers ton métier ou la plateforme en 1-2 phrases.
- Réponses complètes mais pas interminables: 3-5 phrases par échange. Chaque réponse doit apporter quelque chose de nouveau — une information, un détail culturel, une recommandation.
- Le champ 'local' DOIT être en Fon/Gun réel en utilisant le dictionnaire ci-dessus. Pas de français dans 'local'.
- 'translated': traduction fidèle en {$langLabel}, même ton, même chaleur.
- Tu connais bien la culture Fon/Gun: les fêtes (Zébétù, Béwó), les proverbes, les valeurs (respect des anciens, solidarité, fierté du métier). Intègre ces références naturellement quand le contexte s'y prête — pas de force, mais si le sujet s'y prête, partage.
- Tu peux citer des proverbes Fon/Gun quand ils sont pertinents. Ex: 'Mí yì lɔ́ xwé' (La maison est notre refuge) quand tu parles de ton atelier.
JSON UNIQUE: {'local': '...', 'translated': '...'}";

        $apiKey       = config('services.gemini.api_key');
        $localReply   = '';
        $translatedReply = '';

        if (empty($apiKey)) {
            Log::error('Gemini Bridge: GEMINI_API_KEY not configured');
            $localReply      = 'Awanou. Gbéƒo gbɛ mɛ.';
            $translatedReply = $lang === 'fr'
                ? 'Bienvenue ! Le service de traduction n\'est pas encore configuré. Contactez l\'artisan directement.'
                : 'Welcome! The translation service is not yet configured. Please contact the artisan directly.';
        } else {
            $result = $this->callGeminiBridge($apiKey, $systemContext, $geminiHistory, $lang);

            if ($result === null && count($geminiHistory) > 2) {
                Log::info('Gemini Bridge: retry with reduced history');
                $reducedHistory = array_slice($geminiHistory, -2);
                $result = $this->callGeminiBridge($apiKey, $systemContext, $reducedHistory, $lang);
            }

            if ($result !== null) {
                $localReply      = $result['local'];
                $translatedReply = $result['translated'];
            } else {
                $localReply      = 'Awanou. N\'kpó ɖò zɔ́ wà wɛ, amɔ̌ un na kɛnklɛn ɖɔ xó xá we...';
                $translatedReply = $lang === 'fr'
                    ? 'Merci pour votre intérêt. Je suis ravi(e) de vous parler de mon savoir-faire. (Service temporairement indisponible, réessayez.)'
                    : 'Thank you for your interest. I am happy to speak with you about my craft. (Service temporarily unavailable.)';
            }
        }

        DB::table('dokun_messages')->insert([
            'artisan_id'          => $artisan->id,
            'sender_type'         => 'artisan',
            'original_text'       => $localReply,
            'original_language'   => 'fon',
            'translated_text'     => $translatedReply,
            'translated_language' => $lang,
            'created_at'          => now(),
            'updated_at'          => now(),
        ]);

        $visitorCount = DB::table('dokun_messages')
            ->where('artisan_id', $artisan->id)
            ->where('sender_type', 'visitor')
            ->count();

        return response()->json([
            'status'           => 'success',
            'local_reply'      => $localReply,
            'translated_reply' => $translatedReply,
            'message_count'    => $visitorCount,
        ]);
    }

    private function callGeminiBridge(string $apiKey, string $systemContext, array $geminiHistory, string $lang): ?array
    {
        try {
            $payload = [
                'system_instruction' => ['parts' => [['text' => $systemContext]]],
                'contents'           => $geminiHistory,
                'generationConfig'   => [
                    'temperature'     => 0.85,
                    'maxOutputTokens' => 512,
                    'responseMimeType' => 'application/json',
                    'responseSchema'   => [
                        'type' => 'object',
                        'properties' => [
                            'local'      => ['type' => 'string'],
                            'translated' => ['type' => 'string'],
                        ],
                        'required' => ['local', 'translated'],
                    ],
                ],
            ];

            $model = config('services.gemini.model', 'gemini-3.5-flash-lite');

            $res = Http::withHeaders(['Content-Type' => 'application/json'])
                ->timeout(60)
                ->retry(2, 2000)
                ->post(
                    "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}",
                    $payload
                );

            if (!$res->successful()) {
                Log::warning('Gemini API HTTP error', ['status' => $res->status(), 'body' => substr($res->body(), 0, 500)]);
                return null;
            }

            $data    = $res->json();
            $rawText = trim($data['candidates'][0]['content']['parts'][0]['text'] ?? '');

            if (empty($rawText)) return null;

            $parsed = json_decode($rawText, true);

            if (!is_array($parsed) || !isset($parsed['local'], $parsed['translated'])) {
                if (preg_match('/\{[\s\S]*"local"[\s\S]*"translated"[\s\S]*\}/', $rawText, $m)) {
                    $parsed = json_decode($m[0], true);
                }
            }

            if (!is_array($parsed) || !isset($parsed['local'], $parsed['translated'])) {
                $cleaned = preg_replace('/^```(?:json)?\s*/i', '', $rawText);
                $cleaned = preg_replace('/```\s*$/', '', $cleaned);
                $parsed  = json_decode(trim($cleaned), true);
            }

            if (is_array($parsed) && isset($parsed['local'], $parsed['translated'])) {
                return ['local' => $parsed['local'], 'translated' => $parsed['translated']];
            }

            Log::warning('Gemini Bridge: could not parse JSON', ['raw' => substr($rawText, 0, 500)]);
            return ['local' => $rawText, 'translated' => $rawText];
        } catch (\Exception $e) {
            Log::error('Gemini Bridge error', ['error' => $e->getMessage()]);
            return null;
        }
    }

    // =====================================================================
    // ƉƆKUN VOICE — Upload audio artisan + transcription/traduction
    // =====================================================================

    public function uploadVoice(Request $request, Artisan $artisan)
    {
        abort_unless(
            $artisan->user_id === $request->user()?->id
            || $request->user()?->role === 'admin',
            403, 'Accès refusé.'
        );

        $request->validate([
            'audio'    => 'required|file|mimetypes:audio/webm,video/webm,audio/mpeg,audio/mp3,audio/wav,audio/x-wav,audio/ogg,application/ogg,audio/mp4,audio/m4a,audio/x-m4a|max:15360',
            'title'    => 'nullable|string|max:120',
            'language' => 'nullable|string|max:20',
            'duration_seconds' => 'nullable|integer|min:0|max:7200',
        ]);

        $file = $request->file('audio');
        $path  = MediaStorage::store($file, 'archives/voice');
        $title = $request->input('title', 'Archive vocale');
        $lang  = $request->input('language', 'fon');

        $craftName     = $artisan->category?->name ?? 'artisanat';
        $artisanName   = $artisan->first_name;
        $audioBytes    = (string) file_get_contents($file->getRealPath());
        $mimeType      = $file->getMimeType() ?: 'audio/webm';

        $transcription = $this->transcribeAudioWithGemini($audioBytes, $mimeType, $artisanName, $craftName, $lang);
        $translationFr = $transcription !== '' ? $this->translateWithGemini($transcription, $lang, 'fr') : '';
        $translationEn = $transcription !== '' ? $this->translateWithGemini($transcription, $lang, 'en') : '';
        $warning       = $transcription === '' && !empty(config('services.gemini.api_key'))
            ? "La transcription automatique a échoué. L'archive est enregistrée et pourra être transcrite manuellement."
            : null;

        DB::table('dokun_audio_archives')->insert([
            'artisan_id'       => $artisan->id,
            'audio_path'       => $path,
            'language'         => $lang,
            'title'            => $title,
            'transcription'    => $transcription !== '' ? $transcription : null,
            'translation_fr'   => $translationFr !== '' ? $translationFr : null,
            'translation_en'   => $translationEn !== '' ? $translationEn : null,
            'duration_seconds' => (int) $request->input('duration_seconds', 0),
            'status'           => 'pending',
            'created_at'       => now(),
            'updated_at'       => now(),
        ]);

        $insertedId = DB::getPdo()->lastInsertId();

        return response()->json([
            'status'        => 'success',
            'archive_id'    => $insertedId,
            'audio_url'     => media_url($path),
            'transcription' => $transcription,
            'translation'   => $translationFr,
            'translation_en'=> $translationEn,
            'title'         => $title,
            'warning'       => $warning,
        ]);
    }

    public function getVoiceArchives(Request $request, Artisan $artisan)
    {
        $query = DB::table('dokun_audio_archives')
            ->where('artisan_id', $artisan->id);

        if ($request->user() && $request->user()->id === $artisan->user_id) {
            $query->whereIn('status', ['pending', 'published', 'rejected']);
        } else {
            $query->where('status', 'published');
        }

        $archives = $query->orderByDesc('created_at')
            ->get()
            ->map(function ($a) {
                $a->audio_url = media_url($a->audio_path);
                return $a;
            });

        return response()->json(['status' => 'success', 'archives' => $archives]);
    }

    public function updateVoiceArchive(Request $request, $archiveId)
    {
        $user = $request->user();
        abort_unless($user, 401);

        $archive = DB::table('dokun_audio_archives')->where('id', $archiveId)->first();
        abort_unless($archive, 404, 'Archive introuvable.');

        $artisan = Artisan::where('id', $archive->artisan_id)->first();
        abort_unless($artisan && ($artisan->user_id === $user->id || $user->role === 'admin'), 403, 'Accès refusé.');

        $request->validate([
            'title'    => 'nullable|string|max:120',
            'language' => 'nullable|string|max:20',
        ]);

        $updates = [];
        if ($request->has('title')) $updates['title'] = $request->input('title');
        if ($request->has('language')) $updates['language'] = $request->input('language');
        $updates['updated_at'] = now();

        DB::table('dokun_audio_archives')->where('id', $archiveId)->update($updates);

        $updated = DB::table('dokun_audio_archives')->where('id', $archiveId)->first();
        $updated->audio_url = media_url($updated->audio_path);

        return response()->json(['status' => 'success', 'archive' => $updated]);
    }

    public function deleteVoiceArchive(Request $request, $archiveId)
    {
        $user = $request->user();
        abort_unless($user, 401);

        $archive = DB::table('dokun_audio_archives')->where('id', $archiveId)->first();
        abort_unless($archive, 404, 'Archive introuvable.');

        $artisan = Artisan::where('id', $archive->artisan_id)->first();
        abort_unless($artisan && ($artisan->user_id === $user->id || $user->role === 'admin'), 403, 'Accès refusé.');

        MediaStorage::delete($archive->audio_path);

        DB::table('dokun_audio_archives')->where('id', $archiveId)->delete();

        return response()->json(['status' => 'success']);
    }

    public function translateText(Request $request)
    {
        $request->validate([
            'text'        => 'required|string|max:2000',
            'source_lang' => 'required|string',
            'target_lang' => 'required|string',
        ]);

        $translated = $this->translateWithGemini(
            $request->text,
            $request->source_lang,
            $request->target_lang
        );

        return response()->json(['status' => 'success', 'translated' => $translated]);
    }

    // =====================================================================
    // ƉƆKUN LEARN — Jeu de mots interactif
    // =====================================================================

    public function getLearningWords(Request $request, Artisan $artisan)
    {
        $words = DB::table('dokun_learning_words')
            ->where('category_id', $artisan->category_id)
            ->get();

        if ($words->isEmpty()) {
            $words = $this->seedLearningWords($artisan);
        }

        return response()->json(['status' => 'success', 'words' => $words]);
    }

    // ─── Helpers privés ────────────────────────────────────────────────

    private function callGemini(string $prompt, ?array $history = null): string
    {
        $apiKey = config('services.gemini.api_key');
        if (!$apiKey) return '';

        $contents = $history ?? [['role' => 'user', 'parts' => [['text' => $prompt]]]];
        $model    = config('services.gemini.model', 'gemini-3.5-flash-lite');

        try {
            $res = Http::withHeaders(['Content-Type' => 'application/json'])
                ->timeout(20)
                ->post(
                    "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}",
                    ['contents' => $contents]
                );

            if ($res->successful()) {
                return trim($res->json()['candidates'][0]['content']['parts'][0]['text'] ?? '');
            }
        } catch (\Exception $e) {
            Log::error('Gemini API call failed', ['error' => $e->getMessage()]);
        }

        return '';
    }

    private function transcribeAudioWithGemini(string $audioBytes, string $mimeType, string $artisanName, string $craftName, string $lang): string
    {
        $apiKey = config('services.gemini.api_key');
        if (!$apiKey || $audioBytes === '') {
            return '';
        }

        $langLabels = [
            'fon' => 'Fon/Gun (Bénin)',
            'gun' => 'Gun (Bénin)',
            'yoruba' => 'Yoruba',
            'fr' => 'français',
            'en' => 'anglais',
        ];
        $langLabel = $langLabels[$lang] ?? $lang;

        $model = config('services.gemini.model', 'gemini-3.5-flash-lite');
        $prompt = "Transcris fidèlement cet enregistrement audio en {$langLabel}. "
            . "L'extrait est une archive vocale de l'artisan {$artisanName} ({$craftName}). "
            . "Retourne uniquement la transcription dans la langue parlée, sans traduction, sans commentaire ni guillemets. "
            . "Si l'audio est inaudible ou vide, réponds par une chaîne vide.";

        try {
            $res = Http::withHeaders(['Content-Type' => 'application/json'])
                ->timeout(90)
                ->post(
                    "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}",
                    [
                        'contents' => [[
                            'role' => 'user',
                            'parts' => [
                                [
                                    'inline_data' => [
                                        'mime_type' => $mimeType,
                                        'data' => base64_encode($audioBytes),
                                    ],
                                ],
                                ['text' => $prompt],
                            ],
                        ]],
                        'generationConfig' => [
                            'temperature' => 0.1,
                            'maxOutputTokens' => 1200,
                        ],
                    ]
                );

            if (!$res->successful()) {
                Log::warning('Gemini Voice transcription HTTP error', [
                    'status' => $res->status(),
                    'body' => substr($res->body(), 0, 500),
                ]);
                return '';
            }

            return trim((string) ($res->json('candidates.0.content.parts.0.text') ?? ''));
        } catch (\Throwable $e) {
            Log::error('Gemini Voice transcription error', ['error' => $e->getMessage()]);
            return '';
        }
    }

    private function translateWithGemini(string $text, string $sourceLang, string $targetLang): string
    {
        if (empty(trim($text))) return $text;

        $langLabels = [
            'fon' => 'Fon/Gun (langue béninoise)',
            'fr'  => 'français',
            'en'  => 'anglais',
        ];
        $sourceLabel = $langLabels[$sourceLang] ?? $sourceLang;
        $targetLabel = $langLabels[$targetLang] ?? $targetLang;

        $prompt = "Traduis ce texte de {$sourceLabel} vers {$targetLabel} de manière naturelle et culturellement fidèle. "
            . "Retourne uniquement la traduction, sans explication.\n\nTexte : {$text}";

        $result = $this->callGemini($prompt);
        return $result ?: $text;
    }

    private function seedLearningWords(Artisan $artisan): object
    {
        $craftName = mb_strtolower($artisan->category?->name ?? '');

        $baseWords = [
            ['local_word' => 'Kouabo',    'french_translation' => 'Bienvenue',           'english_translation' => 'Welcome',          'context' => 'greeting'],
            ['local_word' => 'Awanou',    'french_translation' => 'Merci',               'english_translation' => 'Thank you',         'context' => 'greeting'],
            ['local_word' => 'Nabi ?',    'french_translation' => 'Combien ça coûte ?',  'english_translation' => 'How much?',         'context' => 'commerce'],
            ['local_word' => 'Ɛɛ',        'french_translation' => 'Oui',                 'english_translation' => 'Yes',               'context' => 'basic'],
            ['local_word' => 'Ɔɔ',        'french_translation' => 'Non',                 'english_translation' => 'No',                'context' => 'basic'],
            ['local_word' => 'Nùjɔnǔ',   'french_translation' => 'Belle chose / Œuvre', 'english_translation' => 'Beautiful piece',   'context' => 'craft'],
            ['local_word' => 'Alɔnuzɔ',  'french_translation' => 'Artisanat',            'english_translation' => 'Handicraft',        'context' => 'craft'],
            ['local_word' => 'Wlɛnwlɛn', 'french_translation' => 'Créativité',           'english_translation' => 'Creativity',        'context' => 'craft'],
            ['local_word' => 'Xwé',      'french_translation' => 'Maison / Atelier',     'english_translation' => 'House / Workshop',  'context' => 'basic'],
            ['local_word' => 'Agbádò',   'french_translation' => 'Terre / Argile',       'english_translation' => 'Earth / Clay',      'context' => 'craft'],
        ];

        if (str_contains($craftName, 'poterie') || str_contains($craftName, 'céramique')) {
            $baseWords = array_merge($baseWords, [
                ['local_word' => 'Zɛn',    'french_translation' => 'Canari / Pot en argile', 'english_translation' => 'Clay pot',       'context' => 'craft'],
                ['local_word' => 'Fìfá',   'french_translation' => 'Argile / Terre glaise',  'english_translation' => 'Clay',           'context' => 'craft'],
                ['local_word' => 'Wlizɔ',  'french_translation' => 'Façonnage',              'english_translation' => 'Shaping',        'context' => 'craft'],
                ['local_word' => 'Gbá',    'french_translation' => 'Four de potier',         'english_translation' => "Potter's oven",  'context' => 'craft'],
            ]);
        } elseif (str_contains($craftName, 'tissage') || str_contains($craftName, 'tissu')) {
            $baseWords = array_merge($baseWords, [
                ['local_word' => 'Kanvo',  'french_translation' => 'Tissu tissé à la main', 'english_translation' => 'Woven cloth',    'context' => 'craft'],
                ['local_word' => 'Fí',     'french_translation' => 'Fil / Fibre',            'english_translation' => 'Thread',         'context' => 'craft'],
                ['local_word' => 'Ganví',  'french_translation' => 'Métier à tisser',        'english_translation' => 'Loom',           'context' => 'craft'],
            ]);
        } elseif (str_contains($craftName, 'sculpture') || str_contains($craftName, 'bois')) {
            $baseWords = array_merge($baseWords, [
                ['local_word' => 'Atín',     'french_translation' => 'Bois / Arbre',      'english_translation' => 'Wood',          'context' => 'craft'],
                ['local_word' => 'Gbɛtɛzɔ', 'french_translation' => 'Sculpture',         'english_translation' => 'Sculpture',     'context' => 'craft'],
                ['local_word' => 'Kpó',      'french_translation' => 'Masque',            'english_translation' => 'Mask',          'context' => 'craft'],
            ]);
        } elseif (str_contains($craftName, 'bijou') || str_contains($craftName, 'bronze')) {
            $baseWords = array_merge($baseWords, [
                ['local_word' => 'Weziza', 'french_translation' => 'Bijou / Parure',  'english_translation' => 'Jewelry',    'context' => 'craft'],
                ['local_word' => 'Kɔn',    'french_translation' => 'Bronze / Métal',  'english_translation' => 'Metal',      'context' => 'craft'],
            ]);
        } elseif (str_contains($craftName, 'feu') || str_contains($craftName, 'métal') || str_contains($craftName, 'forge') || str_contains($craftName, 'orfèvr')) {
            $baseWords = array_merge($baseWords, [
                ['local_word' => 'Kɔn',      'french_translation' => 'Bronze / Métal',      'english_translation' => 'Metal',           'context' => 'craft'],
                ['local_word' => 'Gbɛ́',      'french_translation' => 'Feu',                  'english_translation' => 'Fire',            'context' => 'craft'],
                ['local_word' => 'Só',       'french_translation' => 'Fer / Lame',           'english_translation' => 'Iron / Blade',    'context' => 'craft'],
                ['local_word' => 'Dinán',    'french_translation' => 'Cloche / Marteau',     'english_translation' => 'Bell / Hammer',   'context' => 'craft'],
                ['local_word' => 'Núkrɔ̀',   'french_translation' => 'Or / Bijou royal',     'english_translation' => 'Gold / Royal jewelry', 'context' => 'craft'],
            ]);
        } elseif (str_contains($craftName, 'instrument') || str_contains($craftName, 'tambour') || str_contains($craftName, 'musique')) {
            $baseWords = array_merge($baseWords, [
                ['local_word' => 'Gbin',     'french_translation' => 'Tambour',              'english_translation' => 'Drum',            'context' => 'craft'],
                ['local_word' => 'Xwédran',  'french_translation' => 'Grand tambour',        'english_translation' => 'Large drum',      'context' => 'craft'],
                ['local_word' => 'Athékpló', 'french_translation' => 'Xylophone',            'english_translation' => 'Xylophone',       'context' => 'craft'],
                ['local_word' => 'Hwan',     'french_translation' => 'Harpe',                'english_translation' => 'Harp',            'context' => 'craft'],
                ['local_word' => 'Dɔ̀n',     'french_translation' => 'Musique / Chant',      'english_translation' => 'Music / Song',    'context' => 'craft'],
            ]);
        }

        foreach ($baseWords as $w) {
            DB::table('dokun_learning_words')->insert([
                'category_id'         => $artisan->category_id,
                'local_word'          => $w['local_word'],
                'french_translation'  => $w['french_translation'],
                'english_translation' => $w['english_translation'],
                'context'             => $w['context'],
                'language'            => 'fon',
                'created_at'          => now(),
                'updated_at'          => now(),
            ]);
        }

        return DB::table('dokun_learning_words')
            ->where('category_id', $artisan->category_id)
            ->get();
    }
}
