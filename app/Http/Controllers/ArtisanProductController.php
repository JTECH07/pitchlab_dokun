<?php

namespace App\Http\Controllers;

use App\Models\Artisan;
use App\Models\OrderItem;
use App\Models\Product;
use App\Support\MediaStorage;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ArtisanProductController extends Controller
{
    private function artisan(Request $request): Artisan
    {
        return Artisan::where('user_id', $request->user()->id)->firstOrFail();
    }

    public function index(Request $request)
    {
        $artisan = $this->artisan($request);
        $products = Product::where('artisan_id', $artisan->id)->latest()->paginate(12);

        $paidItems = OrderItem::where('artisan_id', $artisan->id)
            ->whereHas('order', fn ($q) => $q->where('payment_status', 'paid'));

        $stats = [
            'products' => Product::where('artisan_id', $artisan->id)->count(),
            'available' => Product::where('artisan_id', $artisan->id)->where('is_available', true)->count(),
            'orders' => (clone $paidItems)->pluck('order_id')->unique()->count(),
            'revenue' => (float) (clone $paidItems)->sum('artisan_amount'),
        ];

        return view('artisan-space.products.index', compact('artisan', 'products', 'stats'));
    }

    public function create(Request $request)
    {
        $artisan = $this->artisan($request);

        return view('artisan-space.products.form', ['artisan' => $artisan, 'product' => new Product()]);
    }

    public function store(Request $request)
    {
        $artisan = $this->artisan($request);
        $validated = $this->validateProduct($request);

        if ($request->hasFile('image')) {
            $validated['image_path'] = MediaStorage::store($request->file('image'), 'products');
        }

        $artisan->products()->create($validated);

        return redirect()->route('artisan-space.products.index')
            ->with('success', 'Produit ajouté à votre boutique.');
    }

    public function edit(Request $request, Product $product)
    {
        $artisan = $this->artisan($request);
        abort_unless($product->artisan_id === $artisan->id, 403);

        return view('artisan-space.products.form', compact('artisan', 'product'));
    }

    public function update(Request $request, Product $product)
    {
        $artisan = $this->artisan($request);
        abort_unless($product->artisan_id === $artisan->id, 403);

        $validated = $this->validateProduct($request);

        if ($request->hasFile('image')) {
            $oldPath = $product->image_path;
            $validated['image_path'] = MediaStorage::store($request->file('image'), 'products');

            if ($oldPath && str_starts_with($oldPath, 'products/')) {
                MediaStorage::delete($oldPath);
            }
        }

        $product->update($validated);

        return redirect()->route('artisan-space.products.index')
            ->with('success', 'Produit mis à jour.');
    }

    public function destroy(Request $request, Product $product)
    {
        $artisan = $this->artisan($request);
        abort_unless($product->artisan_id === $artisan->id, 403);

        if ($product->image_path && str_starts_with($product->image_path, 'products/')) {
            MediaStorage::delete($product->image_path);
        }

        $product->delete();

        return back()->with('success', 'Produit supprimé.');
    }

    public function toggle(Request $request, Product $product)
    {
        $artisan = $this->artisan($request);
        abort_unless($product->artisan_id === $artisan->id, 403);

        $product->update(['is_available' => ! $product->is_available]);

        return back()->with('success', $product->is_available ? 'Produit remis en vente.' : 'Produit masqué de la boutique.');
    }

    public function orders(Request $request)
    {
        $artisan = $this->artisan($request);

        $items = OrderItem::with(['order', 'product'])
            ->where('artisan_id', $artisan->id)
            ->latest()
            ->paginate(15);

        return view('artisan-space.products.orders', compact('artisan', 'items'));
    }

    public function updateOrderItem(Request $request, OrderItem $item)
    {
        $artisan = $this->artisan($request);
        abort_unless($item->artisan_id === $artisan->id, 403);

        $validated = $request->validate([
            'status' => ['required', Rule::in(['pending', 'preparing', 'shipped', 'delivered', 'canceled'])],
        ]);

        $item->update($validated);

        return back()->with('success', 'Statut de la ligne de commande mis à jour.');
    }

    private function validateProduct(Request $request): array
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string|max:3000',
            'category' => 'nullable|string|max:120',
            'price' => 'required|numeric|min:1|max:100000000',
            'stock' => 'nullable|integer|min:0|max:1000000',
            'is_available' => 'nullable|boolean',
            'is_featured' => 'nullable|boolean',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp,gif|max:5120',
        ]);

        $validated['is_available'] = $request->boolean('is_available', true);
        $validated['is_featured'] = $request->boolean('is_featured');

        unset($validated['image']);

        return $validated;
    }
}
