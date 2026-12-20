<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingsAdminController extends Controller
{
    public function index()
    {
        $rates = [
            'reservation' => (float) config('dokun.commission_reservation_rate', 0.10),
            'marketplace' => (float) config('dokun.commission_marketplace_rate', 0.05),
            'partner' => (float) config('dokun.commission_partner_rate', 0.05),
        ];
        $minServiceFee = (int) config('dokun.min_service_fee', 500);

        return view('admin.settings.index', compact('rates', 'minServiceFee'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'reservation_percent' => 'required|numeric|min:0|max:100',
            'marketplace_percent' => 'required|numeric|min:0|max:100',
            'partner_percent' => 'required|numeric|min:0|max:100',
            'min_service_fee' => 'required|integer|min:0|max:100000',
        ]);

        Setting::setValue('commission_reservation_rate', (string) ((float) $validated['reservation_percent'] / 100));
        Setting::setValue('commission_marketplace_rate', (string) ((float) $validated['marketplace_percent'] / 100));
        Setting::setValue('commission_partner_rate', (string) ((float) $validated['partner_percent'] / 100));
        Setting::setValue('min_service_fee', (string) (int) $validated['min_service_fee']);

        // Application immédiate aux services de paiement.
        Setting::applyCommissionConfig();

        return back()->with('success', 'Paramètres enregistrés. Les nouveaux taux s\'appliquent aux prochaines transactions.');
    }
}
