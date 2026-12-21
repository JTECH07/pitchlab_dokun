<?php

namespace Database\Seeders;

use App\Models\NewsPost;
use Illuminate\Database\Seeder;

class NewsSeeder extends Seeder
{
    public function run(): void
    {
        $posts = [
            [
                'title_fr' => 'ƉƆKUN Moments : partagez vos souvenirs d\'atelier',
                'title_en' => 'ƉƆKUN Moments: share your workshop memories',
                'excerpt_fr' => 'Une photo, une vidéo, un récit : conservez et partagez les moments vécus aux côtés des artisans.',
                'excerpt_en' => 'A photo, a video, a story: keep and share the moments lived with artisans.',
                'image_path' => 'images/poterie_en_action.png',
                'url' => '/moments',
                'tag' => 'Communauté',
                'published_at' => now(),
                'sort_order' => 1,
            ],
            [
                'title_fr' => 'Les voix du patrimoine s\'archivent',
                'title_en' => 'Voices of the heritage are being archived',
                'excerpt_fr' => 'ƉƆKUN Voice collecte les récits des maîtres artisans en fon et en gun pour les transmettre aux nouvelles générations.',
                'excerpt_en' => 'ƉƆKUN Voice collects master artisans\' stories in Fon and Gun to pass them on to younger generations.',
                'image_path' => 'images/tisserand.jpg',
                'url' => '/artisans',
                'tag' => 'Patrimoine',
                'published_at' => now()->subWeek(),
                'sort_order' => 2,
            ],
            [
                'title_fr' => 'Porto-Novo, capitale du patrimoine vivant',
                'title_en' => 'Porto-Novo, capital of living heritage',
                'excerpt_fr' => 'Parcourez la carte interactive et rencontrez les artisans de Catchi, Djradjè, Haussoumi et bien d\'autres quartiers.',
                'excerpt_en' => 'Browse the interactive map and meet artisans from Catchi, Djradjè, Haussoumi and many other districts.',
                'image_path' => 'images/drum.jpg',
                'url' => '/carte',
                'tag' => 'Territoire',
                'published_at' => now()->subWeeks(2),
                'sort_order' => 3,
            ],
        ];

        foreach ($posts as $post) {
            NewsPost::updateOrCreate(
                ['title_fr' => $post['title_fr']],
                $post + ['is_active' => true]
            );
        }
    }
}
