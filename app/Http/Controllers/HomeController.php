<?php

namespace App\Http\Controllers;

use App\Models\Artisan;
use App\Models\Category;
use App\Models\Review;
use App\Models\SavoirFaire;
use App\Models\User;

class HomeController extends Controller
{
    public function index()
    {
        $categories = Category::all();
        // 5 artisans pour le carrousel de présentation
        $artisans = Artisan::with('savoirFaires')->where('status', 'published')->latest()->take(5)->get();
        // Compteurs réels affichés dans la barre de statistiques
        $artisansCount = Artisan::where('status', 'published')->count();
        $categoriesCount = Category::count();
        // Nombre d'artisans publiés par catégorie (badges des cartes savoir-faire)
        $artisanCounts = Artisan::where('status', 'published')
            ->whereNotNull('category_id')
            ->selectRaw('category_id, COUNT(*) as total')
            ->groupBy('category_id')
            ->pluck('total', 'category_id');
        // TOUS les artisans publiés géolocalisés pour la carte d'accueil
        $mapArtisans = Artisan::with('savoirFaires')
            ->where('status', 'published')
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->get()
            ->each(fn ($a) => $a->append('image_url'));
        $quartiers = MapController::quartiersWithArtisans();

        $visitorCount = User::count();

        // Savoir-faire mis en avant dans le carrousel.
        $featuredSavoirFaires = SavoirFaire::with('category')->take(5)->get();

        // Témoignages publiés (les plus récents).
        $testimonials = Review::with('user', 'artisan')
            ->where('status', 'published')
            ->latest()
            ->take(6)
            ->get();

        // Remplacez ces entrées par vos partenaires réels (nom, url, logo, desc).
        // 'logo' => '/chemin/vers/logo.svg' affiche le vrai logo (normalisé en zone fixe,
        // monochrome au repos, couleur au survol) ; null = tuile avec initiales.
        $partners = [
            ['name' => 'Institutions culturelles', 'initials' => 'IC', 'logo' => null, 'url' => route('contact'), 'desc' => 'Ministères, musées et centres culturels'],
            ['name' => 'Offices de tourisme', 'initials' => 'OT', 'logo' => null, 'url' => route('contact'), 'desc' => 'Promotion du territoire et des visites'],
            ['name' => 'Universités & recherche', 'initials' => 'UR', 'logo' => null, 'url' => route('contact'), 'desc' => 'Transmission et recherche sur le patrimoine'],
            ['name' => 'Médias partenaires', 'initials' => 'MP', 'logo' => null, 'url' => route('contact'), 'desc' => 'Récits et diffusion de la culture béninoise'],
            ['name' => 'ONG & fondations', 'initials' => 'OF', 'logo' => null, 'url' => route('contact'), 'desc' => 'Soutien aux artisans et aux communautés'],
        ];

        // Réseaux sociaux : seules les URLs configurées (SOCIAL_*_URL) s'affichent,
        // plus une carte contact permanente vers le formulaire.
        $socialConfig = (array) config('dokun.social_links', []);
        $socials = collect(['facebook', 'instagram', 'tiktok', 'youtube', 'whatsapp'])
            ->filter(fn ($key) => !empty($socialConfig[$key] ?? null))
            ->map(fn ($key) => [
                'key' => $key,
                'icon' => $key,
                'url' => $socialConfig[$key],
                'external' => true,
            ])
            ->values()
            ->all();
        $socials[] = [
            'key' => 'contact',
            'icon' => 'message',
            'url' => route('contact'),
            'external' => false,
        ];

        // Actualités éditoriales statiques : modifiables directement ici.
        $news = [
            [
                'title' => 'ƉƆKUN Moments : partagez vos souvenirs d\'atelier',
                'excerpt' => 'Une photo, une vidéo, un récit : conservez et partagez les moments vécus aux côtés des artisans.',
                'image' => 'images/poterie_en_action.png',
                'url' => route('moments.index'),
                'date' => 'Décembre 2026',
                'tag' => 'Communauté',
            ],
            [
                'title' => 'Les voix du patrimoine s\'archivent',
                'excerpt' => 'ƉƆKUN Voice collecte les récits des maîtres artisans en fon et en gun pour les transmettre aux nouvelles générations.',
                'image' => 'images/tisserand.jpg',
                'url' => route('artisans.index'),
                'date' => 'Novembre 2026',
                'tag' => 'Patrimoine',
            ],
            [
                'title' => 'Porto-Novo, capitale du patrimoine vivant',
                'excerpt' => 'Parcourez la carte interactive et rencontrez les artisans de Catchi, Djradjè, Haussoumi et bien d\'autres quartiers.',
                'image' => 'images/drum.jpg',
                'url' => route('carte'),
                'date' => 'Octobre 2026',
                'tag' => 'Territoire',
            ],
        ];

        return view('welcome', compact(
            'categories',
            'artisans',
            'mapArtisans',
            'quartiers',
            'artisansCount',
            'categoriesCount',
            'artisanCounts',
            'visitorCount',
            'featuredSavoirFaires',
            'testimonials',
            'partners',
            'socials',
            'news'
        ));
    }
}
