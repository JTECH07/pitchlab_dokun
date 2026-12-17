<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payout;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PayoutAdminController extends Controller
{
    public function index(Request $request)
    {
        $query = Payout::with(['artisan', 'order'])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        $payouts = $query->paginate(20)->withQueryString();

        $stats = [
            'pending' => (float) Payout::whereIn('status', ['pending', 'processing'])->sum('amount'),
            'paid' => (float) Payout::where('status', 'paid')->sum('amount'),
            'commission' => (float) Payout::sum('commission_amount'),
        ];

        return view('admin.payouts.index', compact('payouts', 'stats'));
    }

    public function updateStatus(Request $request, Payout $payout)
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['pending', 'processing', 'paid', 'failed', 'canceled'])],
        ]);

        $payout->update([
            'status' => $validated['status'],
            'paid_at' => $validated['status'] === 'paid' ? now() : null,
        ]);

        return back()->with('success', 'Statut du reversement mis à jour.');
    }
}
