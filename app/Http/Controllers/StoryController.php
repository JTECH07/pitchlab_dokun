<?php

namespace App\Http\Controllers;

use App\Models\Story;
use App\Models\StoryProgress;
use App\Services\LoyaltyService;
use Illuminate\Http\Request;

class StoryController extends Controller
{
    public function index()
    {
        $stories = Story::query()
            ->where('is_published', true)
            ->with(['artisan', 'savoirFaire'])
            ->withCount('scenes')
            ->orderByDesc('is_featured')
            ->latest('published_at')
            ->paginate(9);

        return view('stories.index', compact('stories'));
    }

    public function show(Request $request, Story $story)
    {
        $canPreview = auth()->check() && auth()->user()->role === 'admin';

        abort_unless($story->is_published || $canPreview, 404);

        $story->load(['scenes', 'artisan.savoirFaires', 'savoirFaire']);

        $experiences = $story->artisan
            ? $story->artisan->experiences()->where('is_published', true)->orderBy('price')->take(3)->get()
            : collect();

        $completed = false;
        if ($request->user()) {
            $completed = StoryProgress::where('story_id', $story->id)
                ->where('user_id', $request->user()->id)
                ->whereNotNull('completed_at')
                ->exists();
        }

        return view('stories.show', compact('story', 'experiences', 'completed'));
    }

    public function complete(Request $request, Story $story)
    {
        abort_unless($story->is_published, 404);

        $user = $request->user();

        $progress = StoryProgress::firstOrCreate(
            ['story_id' => $story->id, 'user_id' => $user->id],
            ['completed_at' => now()]
        );

        $awarded = 0;
        if (! $progress->completed_at) {
            $progress->update(['completed_at' => now()]);
        }

        if ($progress->wasRecentlyCreated) {
            $result = app(LoyaltyService::class)->award($user, 'story_completed', [
                'story_id' => $story->id,
            ]);
            $awarded = $result['points'];
        }

        if ($request->expectsJson()) {
            return response()->json([
                'completed' => true,
                'points' => $awarded,
                'total' => app(LoyaltyService::class)->total($user),
            ]);
        }

        return redirect()->route('stories.show', $story)
            ->with('success', 'Histoire terminée ! Votre passeport culturel a été mis à jour.');
    }
}
