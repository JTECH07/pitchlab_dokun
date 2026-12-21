<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class HomeSocialTest extends TestCase
{
    use RefreshDatabase;

    public function test_community_section_shows_contact_card(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Rejoignez la communauté')
            ->assertSee('Nous écrire')
            ->assertSee('Une question, un partenariat ? Écrivez-nous');
    }

    public function test_unconfigured_networks_are_not_linked_to_generic_homepages(): void
    {
        Config::set('dokun.social_links', [
            'facebook' => '',
            'instagram' => '',
            'tiktok' => '',
            'youtube' => '',
            'whatsapp' => '',
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('https://www.facebook.com/')
            ->assertDontSee('https://www.instagram.com/')
            ->assertDontSee('https://www.tiktok.com/')
            ->assertDontSee('https://www.youtube.com/');
    }

    public function test_video_explanation_section_is_commented_out(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('id="video"', false);
    }

    public function test_configured_network_card_is_displayed(): void
    {
        Config::set('dokun.social_links.facebook', 'https://facebook.com/dokun.bj');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('https://facebook.com/dokun.bj')
            ->assertSee('Conversations et coulisses des ateliers')
            ->assertSee('rel="noopener noreferrer"', false);
    }
}
