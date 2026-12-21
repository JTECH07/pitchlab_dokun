<?php

namespace Tests\Feature;

use App\Models\Artisan;
use App\Models\Order;
use App\Models\ReservationRequest;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class AnalyticsSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    // ─── Commissions réglables ────────────────────────────────────

    public function test_admin_can_open_settings_page(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee('Commission réservations (%)');
    }

    public function test_admin_can_update_commission_rates(): void
    {
        $this->actingAs($this->admin())
            ->put(route('admin.settings.update'), [
                'reservation_percent' => 12,
                'marketplace_percent' => 6,
                'partner_percent' => 4,
                'min_service_fee' => 1000,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('settings', ['key' => 'commission_reservation_rate', 'value' => '0.12']);
        $this->assertDatabaseHas('settings', ['key' => 'commission_marketplace_rate', 'value' => '0.06']);
        $this->assertDatabaseHas('settings', ['key' => 'min_service_fee', 'value' => '1000']);

        // Application immédiate à la configuration utilisée par les paiements.
        $this->assertEquals(0.12, (float) config('dokun.commission_reservation_rate'));
        $this->assertEquals(0.06, (float) config('dokun.commission_marketplace_rate'));
        $this->assertEquals(0.04, (float) config('dokun.commission_partner_rate'));
        $this->assertEquals(1000, (int) config('dokun.min_service_fee'));
    }

    public function test_settings_reject_percent_above_100(): void
    {
        $this->actingAs($this->admin())
            ->put(route('admin.settings.update'), [
                'reservation_percent' => 150,
                'marketplace_percent' => 5,
                'partner_percent' => 5,
                'min_service_fee' => 500,
            ])
            ->assertSessionHasErrors('reservation_percent');
    }

    public function test_non_admin_cannot_access_settings_or_analytics(): void
    {
        $user = User::factory()->create(['role' => 'tourist']);

        $this->actingAs($user)->get(route('admin.settings.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.analytics.index'))->assertForbidden();
    }

    public function test_stored_setting_overrides_config_on_apply(): void
    {
        Setting::setValue('commission_reservation_rate', '0.2');
        Setting::applyCommissionConfig();

        $this->assertEquals(0.2, (float) Config::get('dokun.commission_reservation_rate'));
    }

    // ─── Analytics ────────────────────────────────────────────────

    private function makeReservation(Artisan $artisan, array $overrides = []): ReservationRequest
    {
        $reservation = ReservationRequest::factory()->create(array_merge([
            'artisan_id' => $artisan->id,
        ], $overrides));

        return $reservation;
    }

    public function test_analytics_aggregates_paid_reservations_and_orders(): void
    {
        $artisan = Artisan::factory()->create([
            'first_name' => 'Koffi',
            'last_name' => 'Dossou',
            'status' => 'published',
        ]);

        // 2 réservations payées (frais 1 000 + 500), 1 en attente.
        $this->makeReservation($artisan, [
            'status' => 'confirmed', 'payment_status' => 'paid',
            'total_amount' => 10000, 'service_fee' => 1000, 'partner_commission' => 200,
        ]);
        $this->makeReservation($artisan, [
            'status' => 'confirmed', 'payment_status' => 'paid',
            'total_amount' => 8000, 'service_fee' => 500, 'partner_commission' => 0,
        ]);
        $this->makeReservation($artisan, [
            'status' => 'pending', 'payment_status' => 'unpaid',
            'total_amount' => 5000, 'service_fee' => 0,
        ]);

        // 1 commande marketplace payée : GMV 20 000, commission 1 000.
        Order::create([
            'reference' => 'CMD-TEST-1',
            'public_token' => 'token-test-1',
            'customer_name' => 'Cliente Test',
            'customer_email' => 'cliente@example.com',
            'customer_phone' => '+22997000000',
            'shipping_address' => 'Porto-Novo, Benin',
            'subtotal' => 20000,
            'commission_amount' => 1000,
            'artisan_total' => 19000,
            'total_amount' => 20000,
            'currency' => 'XOF',
            'status' => 'paid',
            'payment_status' => 'paid',
        ]);

        $response = $this->actingAs($this->admin())
            ->get(route('admin.analytics.index', ['days' => 30]))
            ->assertOk();

        // Commissions totales : 1 500 (réservations) + 1 000 (marketplace) = 2 500.
        $response->assertSee('2 500');
        // GMV marketplace.
        $response->assertSee('20 000');
        // Conversion : 2 payées / 3 totales = 67 %.
        $response->assertSee('67 %');
        $response->assertSee('Koffi Dossou');
    }

    public function test_analytics_period_excludes_old_reservations(): void
    {
        $artisan = Artisan::factory()->create(['status' => 'published']);

        $old = $this->makeReservation($artisan, [
            'status' => 'confirmed', 'payment_status' => 'paid',
            'total_amount' => 10000, 'service_fee' => 9000,
        ]);
        $old->forceFill(['created_at' => now()->subDays(40)])->save();

        $this->actingAs($this->admin())
            ->get(route('admin.analytics.index', ['days' => 30]))
            ->assertOk()
            ->assertDontSee('9 000');
    }
}
