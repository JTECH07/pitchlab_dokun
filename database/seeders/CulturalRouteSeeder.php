<?php

namespace Database\Seeders;

use App\Models\CulturalRoute;
use App\Models\Experience;
use Illuminate\Database\Seeder;

class CulturalRouteSeeder extends Seeder
{
    public function run(): void
    {
        $route = CulturalRoute::firstOrCreate(
            ['slug' => 'porto-novo-en-une-journee'],
            [
                'title' => 'Porto-Novo en une journée',
                'summary' => 'Une journée type au cœur de la capitale : poterie chez Koffi le matin, masques Gèlèdè l\'après-midi et soirée au bord de la lagune.',
                'description' => "Ce parcours enchaîne trois temps forts de Porto-Novo : la rencontre avec un potier de Catchi, la découverte de l'univers des masques Gèlèdè, puis une balade nourrie de saveurs locales. Chaque étape se réserve individuellement sur ƉƆKUN ; la durée totale affichée est indicative.",
                'cover_image_path' => 'images/poterie_en_action.png',
                'is_published' => true,
                'is_featured' => true,
                'published_at' => now(),
            ]
        );

        if ($route->steps()->exists()) {
            return;
        }

        $poterie = Experience::where('title', 'Initiation à la Poterie')->first();
        $masques = Experience::where('title', 'Visite de l\'Atelier de Masques')->first();

        $route->steps()->createMany([
            [
                'position' => 1,
                'title' => 'Matin à Catchi : l\'argile et la lagune',
                'description' => 'Commencez par le quartier des potiers : rencontrez Koffi, touchez l\'argile de la lagune et modelez votre premier canari.',
                'duration_minutes' => 60,
                'experience_id' => $poterie?->id,
                'address' => 'Catchi, Porto-Novo',
            ],
            [
                'position' => 2,
                'title' => 'L\'univers des masques Gèlèdè',
                'description' => 'Poursuivez dans l\'atelier d\'un sculpteur de masques : symboles, bois tendre et premiers coups de ciseau.',
                'duration_minutes' => 90,
                'experience_id' => $masques?->id,
                'address' => 'Porto-Novo',
            ],
            [
                'position' => 3,
                'title' => 'Pause gourmande au marché',
                'description' => 'Halte au marché pour goûter les spécialités locales et rapporter quelques produits du terroir.',
                'duration_minutes' => 45,
                'address' => 'Marché de Porto-Novo',
            ],
        ]);
    }
}
