<?php

namespace Tests\Feature;

use App\Models\Artisan;
use App\Models\Category;
use App\Models\Event;
use App\Models\Experience;
use App\Models\ReservationRequest;
use App\Models\User;
use App\Services\DokunAssistantService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AssistantTest extends TestCase
{
    use RefreshDatabase;

    private function publishedExperience(array $overrides = []): Experience
    {
        $category = $overrides['category'] ?? Category::create([
            'name' => 'Poterie',
            'slug' => 'poterie-'.uniqid(),
        ]);
        unset($overrides['category']);

        $artisan = Artisan::factory()->create([
            'first_name' => 'Kofi',
            'last_name' => 'Soglo',
            'professional_name' => 'Atelier Kofi',
            'status' => 'published',
            'category_id' => $category->id,
            'address' => 'Porto-Novo, Bénin',
        ]);

        return Experience::create(array_merge([
            'artisan_id' => $artisan->id,
            'title' => 'Atelier poterie découverte',
            'summary' => 'Façonner un canari en argile avec un maître potier.',
            'duration_minutes' => 120,
            'capacity' => 4,
            'price' => 5000,
            'currency' => 'XOF',
            'is_published' => true,
        ], $overrides));
    }

    private function geminiReply(array $parts): array
    {
        return ['candidates' => [['content' => ['parts' => $parts]]]];
    }

    public function test_assistant_page_requires_auth_and_renders_for_members(): void
    {
        $this->get(route('assistant.index'))->assertRedirect(route('login'));

        $user = User::factory()->create();
        $this->actingAs($user)->get(route('assistant.index'))
            ->assertOk()
            ->assertSee('Assistant culturel ƉƆKUN');
    }

    public function test_assistant_executes_search_experiences_tool_and_persists_conversation(): void
    {
        $this->publishedExperience();
        $user = User::factory()->create();

        config(['services.gemini.api_key' => 'test-gemini-key']);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::sequence()
                ->push($this->geminiReply([[
                    'functionCall' => [
                        'name' => 'searchExperiences',
                        'args' => ['query' => 'poterie', 'max_price' => 6000],
                    ],
                ]]), 200)
                ->push($this->geminiReply([[
                    'text' => 'J\'ai trouvé l\'Atelier poterie découverte à 5 000 XOF.',
                ]]), 200),
        ]);

        $response = $this->actingAs($user)->postJson(route('features.assistant.chat'), [
            'message' => 'Je cherche une expérience poterie à moins de 6 000 FCFA',
        ]);

        $response->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('tool_calls.0', 'searchExperiences')
            ->assertJsonPath('reply', 'J\'ai trouvé l\'Atelier poterie découverte à 5 000 XOF.');

        Http::assertSent(function (ClientRequest $request) {
            $payload = $request->data();

            return isset($payload['tools'][0]['functionDeclarations'])
                && str_contains($payload['system_instruction']['parts'][0]['text'], 'information vérifiée');
        });

        Http::assertSent(function (ClientRequest $request) {
            $last = collect($request->data()['contents'])->last();
            $responsePart = $last['parts'][0]['functionResponse'] ?? null;

            return ($responsePart['name'] ?? null) === 'searchExperiences'
                && str_contains(json_encode($responsePart['response'], JSON_UNESCAPED_UNICODE), 'Atelier poterie découverte');
        });

        $this->assertDatabaseCount('ai_conversations', 2);
        $this->assertDatabaseHas('ai_conversations', [
            'user_id' => $user->id,
            'role' => 'assistant',
            'content' => 'J\'ai trouvé l\'Atelier poterie découverte à 5 000 XOF.',
        ]);
    }

    public function test_assistant_prepares_booking_draft_and_confirmation_creates_reservation(): void
    {
        $experience = $this->publishedExperience();
        $user = User::factory()->create(['name' => 'Awa Visiteur']);
        $date = now()->addDays(4)->toDateString();

        config(['services.gemini.api_key' => 'test-gemini-key']);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::sequence()
                ->push($this->geminiReply([[
                    'functionCall' => [
                        'name' => 'createReservation',
                        'args' => [
                            'experience_id' => $experience->id,
                            'requested_date' => $date,
                            'guests_count' => 2,
                            'visitor_name' => 'Awa Visiteur',
                            'visitor_phone' => '+22997000000',
                        ],
                    ],
                ]]), 200)
                ->push($this->geminiReply([[
                    'text' => 'J\'ai préparé la réservation. Confirmez-la pour l\'enregistrer.',
                ]]), 200),
        ]);

        $response = $this->actingAs($user)->postJson(route('features.assistant.chat'), [
            'message' => "Je veux réserver l'atelier poterie pour 2 demain",
        ])->assertOk();

        $token = $response->json('pending_booking.confirm_token');
        $this->assertNotEmpty($token);
        $this->assertDatabaseCount('reservation_requests', 0);

        $confirm = $this->actingAs($user)->postJson(route('features.assistant.confirm-booking'), [
            'token' => $token,
        ]);

        $confirm->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('reservation.status', 'pending');

        $reservation = ReservationRequest::firstOrFail();
        $this->assertSame($user->id, $reservation->user_id);
        $this->assertSame($experience->id, $reservation->experience_id);
        $this->assertSame('Awa Visiteur', $reservation->visitor_name);
        $this->assertSame($date, (string) $reservation->requested_date);
        $this->assertSame(2, $reservation->guests_count);
        $this->assertEquals(10000, (float) $reservation->total_amount);

        $this->actingAs($user)->postJson(route('features.assistant.confirm-booking'), [
            'token' => $token,
        ])->assertStatus(422);
    }

    public function test_availability_tool_accounts_for_existing_bookings(): void
    {
        $experience = $this->publishedExperience(['capacity' => 4]);
        $date = now()->addDays(5)->toDateString();

        ReservationRequest::create([
            'artisan_id' => $experience->artisan_id,
            'experience_id' => $experience->id,
            'visitor_name' => 'Premier Client',
            'visitor_phone' => '+22997000001',
            'requested_date' => $date,
            'guests_count' => 3,
            'status' => 'accepted',
        ]);

        $service = app(DokunAssistantService::class);

        $unavailable = $service->executeTool('checkAvailability', [
            'experience_id' => $experience->id,
            'date' => $date,
            'guests' => 2,
        ]);

        $this->assertFalse($unavailable['available']);
        $this->assertSame(1, $unavailable['remaining']);

        $available = $service->executeTool('checkAvailability', [
            'experience_id' => $experience->id,
            'date' => now()->addDays(6)->toDateString(),
            'guests' => 2,
        ]);
        $this->assertTrue($available['available']);
        $this->assertSame(4, $available['remaining']);
    }

    public function test_assistant_recommends_experiences_within_budget_and_searches_verified_knowledge(): void
    {
        $cheap = $this->publishedExperience(['title' => 'Initiation argile', 'price' => 4000]);
        $expensive = $this->publishedExperience(['title' => 'Grand atelier bronze', 'price' => 30000]);

        Event::create([
            'user_id' => User::factory()->create()->id,
            'title' => 'Festival de la Poterie',
            'description' => 'Démonstrations et vente.',
            'location_name' => 'Place des Arts',
            'city' => 'Porto-Novo',
            'start_at' => now()->addWeek(),
            'price' => 1000,
            'capacity' => 100,
            'status' => 'published',
        ]);

        DB::table('dokun_learning_words')->insert([
            'local_word' => 'Zɛn',
            'french_translation' => 'Canari en argile',
            'english_translation' => 'Clay pot',
            'language' => 'fon',
            'context' => 'craft',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $service = app(DokunAssistantService::class);

        $recommendation = $service->executeTool('recommendExperience', [
            'budget' => 10000,
            'interests' => 'poterie argile',
            'city' => 'Porto-Novo',
        ]);

        $titles = array_column($recommendation['experiences'], 'title');
        $this->assertContains($cheap->title, $titles);
        $this->assertNotContains($expensive->title, $titles);
        $this->assertSame('Festival de la Poterie', $recommendation['upcoming_events'][0]['title']);

        $knowledge = $service->executeTool('searchKnowledge', ['query' => 'poterie']);
        $this->assertNotEmpty($knowledge['artisans']);
        $this->assertSame('Festival de la Poterie', $knowledge['events'][0]['title']);

        $glossary = $service->executeTool('searchKnowledge', ['query' => 'argile']);
        $this->assertSame('Zɛn', $glossary['glossary'][0]['local_word']);
    }
}
