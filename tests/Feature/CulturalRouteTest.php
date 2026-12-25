<?php

namespace Tests\Feature;

use App\Models\Artisan;
use App\Models\CulturalRoute;
use App\Models\Experience;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CulturalRouteTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function makeArtisan(array $attributes = []): Artisan
    {
        return Artisan::factory()->create(array_merge([
            'first_name' => 'Koffi',
            'last_name' => 'Dossou',
            'status' => 'published',
            'latitude' => 6.4920,
            'longitude' => 2.6036,
        ], $attributes));
    }

    private function makeExperience(Artisan $artisan, array $attributes = []): Experience
    {
        return Experience::create(array_merge([
            'artisan_id' => $artisan->id,
            'title' => 'Atelier poterie avec Koffi',
            'summary' => 'Modelez votre canari.',
            'duration_minutes' => 120,
            'capacity' => 6,
            'price' => 15000,
            'is_published' => true,
        ], $attributes));
    }

    private function makeRoute(array $attributes = [], array $steps = null): CulturalRoute
    {
        $route = CulturalRoute::create(array_merge([
            'title' => 'Porto-Novo en une journée',
            'summary' => 'Poterie le matin, masques l\'après-midi.',
            'is_published' => true,
            'is_featured' => false,
            'published_at' => now(),
        ], $attributes));

        $route->steps()->createMany($steps ?? [
            ['position' => 1, 'title' => 'Matin à Catchi', 'description' => 'L\'argile de la lagune.', 'duration_minutes' => 60],
            ['position' => 2, 'title' => 'Pause au marché', 'description' => 'Saveurs locales.', 'duration_minutes' => 45],
        ]);

        return $route;
    }

    // ─── Public ───────────────────────────────────────────────────

    public function test_guest_can_list_published_routes_only(): void
    {
        $this->makeRoute(['title' => 'Parcours public']);
        $this->makeRoute(['title' => 'Brouillon secret', 'is_published' => false, 'published_at' => null]);

        $this->get(route('cultural-routes.index'))
            ->assertOk()
            ->assertSee('Parcours public')
            ->assertDontSee('Brouillon secret');
    }

    public function test_guest_can_read_published_route_with_steps_and_booking_cta(): void
    {
        $artisan = $this->makeArtisan();
        $experience = $this->makeExperience($artisan);
        $route = $this->makeRoute([], [
            ['position' => 1, 'title' => 'Première étape', 'duration_minutes' => 30],
            ['position' => 2, 'experience_id' => $experience->id],
        ]);

        $this->get(route('cultural-routes.show', $route))
            ->assertOk()
            ->assertSee('Porto-Novo en une journée')
            ->assertSee('Première étape')
            ->assertSee('Atelier poterie avec Koffi')
            ->assertSee('reserver?experience_id=');
    }

    public function test_guest_gets_404_on_draft_route(): void
    {
        $route = $this->makeRoute(['is_published' => false, 'published_at' => null]);

        $this->get(route('cultural-routes.show', $route))->assertNotFound();
    }

    public function test_admin_can_preview_draft_route(): void
    {
        $route = $this->makeRoute(['is_published' => false, 'published_at' => null]);

        $this->actingAs($this->admin())
            ->get(route('cultural-routes.show', $route))
            ->assertOk()
            ->assertSee('Porto-Novo en une journée');
    }

    public function test_total_duration_and_budget_are_computed_from_steps(): void
    {
        $artisan = $this->makeArtisan();
        $experience = $this->makeExperience($artisan); // 120 min, 15 000 FCFA
        $route = $this->makeRoute(['duration_minutes' => null], [
            ['position' => 1, 'title' => 'Balade libre', 'duration_minutes' => 30],
            ['position' => 2, 'experience_id' => $experience->id], // durée héritée de l'expérience
        ]);

        $this->assertSame(150, $route->fresh()->total_duration_minutes);
        $this->assertSame(15000.0, $route->fresh()->estimated_budget);
    }

    public function test_route_duration_override_wins_over_steps_sum(): void
    {
        $artisan = $this->makeArtisan();
        $experience = $this->makeExperience($artisan);
        $route = $this->makeRoute(['duration_minutes' => 480], [
            ['position' => 1, 'experience_id' => $experience->id],
        ]);

        $this->assertSame(480, $route->fresh()->total_duration_minutes);
    }

    public function test_step_coordinates_fall_back_to_linked_artisan(): void
    {
        $artisan = $this->makeArtisan();
        $experience = $this->makeExperience($artisan);
        $route = $this->makeRoute([], [
            ['position' => 1, 'experience_id' => $experience->id],
            ['position' => 2, 'title' => 'Point libre', 'latitude' => 6.5, 'longitude' => 2.61],
            ['position' => 3, 'title' => 'Sans coordonnées'],
        ]);

        $steps = $route->fresh()->steps;
        $this->assertSame([6.492, 2.6036], $steps[0]->coordinates);
        $this->assertSame([6.5, 2.61], $steps[1]->coordinates);
        $this->assertNull($steps[2]->coordinates);
    }

    // ─── Admin ────────────────────────────────────────────────────

    public function test_non_admin_cannot_access_route_admin(): void
    {
        $user = User::factory()->create(['role' => 'tourist']);

        $this->actingAs($user)->get(route('admin.cultural-routes.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.cultural-routes.create'))->assertForbidden();
    }

    public function test_admin_can_create_published_route_with_steps(): void
    {
        $artisan = $this->makeArtisan();
        $experience = $this->makeExperience($artisan);

        $this->actingAs($this->admin())
            ->post(route('admin.cultural-routes.store'), [
                'title' => 'Nouveau parcours',
                'summary' => 'Résumé de test',
                'is_published' => '1',
                'steps' => [
                    ['title' => 'Départ', 'duration_minutes' => 30],
                    ['experience_id' => $experience->id],
                    ['title' => '', 'description' => '', 'experience_id' => '', 'artisan_id' => '', 'duration_minutes' => '', 'address' => '', 'latitude' => '', 'longitude' => ''],
                ],
            ])
            ->assertRedirect(route('admin.cultural-routes.index'));

        $this->assertDatabaseHas('cultural_routes', ['title' => 'Nouveau parcours', 'is_published' => true]);
        $route = CulturalRoute::where('title', 'Nouveau parcours')->firstOrFail();
        $this->assertNotNull($route->published_at);
        $this->assertDatabaseHas('cultural_route_steps', ['cultural_route_id' => $route->id, 'position' => 1, 'title' => 'Départ']);
        $this->assertDatabaseHas('cultural_route_steps', ['cultural_route_id' => $route->id, 'position' => 2, 'experience_id' => $experience->id]);
        $this->assertSame(2, $route->steps()->count(), 'La ligne entièrement vide doit être ignorée.');
    }

    public function test_admin_create_rejects_route_without_any_complete_step(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.cultural-routes.store'), [
                'title' => 'Parcours invalide',
                'steps' => [
                    ['title' => '', 'description' => 'Sans titre ni lien'],
                ],
            ])
            ->assertSessionHasErrors('steps.0.title');

        $this->assertDatabaseMissing('cultural_routes', ['title' => 'Parcours invalide']);
    }

    public function test_admin_can_update_route_and_replace_steps(): void
    {
        $route = $this->makeRoute(['title' => 'Ancien titre', 'is_published' => false, 'published_at' => null]);

        $this->actingAs($this->admin())
            ->put(route('admin.cultural-routes.update', $route), [
                'title' => 'Titre mis à jour',
                'steps' => [
                    ['title' => 'Nouvelle étape', 'duration_minutes' => 90],
                ],
            ])
            ->assertRedirect(route('admin.cultural-routes.index'));

        $route->refresh();
        $this->assertEquals('Titre mis à jour', $route->title);
        $this->assertSame(1, $route->steps()->count());
        $this->assertDatabaseHas('cultural_route_steps', ['cultural_route_id' => $route->id, 'title' => 'Nouvelle étape']);
    }

    public function test_admin_can_toggle_publication(): void
    {
        $route = $this->makeRoute(['is_published' => false, 'published_at' => null]);

        $this->actingAs($this->admin())
            ->patch(route('admin.cultural-routes.publish', $route))
            ->assertRedirect();

        $route->refresh();
        $this->assertTrue($route->is_published);
        $this->assertNotNull($route->published_at);

        $this->actingAs($this->admin())
            ->patch(route('admin.cultural-routes.publish', $route))
            ->assertRedirect();

        $this->assertFalse($route->fresh()->is_published);
    }

    public function test_admin_can_delete_route_and_its_steps(): void
    {
        $route = $this->makeRoute();

        $this->actingAs($this->admin())
            ->from(route('admin.cultural-routes.index'))
            ->delete(route('admin.cultural-routes.destroy', $route))
            ->assertRedirect(route('admin.cultural-routes.index'));

        $this->assertDatabaseMissing('cultural_routes', ['id' => $route->id]);
        $this->assertDatabaseMissing('cultural_route_steps', ['cultural_route_id' => $route->id]);
    }
}
