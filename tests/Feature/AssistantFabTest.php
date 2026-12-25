<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssistantFabTest extends TestCase
{
    use RefreshDatabase;

    public function test_floating_assistant_button_is_visible_on_home(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('fixed bottom-5 right-5', false)
            ->assertSee('Assistant ƉƆKUN');
    }

    public function test_floating_assistant_button_is_hidden_on_assistant_page(): void
    {
        $user = User::factory()->create(['role' => 'tourist']);

        $this->actingAs($user)
            ->get(route('assistant.index'))
            ->assertOk()
            ->assertDontSee('fixed bottom-5 right-5', false);
    }
}
