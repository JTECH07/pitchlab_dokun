<?php

namespace App\Http\Controllers;

use App\Models\Artisan;
use App\Models\Order;
use App\Models\Product;
use App\Services\MarketplaceService;
use App\Services\Payments\PaymentManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MarketplaceController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::query()
            ->with('artisan')
            ->where('is_available', true)
            ->whereHas('artisan', fn ($q) => $q->where('status', 'published'));

        if ($request->filled('q')) {
            $term = trim((string) $request->query('q'));
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%")
                    ->orWhere('category', 'like', "%{$term}%");
            });
        }

        if ($request->filled('artisan')) {
            $query->where('artisan_id', (int) $request->query('artisan'));
        }

        if ($request->filled('category')) {
            $query->where('category', $request->query('category'));
        }

        if ($request->filled('max_price')) {
            $query->where('price', '<=', (float) $request->query('max_price'));
        }

        match ($request->query('sort', 'newest')) {
            'price_asc'  => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
            'name'       => $query->orderBy('name'),
            default      => $query->latest(),
        };

        $products = $query->paginate(12)->withQueryString();

        $artisans = Artisan::query()
            ->where('status', 'published')
            ->whereHas('products', fn ($q) => $q->where('is_available', true))
            ->orderByRaw('COALESCE(professional_name, first_name)')
            ->get();

        $categories = Product::query()
            ->where('is_available', true)
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        return view('marketplace.index', compact('products', 'artisans', 'categories'));
    }

    public function show(Product $product)
    {
        abort_unless($product->is_available && $product->artisan?->status === 'published', 404);

        $product->load('artisan');

        $related = Product::query()
            ->with('artisan')
            ->where('id', '!=', $product->id)
            ->where('is_available', true)
            ->where(function ($q) use ($product) {
                $q->where('artisan_id', $product->artisan_id);
                if ($product->category) {
                    $q->orWhere('category', $product->category);
                }
            })
            ->latest()
            ->take(4)
            ->get();

        return view('marketplace.show', compact('product', 'related'));
    }

    public function checkout(Product $product)
    {
        abort_unless($product->is_in_stock && $product->artisan?->status === 'published', 404);

        $product->load('artisan');

        return view('marketplace.checkout', compact('product'));
    }

    public function store(Request $request, Product $product, MarketplaceService $marketplace)
    {
        $validated = $request->validate([
            'customer_name' => 'required|string|max:255',
            'customer_email' => 'required|email|max:255',
            'customer_phone' => 'required|string|max:40',
            'shipping_address' => 'required|string|max:1000',
            'quantity' => 'required|integer|min:1|max:20',
            'notes' => 'nullable|string|max:1000',
        ]);

        $order = $marketplace->createOrder($product, $validated, $request->user());

        return redirect()
            ->route('marketplace.order', $order->public_token)
            ->with('success', 'Votre commande est enregistrée. Finalisez le paiement pour la confirmer.');
    }

    public function order(string $token)
    {
        $order = Order::with(['items.product', 'items.artisan'])
            ->where('public_token', $token)
            ->firstOrFail();

        return view('marketplace.order', compact('order'));
    }

    public function pay(string $token, MarketplaceService $marketplace)
    {
        $order = Order::where('public_token', $token)->firstOrFail();

        if ($order->payment_status === 'paid') {
            return redirect()
                ->route('marketplace.order', $order->public_token)
                ->with('success', 'Cette commande est déjà payée.');
        }

        if ($order->payment_status === 'failed' || $order->status === 'canceled') {
            $order->update([
                'status' => 'pending',
                'payment_status' => 'pending',
            ]);
        }

        try {
            $paymentUrl = $marketplace->initiatePayment($order);
        } catch (\Throwable $e) {
            Log::error('Marketplace payment initiation failed', [
                'order' => $order->reference,
                'error' => $e->getMessage(),
            ]);

            return redirect()
                ->route('marketplace.order', $order->public_token)
                ->with('error', 'Impossible de démarrer le paiement : ' . $e->getMessage());
        }

        return redirect()->away($paymentUrl);
    }

    public function paymentCallback(Request $request, PaymentManager $payments, MarketplaceService $marketplace)
    {
        $transactionId = (string) $request->query('id', '');

        if ($transactionId === '') {
            return redirect()->route('marketplace.index')
                ->with('error', 'Paramètre de transaction manquant.');
        }

        $order = Order::where('fedapay_transaction_id', $transactionId)->first();

        if (! $order) {
            Log::warning('Marketplace payment callback: order not found', ['transaction' => $transactionId]);

            return redirect()->route('marketplace.index')
                ->with('error', 'Commande introuvable pour cette transaction : ' . $transactionId);
        }

        $gatewayName = $order->payment_gateway ?: (string) config('dokun.payment_gateway', 'fedapay');

        try {
            $result = $payments->gateway($gatewayName)->retrievePayment($transactionId);
            $status = $result['status'];
        } catch (\Throwable $e) {
            Log::error('Marketplace payment callback error', [
                'transaction' => $transactionId,
                'error' => $e->getMessage(),
            ]);

            return redirect()->route('marketplace.index')
                ->with('error', 'Vérification du paiement impossible. Référence : ' . $transactionId);
        }

        if ($status === 'approved') {
            $order = $marketplace->settlePaidOrder($transactionId, $order);

            return redirect()
                ->route('marketplace.order', $order->public_token)
                ->with('success', 'Paiement confirmé. Votre commande est en préparation.');
        }

        if (in_array($status, ['declined', 'canceled'], true)) {
            $marketplace->markOrderFailed($transactionId);

            return redirect()
                ->route('marketplace.order', $order->public_token)
                ->with('error', 'Paiement non validé (statut : ' . $status . '). Aucun débit n\'a été effectué.');
        }

        return redirect()
            ->route('marketplace.order', $order->public_token)
            ->with('info', 'Paiement en cours de vérification (statut : ' . $status . ').');
    }
}
