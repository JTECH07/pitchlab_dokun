<?php

namespace Tests\Feature;

use App\Models\NewsPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NewsTest extends TestCase
{
    use RefreshDatabase;

    private function makePost(array $overrides = []): NewsPost
    {
        return NewsPost::create(array_merge([
            'title_fr' => 'Nouvelle actualité test',
            'title_en' => 'Test news item',
            'excerpt_fr' => 'Résumé de test.',
            'image_path' => 'images/poterie_en_action.png',
            'url' => '/moments',
            'tag' => 'Communauté',
            'published_at' => now(),
            'is_active' => true,
        ], $overrides));
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    public function test_welcome_shows_database_news(): void
    {
        $this->makePost();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Nouvelle actualité test')
            ->assertSee('Communauté');
    }

    public function test_inactive_or_future_news_are_hidden_on_welcome(): void
    {
        $this->makePost(['title_fr' => 'Actualité visible']);
        $this->makePost(['title_fr' => 'Actualité masquée', 'is_active' => false]);
        $this->makePost(['title_fr' => 'Actualité future', 'published_at' => now()->addWeek()]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Actualité visible')
            ->assertDontSee('Actualité masquée')
            ->assertDontSee('Actualité future');
    }

    public function test_news_section_hidden_when_empty(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('Actualité masquée');
        $this->assertDatabaseCount('news_posts', 0);
    }

    public function test_admin_can_create_and_toggle_news(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.news.store'), [
                'title_fr' => 'Titre admin',
                'excerpt_fr' => 'Extrait admin.',
                'tag' => 'Atelier',
                'url' => '/artisans',
                'published_at' => now()->format('Y-m-d H:i:s'),
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.news.index'));

        $this->assertDatabaseHas('news_posts', ['title_fr' => 'Titre admin']);

        $post = NewsPost::firstOrFail();
        $this->actingAs($this->admin())
            ->from(route('admin.news.index'))
            ->patch(route('admin.news.toggle', $post))
            ->assertRedirect(route('admin.news.index'));
        $this->assertFalse($post->fresh()->is_active);
    }

    public function test_non_admin_cannot_access_news_admin(): void
    {
        $user = User::factory()->create(['role' => 'tourist']);

        $this->actingAs($user)->get(route('admin.news.index'))->assertForbidden();
    }
}
