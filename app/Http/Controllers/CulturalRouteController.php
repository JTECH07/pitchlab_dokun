<?php

namespace App\Http\Controllers;

use App\Models\CulturalRoute;

class CulturalRouteController extends Controller
{
    public function index()
    {
        $routes = CulturalRoute::query()
            ->where('is_published', true)
            ->withCount('steps')
            ->orderByDesc('is_featured')
            ->latest('published_at')
            ->paginate(9);

        return view('cultural-routes.index', compact('routes'));
    }

    public function show(CulturalRoute $culturalRoute)
    {
        $canPreview = auth()->check() && auth()->user()->role === 'admin';

        abort_unless($culturalRoute->is_published || $canPreview, 404);

        $culturalRoute->load(['steps.experience.artisan', 'steps.artisan']);

        $markers = $culturalRoute->steps
            ->map(fn ($step) => [
                'title' => $step->display_title,
                'coordinates' => $step->coordinates,
            ])
            ->filter(fn ($marker) => $marker['coordinates'] !== null)
            ->values();

        return view('cultural-routes.show', compact('culturalRoute', 'markers'));
    }
}
