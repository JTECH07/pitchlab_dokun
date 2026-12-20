<?php

namespace App\Http\Controllers;

use App\Models\LoyaltyEvent;
use App\Models\Product;
use App\Models\SavoirFaire;
use App\Models\Story;
use App\Models\StoryScene;
use Illuminate\Http\Request;

/**
 * ƉƆKUN Play — quatre mini-jeux (cahier des charges, §6) :
 *  - guess  : deviner le savoir-faire d'après sa description
 *  - object : retrouver l'objet d'après sa photo
 *  - order  : remettre les étapes d'une histoire dans l'ordre
 *  - quiz   : quiz historique tiré des scènes des histoires
 * Une bonne réponse rapporte +15 XP, dans la limite de 5 victoires/jour
 * tous modes confondus.
 */
class PlayController extends Controller
{
    private const POINTS_PER_WIN = 15;

    private const MAX_WINS_PER_DAY = 5;

    /**
     * GET /jouer?mode=guess|object|order|quiz — page du mini-jeu demandé.
     */
    public function index(Request $request)
    {
        $mode = in_array($request->query('mode'), ['guess', 'object', 'order', 'quiz'], true)
            ? $request->input('mode')
            : 'guess';

        $data = ['mode' => $mode];

        switch ($mode) {
            case 'object':
                $data += $this->objectGameData();
                break;
            case 'order':
                $data += $this->orderGameData();
                break;
            case 'quiz':
                $data += $this->quizGameData();
                break;
            default:
                $data += $this->guessGameData();
        }

        return view('play.index', $data);
    }

    private function guessGameData(): array
    {
        $sf = SavoirFaire::with(['category', 'artisans'])->whereHas('artisans')->inRandomOrder()->take(4)->get();
        if ($sf->count() < 2) {
            $sf = SavoirFaire::all()->take(4);
        }

        return [
            // Première carte : la cible, les autres : les pièges.
            'target' => $sf->first(),
            'choices' => $sf->shuffle(),
            'sf' => $sf,
        ];
    }

    private function objectGameData(): array
    {
        $products = Product::where('is_available', true)->inRandomOrder()->take(4)->get();

        if ($products->count() >= 2) {
            return [
                'objectType' => 'product',
                'objectTarget' => $products->first(),
                'objectChoices' => $products->shuffle(),
            ];
        }

        $sf = SavoirFaire::with(['category', 'artisans'])->whereHas('artisans')->inRandomOrder()->take(4)->get();
        if ($sf->count() < 2) {
            $sf = SavoirFaire::all()->take(4);
        }

        return [
            'objectType' => 'savoir_faire',
            'objectTarget' => $sf->first(),
            'objectChoices' => $sf->shuffle(),
        ];
    }

    private function orderGameData(): array
    {
        $story = Story::where('is_published', true)
            ->with('scenes')
            ->has('scenes', '>=', 3)
            ->inRandomOrder()
            ->get()
            ->first(fn (Story $candidate) => $candidate->scenes->every(
                fn (StoryScene $scene) => !empty($scene->title)
            ));

        if (!$story) {
            return ['orderStory' => null, 'orderShuffled' => collect(), 'correctOrderIds' => []];
        }

        $correctIds = $story->scenes->pluck('id')->all();

        return [
            'orderStory' => $story,
            'orderShuffled' => $story->scenes->shuffle(),
            'correctOrderIds' => $correctIds,
        ];
    }

    private function quizGameData(): array
    {
        $scene = StoryScene::query()
            ->whereHas('story', fn ($query) => $query->where('is_published', true))
            ->whereNotNull('quiz_question')
            ->whereNotNull('quiz_options')
            ->whereNotNull('quiz_answer')
            ->inRandomOrder()
            ->first();

        return [
            'quizScene' => $scene,
            'quizChoices' => $scene ? collect($scene->quiz_options)->shuffle()->all() : [],
        ];
    }

