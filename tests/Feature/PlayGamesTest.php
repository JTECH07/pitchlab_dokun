<?php

namespace Tests\Feature;

use App\Models\Artisan;
use App\Models\Category;
use App\Models\Product;
use App\Models\Story;
use App\Models\User;
use App\Services\LoyaltyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlayGamesTest extends TestCase
{
    use RefreshDatabase;

    private function makeStory(): Story
    {
        $story = Story::create([
            'title' => 'Le secret du canari',
            'summary' => 'De la terre a la flamme.',
            'language' => 'fr',
            'is_published' => true,
            'published_at' => now(),
        ]);

        $story->scenes()->createMany([
            [
                'position' => 1,
                'title' => 'L argile de la lagune',
                'narrative' => 'Scene un.',
                'quiz_question' => 'Que cherche Koffi au bord de la lagune ?',
                'quiz_options' => ['L argile', 'Le bois', 'Le sable'],
                'quiz_answer' => 'L argile',
            ],
            [
                'position' => 2,
                'title' => 'La danse des colombins',
                'narrative' => 'Scene deux.',
            ],
            [
                'position' => 3,
                'title' => 'Le feu qui revele',
                'narrative' => 'Scene trois.',
            ],
        ]);

        return $story;
    }

    private function makeProducts(int $count = 3): Product
    {
        $artisan = Artisan::factory()->create(['status' => 'published']);

        return Product::create([
            'artisan_id' => $artisan->id,
            'name' => 'Canari en terre cuite',
            'description' => 'Poterie artisanale',
            'price' => 8000,
            'stock' => 5,
            'is_available' => true,
        ]);
    }

    public function test_object_mode_page_loads_and_correct_answer_awards(): void
    {
        $target = $this->makeProducts();
        $other = Product::create([
            'artisan_id' => $target->artisan_id,
            'name' => 'Pagne tisse Kanvo',
            'description' => 'Tissage',
            'price' => 15000,
            'stock' => 3,
            'is_available' => true,
        ]);
        Product::create([
            'artisan_id' => $target->artisan_id,
            'name' => 'Masque Gelede',
            'description' => 'Sculpture',
            'price' => 25000,
            'stock' => 2,
            'is_available' => true,
        ]);

        $this->get(route('play.index', ['mode' => 'object']))
            ->assertOk()
            ->assertSee('Canari en terre cuite')
            ->assertSee('Pagne tisse Kanvo');

        $user = User::factory()->create(['role' => 'tourist']);
        $this->actingAs($user)
            ->post(route('play.object'), [
                'target_type' => 'product',
                'target_id' => $target->id,
                'answer_id' => $target->id,
            ])
            ->assertRedirect(route('play.index', ['mode' => 'object']));

        $this->assertDatabaseHas('loyalty_events', [
            'user_id' => $user->id,
            'code' => 'play_win',
            'points' => 15,
        ]);

        $otherUser = User::factory()->create(['role' => 'tourist']);
        $this->actingAs($otherUser)
            ->post(route('play.object'), [
                'target_type' => 'product',
                'target_id' => $target->id,
                'answer_id' => $other->id,
            ]);
        $this->assertDatabaseMissing('loyalty_events', [
            'user_id' => $otherUser->id,
            'code' => 'play_win',
        ]);
    }

    public function test_order_mode_correct_sequence_awards_and_wrong_does_not(): void
    {
        $story = $this->makeStory();
        $ids = $story->scenes->pluck('id')->all();

        $this->get(route('play.index', ['mode' => 'order']))
            ->assertOk()
            ->assertSee('Le secret du canari')
            ->assertSee('L argile de la lagune');

        $user = User::factory()->create(['role' => 'tourist']);
        $this->actingAs($user)
            ->post(route('play.order'), [
                'story_id' => $story->id,
                'order' => implode(',', $ids),
            ])
            ->assertRedirect(route('play.index', ['mode' => 'order']));

        $this->assertDatabaseHas('loyalty_events', [
            'user_id' => $user->id,
            'code' => 'play_win',
        ]);

        $otherUser = User::factory()->create(['role' => 'tourist']);
        $this->actingAs($otherUser)
            ->post(route('play.order'), [
                'story_id' => $story->id,
                'order' => implode(',', array_reverse($ids)),
            ]);
        $this->assertDatabaseMissing('loyalty_events', [
            'user_id' => $otherUser->id,
            'code' => 'play_win',
        ]);
    }

    public function test_quiz_mode_correct_answer_awards_and_wrong_does_not(): void
    {
        $story = $this->makeStory();
        $scene = $story->scenes->first();

        $this->get(route('play.index', ['mode' => 'quiz']))
            ->assertOk()
            ->assertSee('Que cherche Koffi au bord de la lagune ?');

        $user = User::factory()->create(['role' => 'tourist']);
        $this->actingAs($user)
            ->post(route('play.quiz'), [
                'scene_id' => $scene->id,
                'answer' => 'L argile',
            ])
            ->assertRedirect(route('play.index', ['mode' => 'quiz']));

        $this->assertDatabaseHas('loyalty_events', [
            'user_id' => $user->id,
            'code' => 'play_win',
        ]);

        $otherUser = User::factory()->create(['role' => 'tourist']);
        $this->actingAs($otherUser)
            ->post(route('play.quiz'), [
                'scene_id' => $scene->id,
                'answer' => 'Le bois',
            ]);
        $this->assertDatabaseMissing('loyalty_events', [
            'user_id' => $otherUser->id,
            'code' => 'play_win',
        ]);
    }

    public function test_daily_win_cap_is_shared_across_modes(): void
    {
        $story = $this->makeStory();
        $scene = $story->scenes->first();
        $user = User::factory()->create(['role' => 'tourist']);

        // 5 victoires deja recompensées aujourd'hui (tous modes confondus).
        for ($i = 0; $i < 5; $i++) {
            app(LoyaltyService::class)->award($user, 'play_win');
        }

        $this->actingAs($user)
            ->post(route('play.quiz'), [
                'scene_id' => $scene->id,
                'answer' => 'L argile',
            ])
            ->assertRedirect(route('play.index', ['mode' => 'quiz']))
            ->assertSessionHas('success', 'Bonne réponse !');

        $this->assertEquals(
            5,
            \App\Models\LoyaltyEvent::where('user_id', $user->id)->where('code', 'play_win')->count()
        );
    }

    public function test_guest_can_play_without_xp(): void
    {
        $story = $this->makeStory();
        $scene = $story->scenes->first();

        $this->post(route('play.quiz'), [
            'scene_id' => $scene->id,
            'answer' => 'L argile',
        ])->assertRedirect(route('play.index', ['mode' => 'quiz']));

        $this->assertDatabaseCount('loyalty_events', 0);
    }
}
