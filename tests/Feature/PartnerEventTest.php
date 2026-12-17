<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\PartnerProfile;
use App\Models\PartnerReferralVisit;
use App\Models\ReservationRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PartnerEventTest extends TestCase
{
    use RefreshDatabase;

    private function partner(string $code = 'PARTNER1'): array
    {
        $user = User::factory()->create(['role' => 'partner']);
        $profile = PartnerProfile::create([
            'user_id' => $user->id,
            'type' => 'hotel',
            'organization_name' => 'Hôtel du Lac',
            'phone' => '+22997000000',
            'city' => 'Porto-Novo',
            'referral_code' => $code,
            'commission_rate' => 0.05,
            'is_active' => true,
        ]);

        return [$user, $profile];
    }

    private function makeEvent(array $overrides = []): Event
    {
        $organizer = $overrides['organizer'] ?? User::factory()->create(['role' => 'partner']);
        unset($overrides['organizer']);

        return Event::create(array_merge([
            'user_id' => $organizer->id,
            'title' => 'Festival des Masques',
            'description' => 'Une journée de découverte culturelle.',
            'category' => 'Festival',
            'location_name' => 'Place des Arts',
            'city' => 'Porto-Novo',
            'start_at' => now()->addWeek(),
            'end_at' => now()->addWeek()->addHours(4),
            'price' => 2000,
            'capacity' => 50,
            'status' => 'published',
            'is_featured' => false,
        ], $overrides));
    }

    public function test_partner_is_redirected_to_partner_dashboard_and_profile_is_created(): void
    {
        $user = User::factory()->create(['role' => 'partner', 'name' => 'Hôtel Test']);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertRedirect(route('partner.dashboard'));

        $this->actingAs($user)->get(route('partner.dashboard'))
            ->assertOk()
            ->assertSee('Tableau de bord')
            ->assertSee('Hôtel Test');

        $this->assertDatabaseHas('partner_profiles', [
            'user_id' => $user->id,
            'type' => 'partner',
        ]);
    }

    public function test_partner_dashboard_shows_referral_stats_and_commissions(): void
    {
        [$user, $profile] = $this->partner('HOTEL2026');

        PartnerReferralVisit::create(['partner_id' => $profile->id, 'path' => '/experiences']);
        PartnerReferralVisit::create(['partner_id' => $profile->id, 'path' => '/experiences']);
        PartnerReferralVisit::create(['partner_id' => $profile->id, 'path' => '/artisans']);
        PartnerReferralVisit::create(['partner_id' => $profile->id, 'path' => '/']);

        ReservationRequest::create([
            'artisan_id' => \App\Models\Artisan::factory()->create()->id,
            'partner_id' => $profile->id,
            'referral_code' => 'HOTEL2026',
            'visitor_name' => 'Client Payé',
            'visitor_phone' => '+22997000000',
            'requested_date' => now()->addDays(5)->toDateString(),
            'guests_count' => 2,
            'experience_type' => 'Visite libre',
            'total_amount' => 20000,
            'service_fee' => 2000,
            'partner_commission' => 1000,
            'currency' => 'XOF',
            'payment_status' => 'paid',
            'status' => 'completed',
        ]);

        ReservationRequest::create([
            'artisan_id' => \App\Models\Artisan::factory()->create()->id,
            'partner_id' => $profile->id,
            'referral_code' => 'HOTEL2026',
            'visitor_name' => 'Client En Attente',
            'visitor_phone' => '+22997000001',
            'requested_date' => now()->addDays(6)->toDateString(),
            'guests_count' => 1,
            'experience_type' => 'Visite libre',
            'total_amount' => 10000,
            'service_fee' => 1000,
            'partner_commission' => 500,
            'currency' => 'XOF',
            'payment_status' => 'pending',
            'status' => 'pending',
        ]);

        $this->actingAs($user)->get(route('partner.dashboard'))
            ->assertOk()
            ->assertSee('HOTEL2026')
            ->assertSee('1 000')
            ->assertSee('Client Payé')
            ->assertSee('25,0');
    }

    public function test_referral_link_records_visit_once_and_stores_session(): void
    {
        [$user, $profile] = $this->partner('REF12345');

        $this->get(route('home', ['ref' => strtolower($profile->referral_code)]))
            ->assertOk()
            ->assertSessionHas('partner_ref_id', $profile->id);

        $this->assertSame(1, PartnerReferralVisit::where('partner_id', $profile->id)->count());

        $this->get(route('home', ['ref' => $profile->referral_code]))->assertOk();
        $this->assertSame(1, PartnerReferralVisit::where('partner_id', $profile->id)->count());
    }

    public function test_partner_can_manage_own_events_and_cannot_edit_others(): void
    {
        [$user] = $this->partner();
        $otherEvent = $this->makeEvent();

        $this->actingAs($user)->get(route('partner.events.index'))->assertOk();

        $this->actingAs($user)->post(route('partner.events.store'), [
            'title' => 'Exposition de masques',
            'description' => 'Découverte des masques Gèlèdè.',
            'category' => 'Exposition',
            'location_name' => 'Musée Honmé',
            'city' => 'Porto-Novo',
            'start_at' => now()->addDays(10)->format('Y-m-d\TH:i'),
            'end_at' => now()->addDays(10)->addHours(3)->format('Y-m-d\TH:i'),
            'price' => 1500,
            'capacity' => 80,
        ])->assertRedirect(route('partner.events.index'));

        $event = Event::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('pending', $event->status);
        $this->assertNotEmpty($event->slug);

        $this->actingAs($user)->put(route('partner.events.update', $event), [
            'title' => 'Exposition de masques (mise à jour)',
            'description' => 'Description mise à jour.',
            'category' => 'Exposition',
            'location_name' => 'Musée Honmé',
            'city' => 'Porto-Novo',
            'start_at' => now()->addDays(10)->format('Y-m-d\TH:i'),
            'end_at' => now()->addDays(10)->addHours(3)->format('Y-m-d\TH:i'),
            'price' => 1500,
            'capacity' => 80,
        ])->assertRedirect(route('partner.events.index'));

        $this->assertSame('Exposition de masques (mise à jour)', $event->fresh()->title);

        $this->actingAs($user)->get(route('partner.events.edit', $otherEvent))->assertForbidden();
        $this->actingAs($user)->put(route('partner.events.update', $otherEvent), [
            'title' => 'Hack', 'description' => 'x', 'location_name' => 'x', 'city' => 'x',
            'start_at' => now()->addDay()->format('Y-m-d\TH:i'),
        ])->assertForbidden();
        $this->actingAs($user)->delete(route('partner.events.destroy', $otherEvent))->assertForbidden();

        $this->actingAs($user)->delete(route('partner.events.destroy', $event))
            ->assertRedirect();
        $this->assertDatabaseMissing('events', ['id' => $event->id]);
    }

    public function test_public_events_only_show_published_and_registration_respects_capacity(): void
    {
        $published = $this->makeEvent(['title' => 'Événement Publié', 'capacity' => 2]);
        $pending = $this->makeEvent(['title' => 'Événement Brouillon', 'status' => 'pending']);

        $this->get(route('events.index'))
            ->assertOk()
            ->assertSee('Événement Publié')
            ->assertDontSee('Événement Brouillon');

        $this->get(route('events.show', $pending))->assertNotFound();

        $this->get(route('events.show', $published))->assertOk()->assertSee('Événement Publié');

        $this->post(route('events.register', $published), [
            'name' => 'Awa Soglo',
            'email' => 'awa@example.test',
            'phone' => '+22997000000',
            'quantity' => 2,
        ])->assertRedirect(route('events.show', $published));

        $this->assertSame(2, EventRegistration::where('event_id', $published->id)->sum('quantity'));

        $this->post(route('events.register', $published), [
            'name' => 'Autre Personne',
            'email' => 'autre@example.test',
            'phone' => '+22997000001',
            'quantity' => 1,
        ])->assertSessionHasErrors('quantity');

        $this->assertSame(1, EventRegistration::where('event_id', $published->id)->count());
    }

    public function test_admin_can_moderate_events(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $event = $this->makeEvent(['status' => 'pending', 'title' => 'À modérer']);

        $this->actingAs($admin)->get(route('admin.events.index'))
            ->assertOk()
            ->assertSee('À modérer');

        $this->actingAs($admin)->patch(route('admin.events.status', $event), ['status' => 'published'])
            ->assertRedirect();
        $this->assertSame('published', $event->fresh()->status);

        $this->actingAs($admin)->patch(route('admin.events.featured', $event))->assertRedirect();
        $this->assertTrue($event->fresh()->is_featured);

        $this->actingAs($admin)->delete(route('admin.events.destroy', $event))->assertRedirect();
        $this->assertDatabaseMissing('events', ['id' => $event->id]);
    }
}
