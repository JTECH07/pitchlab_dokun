<?php

namespace App\Http\Controllers;

use App\Models\Artisan;
use App\Models\Category;
use App\Models\SavoirFaire;
use Illuminate\Http\Request;

class ArtisanPublicController extends Controller
{
    public function index(Request $request)
    {
        $query = Artisan::with('savoirFaires')->where('status', 'published');

        if ($request->filled('search')) {
            $search = $request->search;
            // "ilike" n'existe que sur PostgreSQL ; "like" est insensible à la casse sur SQLite.
            $operator = \Illuminate\Support\Facades\DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $keywordQuery = (clone $query)->where(function($q) use ($search, $operator) {
                $q->where('first_name', $operator, "%{$search}%")
                  ->orWhere('last_name', $operator, "%{$search}%")
                  ->orWhere('professional_name', $operator, "%{$search}%")
                  ->orWhere('description', $operator, "%{$search}%");
            });

            if ($keywordQuery->exists()) {
                $query->whereIn('id', $keywordQuery->select('id'));
            } else {
                // Repli sémantique (RAG) : aucun mot-clé ne matche, on cherche par le sens.
                $semanticIds = app(\App\Services\SemanticSearchService::class)->searchArtisanIds($search);
                $query->whereIn('id', $semanticIds);
            }
        }

        if ($request->filled('savoir_faire')) {
            $sfId = $request->savoir_faire;
            $query->whereHas('savoirFaires', function($q) use ($sfId) {
                $q->where('savoir_faires.id', $sfId);
            });
        }

        $artisans = $query->latest()->paginate(12)->withQueryString();
        $savoirFaires = SavoirFaire::orderBy('name')->get();
        $categories = Category::with('savoirFaires')->get();

        $favoriteIds = auth()->check()
            ? \App\Models\ArtisanFavorite::where('user_id', auth()->id())->pluck('artisan_id')->all()
            : [];

        return view('artisans.index', compact('artisans', 'savoirFaires', 'categories', 'favoriteIds'));
    }

    public function show($id)
    {
        $artisan = Artisan::with([
            'savoirFaires',
            'media' => fn ($query) => $query->where('status', 'published'),
            'experiences' => fn ($query) => $query->where('is_published', true),
            'reviews' => fn ($query) => $query->where('status', 'published'),
            'reviews.user',
            'reservations' => fn ($query) => $query->where('user_id', auth()->id())->where('status', 'completed'),
        ])->findOrFail($id);
        return view('artisan', compact('artisan'));
    }
}
