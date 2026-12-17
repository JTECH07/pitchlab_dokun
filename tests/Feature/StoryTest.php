<?php

namespace Tests\Feature;

use App\Models\Artisan;
use App\Models\Category;
use App\Models\Experience;
use App\Models\SavoirFaire;
use App\Models\Story;
use App\Models\User;
use App\Services\LoyaltyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StoryTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function makeArtisan(): Artisan
    {
        return Artisan::factory()->create([
            'first_name' => 'Koffi',
            'last_name' => 'Dossou',
            'status' => 'published',
        ]);
    }

    private function makeSavoirFaire(): SavoirFaire
    {
        $category = Category::create(['name' => 'Poterie', 'slug' => 'poterie']);

        return SavoirFaire::create([
            'name' => 'Poterie terre cuite',
            'slug' => 'poterie-terre-cuite',
            'description' => 'Argile cuite',
            'category_id' => $category->id,
        ]);
    }

    private function makeStory(array $attributes = [], array $scenes = null): Story
    {
        $story = Story::create(array_merge([
            'title' => 'Le secret du canari',
            'summary' => 'De la terre a la flamme.',
            'language' => 'fr',
            'is_published' => true,
            'is_featured' => false,
            'published_at' => now(),
        ], $attributes));

        $story->scenes()->createMany($scenes ?? [
            [
                'position' => 1,
                'title' => 'L argile de la lagune',
                'narrative' => 'Koffi part chercher largile au bord de la lagune.',
                'local_word' => 'Ayikun',
                'local_translation' => 'L argile',
                'quiz_question' => 'Que cherche Koffi ?',
                'quiz_options' => ['L argile', 'Le bois'],
                'quiz_answer' => 'L argile',
            ],
            [
                'position' => 2,
                'title' => 'Le feu',
                'narrative' => 'Le feu transforme la terre en ceramique.',
                'local_word' => 'Ina',
                'local_translation' => 'Le feu',
                'quiz_question' => 'Que transforme le feu ?',
                'quiz_options' => ['La terre', 'Le sable'],
                'quiz_answer' => 'La terre',
            ],
        ]);

        return $story;
    }

    // ─── Public ───────────────────────────────────────────────────

    public function test_guest_can_list_published_stories_only(): void
    {
        $this->makeStory(['title' => 'Histoire publique']);
        $this->makeStory(['title' => 'Brouillon secret', 'is_published' => false, 'published_at' => null]);

        $this->get(route('stories.index'))
            ->assertOk()
            ->assertSee('Histoire publique')
            ->assertDontSee('Brouillon secret');
    }

    public function test_guest_can_read_published_story(): void
    {
        $story = $this->makeStory();

        $this->get(route('stories.show', $story))
            ->assertOk()
            ->assertSee('Le secret du canari')
            ->assertSee('Koffi part chercher')
            ->assertSee('Ayikun')
            ->assertSee('Que cherche Koffi');
    }

    public function test_guest_gets_404_on_draft_story(): void
    {
        $story = $this->makeStory(['is_published' => false, 'published_at' => null]);

        $this->get(route('stories.show', $story))->assertNotFound();
    }

    public function test_admin_can_preview_draft_story(): void
    {
        $story = $this->makeStory(['is_published' => false, 'published_at' => null]);

        $this->actingAs($this->admin())
            ->get(route('stories.show', $story))
            ->assertOk()
            ->assertSee('Le secret du canari');
    }

    public function test_story_show_offers_artisan_experiences_cta(): void
    {
        $artisan = $this->makeArtisan();
        $story = $this->makeStory(['artisan_id' => $artisan->id]);
        Experience::create([
            'artisan_id' => $artisan->id,
            'title' => 'Atelier poterie avec Koffi',
            'summary' => 'Modelez votre canari.',
            'duration_minutes' => 120,
            'capacity' => 6,
            'price' => 15000,
            'is_published' => true,
        ]);

        $this->get(route('stories.show', $story))
            ->assertOk()
            ->assertSee('Atelier poterie avec Koffi')
            ->assertSee('reserver?experience_id=');
    }

    // ─── Completion & fidélité ────────────────────────────────────

    public function test_guest_complete_redirects_to_login(): void
    {
        $story = $this->makeStory();

        $this->post(route('stories.complete', $story))->assertRedirect(route('login'));
        $this->assertDatabaseMissing('story_progress', ['story_id' => $story->id]);
    }

    public function test_authenticated_complete_awards_points_once(): void
    {
        $story = $this->makeStory();
        $user = User::factory()->create(['role' => 'tourist']);

        $this->actingAs($user)
            ->postJson(route('stories.complete', $story))
            ->assertOk()
            ->assertJson(['completed' => true, 'points' => 30]);

        $this->actingAs($user)
            ->postJson(route('stories.complete', $story))
            ->assertOk()
            ->assertJson(['completed' => true, 'points' => 0]);

        $this->assertEquals(30, app(LoyaltyService::class)->total($user));
        $this->assertDatabaseCount('story_progress', 1);
        $this->assertDatabaseHas('loyalty_events', [
            'user_id' => $user->id,
            'code' => 'story_completed',
        ]);
        $this->assertDatabaseCount('loyalty_events', 1);
    }

    public function test_complete_on_draft_story_returns_404(): void
    {
        $story = $this->makeStory(['is_published' => false, 'published_at' => null]);
        $user = User::factory()->create(['role' => 'tourist']);

        $this->actingAs($user)
            ->post(route('stories.complete', $story))
            ->assertNotFound();
    }

    public function test_passport_labels_completed_stories(): void
    {
        $user = User::factory()->create(['role' => 'tourist']);
        app(LoyaltyService::class)->award($user, 'story_completed', ['story_id' => 1]);

        $this->actingAs($user)
            ->get(route('visitor.passport'))
            ->assertOk()
            ->assertSee('Histoire terminée');
    }

    // ─── Admin ────────────────────────────────────────────────────

    public function test_non_admin_cannot_access_story_admin(): void
    {
        $user = User::factory()->create(['role' => 'tourist']);

        $this->actingAs($user)->get(route('admin.stories.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.stories.create'))->assertForbidden();
    }

    public function test_admin_can_list_stories(): void
    {
        $this->makeStory(['title' => 'Histoire admin liste']);

        $this->actingAs($this->admin())
            ->get(route('admin.stories.index'))
            ->assertOk()
            ->assertSee('Histoire admin liste');
    }

    public function test_admin_can_open_create_form(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.stories.create'))
            ->assertOk()
            ->assertSee('Narration')
            ->assertSee('Question du mini-quiz');
    }

    public function test_admin_can_create_published_story_with_scenes(): void
    {
        $artisan = $this->makeArtisan();
        $savoirFaire = $this->makeSavoirFaire();

        $this->actingAs($this->admin())
            ->post(route('admin.stories.store'), [
                'title' => 'Nouvelle histoire',
                'summary' => 'Resume de test',
                'artisan_id' => $artisan->id,
                'savoir_faire_id' => $savoirFaire->id,
                'language' => 'fr',
                'is_published' => '1',
                'scenes' => [
                    [
                        'title' => 'Scene un',
                        'narrative' => 'Recit de la premiere scene.',
                        'local_word' => 'Ayikun',
                        'local_translation' => 'Argile',
                        'quiz_question' => 'Question ?',
                        'quiz_options' => "Option A\nOption B",
                        'quiz_answer' => 'Option A',
                    ],
                    [
                        'narrative' => 'Recit de la deuxieme scene.',
                    ],
                ],
            ])
            ->assertRedirect(route('admin.stories.index'));

        $this->assertDatabaseHas('stories', ['title' => 'Nouvelle histoire', 'is_published' => true]);
        $story = Story::where('title', 'Nouvelle histoire')->firstOrFail();
        $this->assertNotNull($story->published_at);
        $this->assertDatabaseHas('story_scenes', ['story_id' => $story->id, 'position' => 1, 'narrative' => 'Recit de la premiere scene.']);
        $this->assertDatabaseHas('story_scenes', ['story_id' => $story->id, 'position' => 2]);
        $this->assertEquals(['Option A', 'Option B'], $story->scenes->first()->quiz_options);
    }

    public function test_admin_create_rejects_quiz_answer_outside_options(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.stories.store'), [
                'title' => 'Histoire invalide',
                'scenes' => [
                    [
                        'narrative' => 'Recit.',
                        'quiz_question' => 'Question ?',
                        'quiz_options' => "Option A\nOption B",
                        'quiz_answer' => 'Option C',
                    ],
                ],
            ])
            ->assertSessionHasErrors('scenes.0.quiz_answer');

        $this->assertDatabaseMissing('stories', ['title' => 'Histoire invalide']);
    }

    public function test_admin_can_update_story_and_scenes(): void
    {
        $story = $this->makeStory(['title' => 'Ancien titre', 'is_published' => false, 'published_at' => null]);

        $this->actingAs($this->admin())
            ->put(route('admin.stories.update', $story), [
                'title' => 'Titre mis a jour',
                'scenes' => [
                    [
                        'title' => 'Nouvelle scene',
                        'narrative' => 'Nouveau recit.',
                    ],
                ],
            ])
            ->assertRedirect(route('admin.stories.index'));

        $story->refresh();
        $this->assertEquals('Titre mis a jour', $story->title);
        $this->assertEquals(1, $story->scenes()->count());
        $this->assertDatabaseHas('story_scenes', ['story_id' => $story->id, 'narrative' => 'Nouveau recit.']);
    }

    public function test_admin_can_toggle_publication(): void
    {
        $story = $this->makeStory(['is_published' => false, 'published_at' => null]);

        $this->actingAs($this->admin())
            ->patch(route('admin.stories.publish', $story))
            ->assertRedirect();

        $story->refresh();
        $this->assertTrue($story->is_published);
        $this->assertNotNull($story->published_at);

        $this->actingAs($this->admin())
            ->patch(route('admin.stories.publish', $story))
            ->assertRedirect();

        $this->assertFalse($story->fresh()->is_published);
    }

    public function test_admin_can_delete_story(): void
    {
        $story = $this->makeStory();

        $this->actingAs($this->admin())
            ->from(route('admin.stories.index'))
            ->delete(route('admin.stories.destroy', $story))
            ->assertRedirect(route('admin.stories.index'));

        $this->assertDatabaseMissing('stories', ['id' => $story->id]);
        $this->assertDatabaseMissing('story_scenes', ['story_id' => $story->id]);
    }

    public function test_admin_can_upload_cover_scene_image_and_audio(): void
    {
        $disk = (string) config('dokun.media_disk', 'public');
        Storage::fake($disk);

        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8Xw8AAwMCAO+ip1sAAAAASUVORK5CYII=');

        $this->actingAs($this->admin())
            ->post(route('admin.stories.store'), [
                'title' => 'Histoire avec medias',
                'is_published' => '1',
                'cover' => UploadedFile::fake()->createWithContent('cover.png', $png)->mimeType('image/png'),
                'scenes' => [
                    [
                        'narrative' => 'Recit avec medias.',
                        'image' => UploadedFile::fake()->createWithContent('scene.png', $png)->mimeType('image/png'),
                        'audio' => UploadedFile::fake()->createWithContent('scene.mp3', str_repeat('a', 1000))->mimeType('audio/mpeg'),
                    ],
                ],
            ])
            ->assertRedirect(route('admin.stories.index'));

        $story = Story::where('title', 'Histoire avec medias')->firstOrFail();
        $this->assertNotNull($story->cover_image_path);
        Storage::disk($disk)->assertExists($story->cover_image_path);

        $scene = $story->scenes()->firstOrFail();
        $this->assertStringStartsWith('stories/scenes/', $scene->image_path);
        $this->assertStringStartsWith('stories/audio/', $scene->audio_path);
        Storage::disk($disk)->assertExists($scene->image_path);
        Storage::disk($disk)->assertExists($scene->audio_path);
    }
}
