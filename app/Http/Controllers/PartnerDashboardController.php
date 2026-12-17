<?php

namespace App\Http\Controllers;

use App\Models\ActorRequest;
use App\Models\Event;
use App\Models\Experience;
use App\Models\PartnerProfile;
use App\Models\ReservationRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PartnerDashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $profile = $this->ensureProfile($user);

        $visitsCount = $profile->visits()->count();

        $reservationsQuery = ReservationRequest::where('partner_id', $profile->id);
        $reservationsCount = (clone $reservationsQuery)->count();

        $paidQuery = (clone $reservationsQuery)->where('payment_status', 'paid');
        $paidCount = (clone $paidQuery)->count();
        $paidTotal = (float) (clone $paidQuery)->sum('total_amount');
        $commission = (float) (clone $paidQuery)->sum('partner_commission');

        $conversion = $visitsCount > 0
            ? round(($paidCount / $visitsCount) * 100, 1)
            : 0;

        $reservations = (clone $reservationsQuery)
            ->with(['artisan', 'experience'])
            ->latest()
            ->take(10)
            ->get();

        $experiences = Experience::where('is_published', true)
            ->with('artisan')
            ->latest()
            ->take(6)
            ->get();
        $experiencesCount = Experience::where('is_published', true)->count();

        $events = Event::where('user_id', $user->id)->latest()->take(5)->get();
        $eventsCount = Event::where('user_id', $user->id)->count();

        return view('partner.dashboard', compact(
            'user', 'profile', 'visitsCount', 'reservationsCount', 'paidCount',
            'paidTotal', 'commission', 'conversion', 'reservations',
            'experiences', 'experiencesCount', 'events', 'eventsCount'
        ));
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $profile = $this->ensureProfile($user);

        $validated = $request->validate([
            'type' => ['required', Rule::in(['guide', 'hotel', 'agency', 'institution', 'researcher', 'partner'])],
            'organization_name' => 'required|string|max:255',
            'description' => 'nullable|string|max:2000',
            'phone' => 'nullable|string|max:40',
            'city' => 'nullable|string|max:120',
            'website' => 'nullable|url|max:255',
        ]);

        $profile->update($validated);

        return back()->with('success', 'Profil partenaire mis à jour.');
    }

    private function ensureProfile(User $user): PartnerProfile
    {
        $profile = PartnerProfile::where('user_id', $user->id)->first();

        if ($profile) {
            return $profile;
        }

        $actorRequest = ActorRequest::where('email', $user->email)
            ->where('status', 'approved')
            ->latest()
            ->first();

        $type = match ($user->role) {
            'guide' => 'guide',
            'institution' => 'institution',
            'researcher' => 'researcher',
            default => 'partner',
        };

        return PartnerProfile::create([
            'user_id' => $user->id,
            'type' => $type,
            'organization_name' => $actorRequest?->organization ?: $user->name,
            'description' => $actorRequest?->motivation,
            'phone' => $actorRequest?->phone ?: ($user->phone ?? null),
            'city' => 'Porto-Novo',
            'commission_rate' => (float) config('dokun.commission_partner_rate', 0.05),
            'is_active' => true,
        ]);
    }
}
