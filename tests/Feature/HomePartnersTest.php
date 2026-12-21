<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePartnersTest extends TestCase
{
    use RefreshDatabase;

    public function test_welcome_shows_partners_split_layout(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Nos partenaires')
            ->assertSee('Institutions culturelles')
            ->assertSee('Offices de tourisme')
            ->assertSee('Devenir partenaire');
    }

    public function test_partner_cards_have_accessible_labels_and_hover_reveal(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('aria-label="Institutions culturelles"', false)
            ->assertSee('md:group-hover:opacity-100', false)
            ->assertSee('md:group-focus-within:opacity-100', false);
    }
}
