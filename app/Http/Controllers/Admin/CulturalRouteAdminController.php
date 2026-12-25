<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Artisan;
use App\Models\CulturalRoute;
use App\Models\CulturalRouteStep;
use App\Models\Experience;
use App\Support\MediaStorage;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CulturalRouteAdminController extends Controller
{
    public function index()
    {
        $routes = CulturalRoute::withCount('steps')
            ->latest()
            ->paginate(15);

        return view('admin.cultural-routes.index', compact('routes'));
    }

    public function create()
    {
        $route = new CulturalRoute(['is_published' => false, 'is_featured' => false]);
        $steps = collect([new CulturalRouteStep(['position' => 1])]);

        return view('admin.cultural-routes.form', $this->formData($route, $steps));
    }

    public function store(Request $request)
    {
        $validated = $this->validatePayload($request);
        $steps = $validated['steps'];
        unset($validated['steps'], $validated['cover']);

        $validated['is_published'] = $request->boolean('is_published');
        $validated['is_featured'] = $request->boolean('is_featured');
        $validated['published_at'] = $validated['is_published'] ? now() : null;

        $normalized = $this->normalizeSteps($steps);

        if ($request->hasFile('cover')) {
            $validated['cover_image_path'] = MediaStorage::store($request->file('cover'), 'routes/covers');
        }

        $route = CulturalRoute::create($validated);
        $this->syncSteps($route, $normalized);

        return redirect()->route('admin.cultural-routes.index')->with('success', 'Parcours créé avec succès.');
    }

    public function edit(CulturalRoute $culturalRoute)
    {
        $culturalRoute->load('steps');
        $steps = $culturalRoute->steps->isNotEmpty()
            ? $culturalRoute->steps
            : collect([new CulturalRouteStep(['position' => 1])]);

        return view('admin.cultural-routes.form', $this->formData($culturalRoute, $steps));
    }

    public function update(Request $request, CulturalRoute $culturalRoute)
    {
        $validated = $this->validatePayload($request, $culturalRoute);
        $steps = $validated['steps'];
        unset($validated['steps'], $validated['cover']);

        $validated['is_published'] = $request->boolean('is_published');
        $validated['is_featured'] = $request->boolean('is_featured');
        if ($validated['is_published'] && ! $culturalRoute->published_at) {
            $validated['published_at'] = now();
        } elseif (! $validated['is_published']) {
            $validated['published_at'] = null;
        }

        $normalized = $this->normalizeSteps($steps);

        if ($request->hasFile('cover')) {
            if ($culturalRoute->cover_image_path && str_starts_with($culturalRoute->cover_image_path, 'routes/')) {
                MediaStorage::delete($culturalRoute->cover_image_path);
            }
            $validated['cover_image_path'] = MediaStorage::store($request->file('cover'), 'routes/covers');
        }

        $culturalRoute->update($validated);
        $culturalRoute->steps()->delete();
        $this->syncSteps($culturalRoute, $normalized);

        return redirect()->route('admin.cultural-routes.index')->with('success', 'Parcours mis à jour.');
    }

    public function togglePublished(CulturalRoute $culturalRoute)
    {
        $culturalRoute->update([
            'is_published' => ! $culturalRoute->is_published,
            'published_at' => ! $culturalRoute->is_published ? now() : null,
        ]);

        return back()->with('success', $culturalRoute->is_published ? 'Parcours publié.' : 'Parcours dépublié.');
    }

    public function destroy(CulturalRoute $culturalRoute)
    {
        if ($culturalRoute->cover_image_path && str_starts_with($culturalRoute->cover_image_path, 'routes/')) {
            MediaStorage::delete($culturalRoute->cover_image_path);
        }

        $culturalRoute->delete();

        return back()->with('success', 'Parcours supprimé.');
    }

    private function formData(CulturalRoute $route, $steps): array
    {
        return [
            'route' => $route,
            'steps' => $steps,
            'experiences' => Experience::where('is_published', true)->orderBy('title')->get(),
            'artisans' => Artisan::where('status', 'published')->orderBy('first_name')->get(),
        ];
    }

    private function validatePayload(Request $request, ?CulturalRoute $route = null): array
    {
        return $request->validate([
            'title' => 'required|string|max:255',
            'summary' => 'nullable|string|max:2000',
            'description' => 'nullable|string|max:10000',
            'duration_minutes' => 'nullable|integer|min:0|max:10080',
            'cover' => 'nullable|image|max:4096',
            'is_published' => 'boolean',
            'is_featured' => 'boolean',
            'steps' => 'required|array|min:1',
            'steps.*.title' => 'nullable|string|max:255',
            'steps.*.description' => 'nullable|string|max:5000',
            'steps.*.duration_minutes' => 'nullable|integer|min:0|max:1440',
            'steps.*.experience_id' => 'nullable|exists:experiences,id',
            'steps.*.artisan_id' => 'nullable|exists:artisans,id',
            'steps.*.address' => 'nullable|string|max:255',
            'steps.*.latitude' => 'nullable|numeric|between:-90,90',
            'steps.*.longitude' => 'nullable|numeric|between:-180,180',
        ]);
    }

    /**
     * Ignore les lignes entièrement vides (ligne d'ajout du formulaire) et
     * exige au moins une étape identifiable (titre, expérience ou artisan).
     */
    private function normalizeSteps(array $steps): array
    {
        $normalized = [];

        foreach (array_values($steps) as $index => $step) {
            $title = trim((string) ($step['title'] ?? ''));
            $description = trim((string) ($step['description'] ?? ''));
            $experienceId = ! empty($step['experience_id']) ? (int) $step['experience_id'] : null;
            $artisanId = ! empty($step['artisan_id']) ? (int) $step['artisan_id'] : null;

            $isEmpty = $title === ''
                && $description === ''
                && $experienceId === null
                && $artisanId === null
                && empty($step['duration_minutes'])
                && trim((string) ($step['address'] ?? '')) === '';

            if ($isEmpty) {
                continue;
            }

            if ($title === '' && $experienceId === null && $artisanId === null) {
                throw ValidationException::withMessages([
                    "steps.{$index}.title" => 'Chaque étape doit avoir un titre, une expérience liée ou un artisan lié.',
                ]);
            }

            $normalized[] = [
                'position' => count($normalized) + 1,
                'title' => $title !== '' ? $title : null,
                'description' => $description !== '' ? $description : null,
                'duration_minutes' => ! empty($step['duration_minutes']) ? (int) $step['duration_minutes'] : null,
                'experience_id' => $experienceId,
                'artisan_id' => $artisanId,
                'address' => trim((string) ($step['address'] ?? '')) !== '' ? trim((string) ($step['address'])) : null,
                'latitude' => ($step['latitude'] ?? '') !== '' ? (float) $step['latitude'] : null,
                'longitude' => ($step['longitude'] ?? '') !== '' ? (float) $step['longitude'] : null,
            ];
        }

        if ($normalized === []) {
            throw ValidationException::withMessages([
                'steps' => 'Le parcours doit contenir au moins une étape.',
            ]);
        }

        return $normalized;
    }

    private function syncSteps(CulturalRoute $route, array $steps): void
    {
        foreach ($steps as $step) {
            $route->steps()->create($step);
        }
    }
}