    /**
     * POST /jouer/guess — vérifie la réponse et récompense.
     */
    public function guess(Request $request)
    {
        $validated = $request->validate([
            'target_id' => 'required|exists:savoir_faires,id',
            'answer_id' => 'required|exists:savoir_faires,id',
        ]);

        $correct = (int) $validated['target_id'] === (int) $validated['answer_id'];
        $target = SavoirFaire::find($validated['target_id']);

        return $this->respond($request, $correct, $target?->only(['id', 'name', 'description']) ?? [], 'guess');
    }

    /**
     * POST /jouer/object — retrouver l'objet d'après sa photo.
     */
    public function object(Request $request)
    {
        $validated = $request->validate([
            'target_type' => 'required|in:product,savoir_faire',
            'target_id' => 'required|integer',
            'answer_id' => 'required|integer',
        ]);

        $table = $validated['target_type'] === 'product' ? 'products' : 'savoir_faires';
        $request->validate([
            'target_id' => 'exists:' . $table . ',id',
            'answer_id' => 'exists:' . $table . ',id',
        ]);

        $correct = (int) $validated['target_id'] === (int) $validated['answer_id'];
        $model = $validated['target_type'] === 'product'
            ? Product::find($validated['target_id'])
            : SavoirFaire::find($validated['target_id']);

        return $this->respond($request, $correct, $model?->only(['id', 'name']) ?? [], 'object');
    }

    /**
     * POST /jouer/order — remettre les scènes dans l'ordre.
     */
    public function order(Request $request)
    {
        $validated = $request->validate([
            'story_id' => 'required|exists:stories,id',
            'order' => 'required|string|max:500',
        ]);

        $story = Story::with('scenes')->findOrFail($validated['story_id']);
        $expected = $story->scenes->pluck('id')->all();
        $given = collect(explode(',', $validated['order']))
            ->map(fn ($id) => (int) trim($id))
            ->filter(fn ($id) => $id > 0)
            ->values()
            ->all();

        $correct = $given === $expected;

        return $this->respond($request, $correct, ['id' => $story->id, 'name' => $story->title], 'order');
    }

    /**
     * POST /jouer/quiz — quiz historique (questions des scènes d'histoires).
     */
    public function quiz(Request $request)
    {
        $validated = $request->validate([
            'scene_id' => 'required|exists:story_scenes,id',
            'answer' => 'required|string|max:255',
        ]);

        $scene = StoryScene::findOrFail($validated['scene_id']);
        abort_unless($scene->quiz_question && $scene->quiz_answer, 404);

        $correct = $validated['answer'] === $scene->quiz_answer;

        return $this->respond($request, $correct, [
            'id' => $scene->id,
            'name' => $scene->quiz_question,
            'answer' => $scene->quiz_answer,
        ], 'quiz');
    }

    private function respond(Request $request, bool $correct, array $target, string $mode)
    {
        $won = $correct && $this->awardWin($request->user());

        if ($request->expectsJson()) {
            return response()->json(['correct' => $correct, 'won' => $won, 'target' => $target]);
        }

        $redirect = $mode === 'guess'
            ? redirect()->route('play.index')
            : redirect()->route('play.index', ['mode' => $mode]);

        return $redirect->with(
            $correct ? 'success' : 'error',
            $correct
                ? ($won ? 'Bravo ! +' . self::POINTS_PER_WIN . ' XP' : 'Bonne réponse !')
                : 'Pas tout à fait… réessayez !'
        );
    }

    /** Anti-abus partagé entre modes : 5 victoires récompensées par jour max. */
    private function awardWin($user): bool
    {
        if (!$user) {
            return false;
        }

        $todayCount = LoyaltyEvent::where('user_id', $user->id)
            ->where('code', 'play_win')->whereDate('created_at', today())->count();
        if ($todayCount >= self::MAX_WINS_PER_DAY) {
            return false;
        }

        app(\App\Services\LoyaltyService::class)->award($user, 'play_win');

        return true;
    }
}
