<?php

namespace App\Services;

use App\Models\Artisan;
use App\Models\Event;
use App\Models\Experience;
use App\Models\GlossaryTerm;
use App\Models\LearnProgress;
use App\Models\LoyaltyEvent;
use App\Models\Moment;
use App\Models\Order;
use App\Models\Quartier;
use App\Models\ReservationRequest;
use App\Models\Story;
use App\Models\StoryProgress;
use App\Models\User;
use App\Models\WelcomeClick;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Pilotage ƉƆKUN : indicateurs d'activité, de conversion et d'impact
 * territorial, calculés sur les données métier (pas de tracking tiers).
 */
class AnalyticsService
{
    public function overview(int $days = 30): array
    {
        $start = now()->subDays($days - 1)->startOfDay();
        $end = now()->endOfDay();

        $reservations = ReservationRequest::whereBetween('created_at', [$start, $end]);
        $paidReservations = (clone $reservations)->where('payment_status', 'paid');
        $orders = Order::whereBetween('created_at', [$start, $end]);
        $paidOrders = (clone $orders)->where('payment_status', 'paid');

        $reservationsTotal = (clone $reservations)->count();
        $reservationsPaid = (clone $paidReservations)->count();

        return [
            'start' => $start,
            'kpis' => [
                'reservations_total' => $reservationsTotal,
                'reservations_paid' => $reservationsPaid,
                'conversion_rate' => $reservationsTotal > 0
                    ? (int) round($reservationsPaid / $reservationsTotal * 100)
                    : 0,
                'reservation_fees' => (float) (clone $paidReservations)->sum('service_fee'),
                'orders_paid' => (clone $paidOrders)->count(),
                'gmv' => (float) (clone $paidOrders)->sum('total_amount'),
                'marketplace_commission' => (float) (clone $paidOrders)->sum('commission_amount'),
                'partner_commission' => (float) (clone $paidReservations)->sum('partner_commission'),
                'new_users' => User::whereBetween('created_at', [$start, $end])->count(),
                'xp_distributed' => (int) LoyaltyEvent::whereBetween('created_at', [$start, $end])->sum('points'),
            ],
            'daily_reservations' => $this->dailySeries($start, $end),
            'cta_clicks' => WelcomeClick::whereBetween('created_at', [$start, $end])
                ->selectRaw('target, COUNT(*) as total')
                ->groupBy('target')
                ->orderByDesc('total')
                ->limit(8)
                ->get()
                ->map(fn ($row) => ['target' => $row->target, 'total' => (int) $row->total])
                ->all(),
            'top_artisans' => $this->topArtisans($start, $end),
            'top_categories' => $this->topCategories($start, $end),
            'by_quartier' => $this->byQuartier($start, $end),
            'content' => [
                'artisans_published' => Artisan::where('status', 'published')->count(),
                'experiences_published' => Experience::where('is_published', true)->count(),
                'stories_published' => Story::where('is_published', true)->count(),
                'glossary_terms' => GlossaryTerm::active()->count(),
                'moments_published' => Moment::where('status', 'published')->count(),
                'events_total' => Event::count(),
                'lessons_completed' => LearnProgress::whereBetween('completed_at', [$start, $end])->count(),
                'stories_completed' => StoryProgress::whereBetween('completed_at', [$start, $end])->count(),
                'missions_completed' => LoyaltyEvent::where('code', 'mission_completed')
                    ->whereBetween('created_at', [$start, $end])->count(),
            ],
        ];
    }

    private function dailySeries(Carbon $start, Carbon $end): array
    {
        $counts = ReservationRequest::whereBetween('created_at', [$start, $end])
            ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $series = [];
        for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
            $key = $date->toDateString();
            $series[] = [
                'date' => $key,
                'label' => $date->translatedFormat('d/m'),
                'total' => (int) ($counts[$key] ?? 0),
            ];
        }

        return $series;
    }

    private function topArtisans(Carbon $start, Carbon $end): array
    {
        return ReservationRequest::whereBetween('created_at', [$start, $end])
            ->selectRaw("artisan_id, COUNT(*) as total, COALESCE(SUM(CASE WHEN payment_status = 'paid' THEN service_fee ELSE 0 END), 0) as fees")
            ->groupBy('artisan_id')
            ->orderByDesc('total')
            ->limit(5)
            ->with('artisan')
            ->get()
            ->map(fn (ReservationRequest $r) => [
                'name' => $r->artisan
                    ? trim($r->artisan->first_name . ' ' . $r->artisan->last_name)
                    : '—',
                'total' => (int) $r->total,
                'fees' => (float) $r->fees,
            ])
            ->all();
    }

    private function topCategories(Carbon $start, Carbon $end): array
    {
        return DB::table('reservation_requests')
            ->join('artisans', 'artisans.id', '=', 'reservation_requests.artisan_id')
            ->join('categories', 'categories.id', '=', 'artisans.category_id')
            ->whereBetween('reservation_requests.created_at', [$start, $end])
            ->selectRaw('categories.name as name, COUNT(*) as total')
            ->groupBy('categories.name')
            ->orderByDesc('total')
            ->limit(5)
            ->get()
            ->map(fn ($row) => ['name' => $row->name, 'total' => (int) $row->total])
            ->all();
    }

    /**
     * Impact territorial : artisans et réservations par quartier,
     * selon le même rayon géographique que la carte publique.
     */
    private function byQuartier(Carbon $start, Carbon $end): array
    {
        $artisans = Artisan::where('status', 'published')
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->get(['id', 'latitude', 'longitude']);

        if ($artisans->isEmpty()) {
            return [];
        }

        return Quartier::orderBy('sort_order')->orderBy('name')->get()
            ->map(function (Quartier $q) use ($artisans, $start, $end) {
                $radiusKm = (float) ($q->radius_km ?: 0.4);
                $ids = $artisans->filter(
                    fn ($a) => $this->haversineKm((float) $q->lat, (float) $q->lng, (float) $a->latitude, (float) $a->longitude) <= $radiusKm
                )->pluck('id');

                if ($ids->isEmpty()) {
                    return null;
                }

                $query = ReservationRequest::whereIn('artisan_id', $ids)
                    ->whereBetween('created_at', [$start, $end]);

                return [
                    'name' => $q->name,
                    'artisans' => $ids->count(),
                    'reservations' => (clone $query)->count(),
                    'fees' => (float) (clone $query)->where('payment_status', 'paid')->sum('service_fee'),
                ];
            })
            ->filter()
            ->sortByDesc('reservations')
            ->values()
            ->all();
    }

    private function haversineKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return $r * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
