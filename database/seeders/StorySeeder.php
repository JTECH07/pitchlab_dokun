<?php

namespace Database\Seeders;

use App\Models\Artisan;
use App\Models\SavoirFaire;
use App\Models\Story;
use Illuminate\Database\Seeder;

class StorySeeder extends Seeder
{
    public function run(): void
    {
        $artisan = Artisan::whereHas('user', fn ($q) => $q->where('email', 'artisan1@dokun.bj'))->first();
        $savoirFaire = SavoirFaire::where('slug', 'poterie-terre-cuite')->first();

        $story = Story::firstOrCreate(
            ['slug' => 'le-secret-du-canari-argile'],
            [
                'title' => 'Le secret du canari : de la terre à la flamme',
                'summary' => 'Suivez Koffi Dossou dans son atelier de Catchi : de l\'argile brute au canari qui chante sous le feu.',
                'cover_image_path' => 'images/poterie_en_action.png',
                'artisan_id' => $artisan?->id,
                'savoir_faire_id' => $savoirFaire?->id,
                'language' => 'fr',
                'is_published' => true,
                'is_featured' => true,
                'published_at' => now(),
            ]
        );

        if ($story->scenes()->exists()) {
            return;
        }

        $story->scenes()->createMany([
            [
                'position' => 1,
                'title' => 'L\'argile de la lagune',
                'narrative' => 'À l\'aube, Koffi part chercher l\'argile sur les rives de la lagune. La terre est lourde, humide, encore habitée par l\'eau. Il la malaxe entre ses paumes : c\'est le premier dialogue entre l\'artisan et son matériau.',
                'image_path' => 'images/poterie_en_action.png',
                'local_word' => 'Ayikun',
                'local_translation' => 'L\'argile, la terre qui se travaille',
                'quiz_question' => 'Quel est le premier geste de Koffi avant de façonner le canari ?',
                'quiz_options' => ['Malaxer l\'argile', 'Peindre le canari', 'Cuire le bois', 'Tisser le raphia'],
                'quiz_answer' => 'Malaxer l\'argile',
            ],
            [
                'position' => 2,
                'title' => 'La danse des colombins',
                'narrative' => 'Sans tour de potier, Koffi monte le canari en superposant des colombins d\'argile. Chaque anneau est lissé au doigt, puis décoré d\'un motif à la pointe de bois. Le profil rond du canari naît peu à peu.',
                'image_path' => 'images/artisans/koffi_dossou.png',
                'local_word' => 'Kpo',
                'local_translation' => 'Façonner, modeler avec les mains',
                'quiz_question' => 'Quelle technique Koffi utilise-t-il pour monter le canari ?',
                'quiz_options' => ['Les colombins', 'Le moulage en plâtre', 'Le tour électrique', 'La sculpture sur bois'],
                'quiz_answer' => 'Les colombins',
            ],
            [
                'position' => 3,
                'title' => 'Le feu qui révèle',
                'narrative' => 'Après le séchage, les canaris prennent place dans la cuisson. Le feu transforme la terre fragile en céramique sonore. Koffi écoute : un canari bien cuit chante lorsqu\'on le frappe du doigt. Son atelier vous attend pour essayer à votre tour.',
                'image_path' => 'images/artisans/koffi_dossou.png',
                'local_word' => 'Ina',
                'local_translation' => 'Le feu',
                'quiz_question' => 'Qu\'est-ce qui transforme l\'argile sèche en céramique solide ?',
                'quiz_options' => ['L\'eau', 'Le feu', 'Le sable', 'Le vent'],
                'quiz_answer' => 'Le feu',
            ],
        ]);
    }
}
