<?php

namespace Tests\Feature;

use App\Models\GlossaryTerm;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GlossaryTest extends TestCase
{
    use RefreshDatabase;

    private function makeTerm(array $overrides = []): GlossaryTerm
    {
        return GlossaryTerm::create(array_merge([
            'local_term' => 'Kouabo',
            'language' => 'fon',
            'pronunciation' => 'kou-a-bo',
            'definition_fr' => 'Bienvenue',
            'definition_en' => 'Welcome',
            'context_fr' => 'Mot d\'accueil pour un visiteur.',
            'context_en' => 'Welcoming word for a visitor.',
            'category' => 'greeting',
            'example_fr' => 'Kouabo ! Bienvenue dans mon atelier.',
            'example_en' => 'Kouabo! Welcome to my workshop.',
            'is_active' => true,
            'sort_order' => 1,
        ], $overrides));
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    public function test_guest_can_browse_glossary(): void
    {
        $this->makeTerm();

        $this->get(route('glossary.index'))
            ->assertOk()
            ->assertSee('Kouabo')
            ->assertSee('Bienvenue')
            ->assertSee('[kou-a-bo]');
    }

    public function test_inactive_term_is_hidden_from_public(): void
    {
        $this->makeTerm(['local_term' => 'TermeVisible']);
        $this->makeTerm(['local_term' => 'TermeCache', 'is_active' => false]);

        $this->get(route('glossary.index'))
            ->assertOk()
            ->assertSee('TermeVisible')
            ->assertDontSee('TermeCache');
    }

    public function test_search_matches_definition(): void
    {
        $this->makeTerm();
        $this->makeTerm(['local_term' => 'Zɛn', 'definition_fr' => 'Canari en argile', 'sort_order' => 2, 'example_fr' => 'Un canari bien cuit.', 'example_en' => 'A well-fired clay pot.']);

        $this->get(route('glossary.index', ['q' => 'canari']))
            ->assertOk()
            ->assertSee('Zɛn')
            ->assertDontSee('Kouabo');
    }

    public function test_language_and_category_filters(): void
    {
        $this->makeTerm();
        $this->makeTerm(['local_term' => 'Xwè', 'language' => 'fon', 'category' => 'commerce', 'definition_fr' => 'Argent', 'sort_order' => 2, 'example_fr' => 'Payer au marché.', 'example_en' => 'Paying at the market.']);

        $this->get(route('glossary.index', ['category' => 'commerce']))
            ->assertOk()
            ->assertSee('Xwè')
            ->assertDontSee('Kouabo');

        $this->get(route('glossary.index', ['language' => 'gun']))
            ->assertOk()
            ->assertDontSee('Kouabo');
    }

    public function test_non_admin_cannot_access_glossary_admin(): void
    {
        $user = User::factory()->create(['role' => 'tourist']);

        $this->actingAs($user)->get(route('admin.glossary.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.glossary.create'))->assertForbidden();
    }

    public function test_admin_can_create_term(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.glossary.store'), [
                'local_term' => 'Awanu',
                'language' => 'fon',
                'pronunciation' => 'a-wa-nu',
                'definition_fr' => 'Merci',
                'definition_en' => 'Thank you',
                'context_fr' => 'Remercier.',
                'category' => 'greeting',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.glossary.index'));

        $this->assertDatabaseHas('glossary_terms', [
            'local_term' => 'Awanu',
            'language' => 'fon',
            'definition_fr' => 'Merci',
        ]);
    }

    public function test_admin_create_rejects_duplicate_term_in_same_language(): void
    {
        $this->makeTerm();

        $this->actingAs($this->admin())
            ->post(route('admin.glossary.store'), [
                'local_term' => 'Kouabo',
                'language' => 'fon',
                'definition_fr' => 'Bienvenue (doublon)',
            ])
            ->assertSessionHasErrors('local_term');

        $this->assertEquals(1, GlossaryTerm::where('local_term', 'Kouabo')->count());
    }

    public function test_admin_can_update_toggle_and_delete_term(): void
    {
        $term = $this->makeTerm();

        $this->actingAs($this->admin())
            ->put(route('admin.glossary.update', $term), [
                'local_term' => 'Kouabo',
                'language' => 'fon',
                'definition_fr' => 'Bienvenue à toutes et tous',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.glossary.index'));
        $this->assertEquals('Bienvenue à toutes et tous', $term->fresh()->definition_fr);

        $this->actingAs($this->admin())
            ->from(route('admin.glossary.index'))
            ->patch(route('admin.glossary.toggle', $term))
            ->assertRedirect(route('admin.glossary.index'));
        $this->assertFalse($term->fresh()->is_active);

        $this->actingAs($this->admin())
            ->from(route('admin.glossary.index'))
            ->delete(route('admin.glossary.destroy', $term))
            ->assertRedirect(route('admin.glossary.index'));
        $this->assertDatabaseMissing('glossary_terms', ['id' => $term->id]);
    }
}
