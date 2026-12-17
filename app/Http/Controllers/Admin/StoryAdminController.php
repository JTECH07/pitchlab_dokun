<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Artisan;
use App\Models\SavoirFaire;
use App\Models\Story;
use App\Models\StoryScene;
use App\Support\MediaStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StoryAdminController extends Controller
{
    public function index()
    {
        $stories = Story::with(['artisan', 'savoirFaire'])
            ->withCount('scenes')
            ->latest()
            ->paginate(15);

        return view('admin.stories.index', compact('stories'));
    }

    public function create()
    {
        $story = new Story(['language' => 'fr', 'is_published' => false, 'is_featured' => false]);
        $scenes = collect([new StoryScene(['position' => 1])]);
        $artisans = Artisan::where('status', 'published')->orderBy('first_name')->get();
        $savoirFaires = SavoirFaire::orderBy('name')->get();

        return view('admin.stories.form', compact('story', 'scenes', 'artisans', 'savoirFaires'));
    }

    public function store(Request $request)
    {
        $validated = $this->validatePayload($request);
        $scenes = $validated['scenes'];
        unset($validated['scenes'], $validated['cover']);

        $validated['is_published'] = $request->boolean('is_published');
        $validated['is_featured'] = $request->boolean('is_featured');
        $validated['published_at'] = $validated['is_published'] ? now() : null;

        // Valider les scènes (dont la cohérence du quiz) avant toute écriture.
        $normalized = $this->normalizeScenes($scenes);

        if ($request->hasFile('cover')) {
            $validated['cover_image_path'] = MediaStorage::store($request->file('cover'), 'stories/covers');
        }

        $story = Story::create($validated);
        $this->syncScenes($story, $normalized, []);

        return redirect()->route('admin.stories.index')->with('success', 'Histoire créée avec succès.');
    }

    public function edit(Story $story)
    {
        $story->load('scenes');
        $scenes = $story->scenes->isNotEmpty() ? $story->scenes : collect([new StoryScene(['position' => 1])]);
        $artisans = Artisan::where('status', 'published')->orderBy('first_name')->get();
        $savoirFaires = SavoirFaire::orderBy('name')->get();

        return view('admin.stories.form', compact('story', 'scenes', 'artisans', 'savoirFaires'));
    }

    public function update(Request $request, Story $story)
    {
        $validated = $this->validatePayload($request, $story);
        $scenes = $validated['scenes'];
        unset($validated['scenes'], $validated['cover']);

        $validated['is_published'] = $request->boolean('is_published');
        $validated['is_featured'] = $request->boolean('is_featured');
        if ($validated['is_published'] && ! $story->published_at) {
            $validated['published_at'] = now();
        } elseif (! $validated['is_published']) {
            $validated['published_at'] = null;
        }

        // Valider les scènes (dont la cohérence du quiz) avant toute écriture.
        $normalized = $this->normalizeScenes($scenes, $story);

        if ($request->hasFile('cover')) {
            if ($story->cover_image_path && str_starts_with($story->cover_image_path, 'stories/')) {
                MediaStorage::delete($story->cover_image_path);
            }
            $validated['cover_image_path'] = MediaStorage::store($request->file('cover'), 'stories/covers');
        }

        $story->update($validated);

        $oldImages = $story->scenes()->pluck('image_path')->filter()->all();
        $oldAudios = $story->scenes()->pluck('audio_path')->filter()->all();
        $story->scenes()->delete();
        $this->syncScenes($story, $normalized, array_merge($oldImages, $oldAudios));

        return redirect()->route('admin.stories.index')->with('success', 'Histoire mise à jour.');
    }

    public function togglePublished(Story $story)
    {
        $story->update([
            'is_published' => ! $story->is_published,
            'published_at' => ! $story->is_published ? now() : null,
        ]);

        return back()->with('success', $story->is_published ? 'Histoire publiée.' : 'Histoire dépubliée.');
    }

    public function destroy(Story $story)
    {
        if ($story->cover_image_path && str_starts_with($story->cover_image_path, 'stories/')) {
            MediaStorage::delete($story->cover_image_path);
        }

        foreach ($story->scenes as $scene) {
            if ($scene->image_path && str_starts_with($scene->image_path, 'stories/')) {
                MediaStorage::delete($scene->image_path);
            }
            if ($scene->audio_path && str_starts_with($scene->audio_path, 'stories/')) {
                MediaStorage::delete($scene->audio_path);
            }
        }

        $story->delete();

        return back()->with('success', 'Histoire supprimée.');
    }

    private function validatePayload(Request $request, ?Story $story = null): array
    {
        return $request->validate([
            'title' => 'required|string|max:255',
            'summary' => 'nullable|string|max:2000',
            'artisan_id' => 'nullable|exists:artisans,id',
            'savoir_faire_id' => 'nullable|exists:savoir_faires,id',
            'language' => 'nullable|string|max:10',
            'cover' => 'nullable|image|max:4096',
            'is_published' => 'boolean',
            'is_featured' => 'boolean',
            'scenes' => 'required|array|min:1',
            'scenes.*.title' => 'nullable|string|max:255',
            'scenes.*.narrative' => 'required|string|max:5000',
            'scenes.*.local_word' => 'nullable|string|max:255',
            'scenes.*.local_translation' => 'nullable|string|max:500',
            'scenes.*.quiz_question' => 'nullable|string|max:1000',
            'scenes.*.quiz_options' => 'nullable|string|max:2000',
            'scenes.*.quiz_answer' => 'nullable|string|max:255',
            'scenes.*.existing_image_path' => 'nullable|string|max:500',
            'scenes.*.existing_audio_path' => 'nullable|string|max:500',
            'scenes.*.image' => 'nullable|image|max:4096',
            'scenes.*.audio' => 'nullable|file|max:20480',
        ]);
    }

    private function normalizeScenes(array $scenes, ?Story $story = null): array
    {
        $normalized = [];

        foreach (array_values($scenes) as $index => $scene) {
            $question = trim((string) ($scene['quiz_question'] ?? ''));
            $options = collect(preg_split('/\r\n|\r|\n/', (string) ($scene['quiz_options'] ?? '')))
                ->map(fn ($line) => trim($line))
                ->filter()
                ->values()
                ->all();
            $answer = trim((string) ($scene['quiz_answer'] ?? ''));

            if ($question !== '' && $answer !== '' && ! in_array($answer, $options, true)) {
                throw ValidationException::withMessages([
                    "scenes.{$index}.quiz_answer" => 'La réponse doit correspondre à l\'une des options proposées.',
                ]);
            }

            $normalized[] = [
                'position' => $index + 1,
                'title' => $scene['title'] ?? null,
                'narrative' => $scene['narrative'],
                'image_path' => $scene['existing_image_path'] ?? null,
                'audio_path' => $scene['existing_audio_path'] ?? null,
                'local_word' => $scene['local_word'] ?? null,
                'local_translation' => $scene['local_translation'] ?? null,
                'quiz_question' => $question !== '' ? $question : null,
                'quiz_options' => $question !== '' && $options ? $options : null,
                'quiz_answer' => $question !== '' && $answer !== '' ? $answer : null,
                'image_file' => $scene['image'] ?? null,
                'audio_file' => $scene['audio'] ?? null,
            ];
        }

        return $normalized;
    }

    private function syncScenes(Story $story, array $scenes, array $oldFiles): void
    {
        $keptFiles = [];

        foreach ($scenes as $scene) {
            if ($scene['image_file']) {
                $scene['image_path'] = MediaStorage::store($scene['image_file'], 'stories/scenes');
            }
            if ($scene['audio_file']) {
                $scene['audio_path'] = MediaStorage::store($scene['audio_file'], 'stories/audio');
            }

            if ($scene['image_path']) {
                $keptFiles[] = $scene['image_path'];
            }
            if ($scene['audio_path']) {
                $keptFiles[] = $scene['audio_path'];
            }

            unset($scene['image_file'], $scene['audio_file']);
            $story->scenes()->create($scene);
        }

        foreach (array_diff($oldFiles, $keptFiles) as $path) {
            if (str_starts_with($path, 'stories/')) {
                MediaStorage::delete($path);
            }
        }
    }
}
