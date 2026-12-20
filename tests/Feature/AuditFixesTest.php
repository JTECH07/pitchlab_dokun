<?php

namespace Tests\Feature;

use App\Models\Story;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuditFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_fedapay_webhook_route_excludes_csrf_middleware(): void
    {
        $route = Route::getRoutes()->getByName('fedapay.webhook');

        $this->assertNotNull($route);
        $this->assertNotContains(PreventRequestForgery::class, $route->gatherMiddleware());
    }

    public function test_kkiapay_webhook_route_excludes_csrf_middleware(): void
    {
        $route = Route::getRoutes()->getByName('kkiapay.webhook');

        $this->assertNotNull($route);
        $this->assertNotContains(PreventRequestForgery::class, $route->gatherMiddleware());
    }

    public function test_non_numeric_artisan_id_returns_404_not_500(): void
    {
        $this->get('/artisans/abc')->assertNotFound();
    }

    public function test_home_route_serves_homepage(): void
    {
        $this->get('/')->assertOk()->assertSee('ƉƆKUN');
    }

    public function test_story_pages_have_specific_titles(): void
    {
        $story = Story::create([
            'title' => 'Le secret du canari',
            'summary' => 'De la terre a la flamme.',
            'language' => 'fr',
            'is_published' => true,
            'published_at' => now(),
        ]);
        $story->scenes()->create([
            'position' => 1,
            'narrative' => 'Recit de test.',
        ]);

        $this->get(route('stories.index'))
            ->assertOk()
            ->assertSee('<title>ƉƆKUN Stories — ƉƆKUN Stories</title>', false);

        $this->get(route('stories.show', $story))
            ->assertOk()
            ->assertSee('<title>Le secret du canari — ƉƆKUN Stories</title>', false);
    }

    public function test_events_index_has_specific_title(): void
    {
        $this->get(route('events.index'))
            ->assertOk()
            ->assertSee('<title>Événements — ƉƆKUN</title>', false);
    }
}
