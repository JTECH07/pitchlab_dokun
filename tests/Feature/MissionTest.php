<?php

namespace Tests\Feature;

use App\Models\LoyaltyEvent;
use App\Models\Mission;
use App\Models\User;
use App\Services\LoyaltyService;
use App\Services\MissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MissionTest extends TestCase
{
    use RefreshDatabase;

    private function makeMission(array $overrides = []): Mission
    {
        return Mission::create(array_merge([
            'code' => 'weekly_lessons',
            'title_fr' => 'Apprenti polyglotte',
            'title_en' => 'Budding Polyglot',
            'desc_fr' => 'Termine 2 leçons Learn cette semaine',
            'desc_en' => 'Complete 2 Learn lessons this week',
            'metric' => 'lesson_completed',
            'target' => 2,
            'xp_reward' => 50,
            'is_active' => true,
            'sort_order' => 1,
        ], $overrides));
    }

    public function test_progress_counts_only_current_week_events(): void
    {
        $this->makeMission();
        $user = User::factory()->create(['role' => 'tourist']);
        $loyalty = app(LoyaltyService::class);

        // Un événement de la semaine dernière ne compte pas.
        $old = LoyaltyEvent::create([
            'user_id' => $user->id,
            'code' => 'lesson_completed',
            'points' => 15,
            'meta' => ['lesson_id' => 99],
        ]);
        $old->forceFill(['created_at' => now()->subWeek()])->save();

        $loyalty->award($user, 'lesson_completed', ['lesson_id' => 1]);

        $row = app(MissionService::class)->progressFor($user)->first();
        $this->assertEquals(1, $row['progress']);
        $this->assertFalse($row['completed']);
    }

    public function test_reaching_target_awards_mission_xp_once(): void
    {
        $this->makeMission();
        $user = User::factory()->create(['role' => 'tourist']);
        $loyalty = app(LoyaltyService::class);

        $loyalty->award($user, 'lesson_completed', ['lesson_id' => 1]);
        $loyalty->award($user, 'lesson_completed', ['lesson_id' => 2]);

        // 2 lessons x 15 XP + mission bonus 50 XP (déclenché automatiquement).
        $this->assertEquals(80, $loyalty->total($user));
        $this->assertDatabaseHas('loyalty_events', [
            'user_id' => $user->id,
            'code' => 'mission_completed',
            'points' => 50,
        ]);

        // Une nouvelle synchronisation ne récompense pas une deuxième fois.
        app(MissionService::class)->sync($user);
        app(MissionService::class)->sync($user);
        $this->assertEquals(
            1,
            LoyaltyEvent::where('user_id', $user->id)->where('code', 'mission_completed')->count()
        );
        $this->assertEquals(80, $loyalty->total($user));
    }

    public function test_progress_below_target_does_not_award(): void
    {
        $this->makeMission();
        $user = User::factory()->create(['role' => 'tourist']);

        app(LoyaltyService::class)->award($user, 'lesson_completed', ['lesson_id' => 1]);

        $this->assertDatabaseMissing('loyalty_events', [
            'user_id' => $user->id,
            'code' => 'mission_completed',
        ]);
    }

    public function test_inactive_mission_is_ignored(): void
    {
        $this->makeMission(['is_active' => false]);
        $user = User::factory()->create(['role' => 'tourist']);

        $this->assertTrue(app(MissionService::class)->progressFor($user)->isEmpty());
    }

    public function test_passport_displays_weekly_missions(): void
    {
        $this->makeMission();
        $user = User::factory()->create(['role' => 'tourist']);
        app(LoyaltyService::class)->award($user, 'lesson_completed', ['lesson_id' => 1]);
        app(LoyaltyService::class)->award($user, 'lesson_completed', ['lesson_id' => 2]);

        $this->actingAs($user)
            ->get(route('visitor.passport'))
            ->assertOk()
            ->assertSee('Missions de la semaine')
            ->assertSee('Apprenti polyglotte')
            ->assertSee('Terminée');
    }
}
