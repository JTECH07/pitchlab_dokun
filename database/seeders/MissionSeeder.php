<?php

namespace Database\Seeders;

use App\Models\Mission;
use Illuminate\Database\Seeder;

class MissionSeeder extends Seeder
{
    public function run(): void
    {
        $missions = [
            [
                'code' => 'weekly_lessons',
                'title_fr' => 'Apprenti polyglotte',
                'title_en' => 'Budding Polyglot',
                'desc_fr' => 'Termine 2 leçons Learn cette semaine',
                'desc_en' => 'Complete 2 Learn lessons this week',
                'metric' => 'lesson_completed',
                'target' => 2,
                'xp_reward' => 50,
                'sort_order' => 1,
            ],
            [
                'code' => 'weekly_stories',
                'title_fr' => 'Dévoreur d\'histoires',
                'title_en' => 'Story Devourer',
                'desc_fr' => 'Termine 1 histoire ƉƆKUN Stories cette semaine',
                'desc_en' => 'Finish 1 ƉƆKUN Stories story this week',
                'metric' => 'story_completed',
                'target' => 1,
                'xp_reward' => 50,
                'sort_order' => 2,
            ],
            [
                'code' => 'weekly_play',
                'title_fr' => 'Esprit joueur',
                'title_en' => 'Playful Spirit',
                'desc_fr' => 'Gagne 3 parties à ƉƆKUN Play cette semaine',
                'desc_en' => 'Win 3 ƉƆKUN Play games this week',
                'metric' => 'play_win',
                'target' => 3,
                'xp_reward' => 40,
                'sort_order' => 3,
            ],
            [
                'code' => 'weekly_explorer',
                'title_fr' => 'Globe-trotteur culturel',
                'title_en' => 'Cultural Globetrotter',
                'desc_fr' => 'Réserve 1 expérience cette semaine',
                'desc_en' => 'Book 1 experience this week',
                'metric' => 'reservation_made',
                'target' => 1,
                'xp_reward' => 80,
                'sort_order' => 4,
            ],
        ];

        foreach ($missions as $mission) {
            Mission::updateOrCreate(['code' => $mission['code']], $mission + ['is_active' => true]);
        }
    }
}
