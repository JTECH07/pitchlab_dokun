<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\SavoirFaire;
use App\Models\User;
use App\Models\WelcomeClick;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WelcomeImprovementsTest extends TestCase
{
    use RefreshDatabase;

    public function test_welcome_has_open_graph_tags_and_skip_link(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('property="og:title"', false)
            ->assertSee('property="og:image"', false)
            ->assertSee('name="twitter:card"', false)
            ->assertSee('href="#contenu"', false)
            ->assertSee('prefers-reduced-motion', false)
            ->assertDontSee('id="slider-toggle"', false)
            ->assertDontSee('markerClusterGroup', false);
    }

    public function test_testimonials_section_hidden_without_published_reviews(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('Les premiers témoignages arrivent bientôt');
    }

    public function test_admin_can_toggle_featured_savoir_faire(): void
    {
        $category = Category::create(['name' => 'Poterie', 'slug' => 'poterie-cat']);
        $sf = SavoirFaire::create([
            'name' => 'Poterie terre cuite',
            'slug' => 'poterie-terre-cuite',
            'description' => 'Argile cuite',
            'category_id' => $category->id,
        ]);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->from(route('admin.savoir-faires.index'))
            ->patch(route('admin.savoir-faires.featured', $sf))
            ->assertRedirect(route('admin.savoir-faires.index'));

        $this->assertTrue($sf->fresh()->is_featured);
    }

    public function test_navbar_dropdowns_are_accessible_and_active_state_follows_url(): void
    {
        $this->get(route('marketplace.index'))
            ->assertOk()
            ->assertSee(':aria-expanded="open.toString()"', false)
            ->assertSee('is-active', false);
    }

    public function test_welcome_click_tracking_stores_valid_target(): void
    {
        $this->postJson(route('welcome.click'), ['target' => 'hero-1'])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertDatabaseHas('welcome_clicks', ['target' => 'hero-1']);
        $this->assertEquals(1, WelcomeClick::count());
    }

    public function test_welcome_click_tracking_rejects_invalid_target(): void
    {
        $response = $this->postJson(route('welcome.click'), ['target' => 'Bad Target!']);
        $this->assertEquals(422, $response->getStatusCode(), $response->getContent());

        $this->assertDatabaseCount('welcome_clicks', 0);
    }
}
