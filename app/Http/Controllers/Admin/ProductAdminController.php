<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Support\MediaStorage;
use Illuminate\Http\Request;

class ProductAdminController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::with('artisan')->latest();

        if ($request->filled('q')) {
            $term = trim((string) $request->query('q'));
            $query->where('name', 'like', "%{$term}%");
        }

        if ($request->filled('availability')) {
            $request->query('availability') === 'available'
                ? $query->where('is_available', true)
                : $query->where('is_available', false);
        }

        $products = $query->paginate(15)->withQueryString();

        return view('admin.products.index', compact('products'));
    }

    public function toggle(Product $product)
    {
        $product->update(['is_available' => ! $product->is_available]);

        return back()->with('success', $product->is_available ? 'Produit activé.' : 'Produit désactivé.');
    }

    public function toggleFeatured(Product $product)
    {
        $product->update(['is_featured' => ! $product->is_featured]);

        return back()->with('success', $product->is_featured ? 'Produit mis en avant.' : 'Produit retiré de la mise en avant.');
    }

    public function destroy(Product $product)
    {
        if ($product->image_path && str_starts_with($product->image_path, 'products/')) {
            MediaStorage::delete($product->image_path);
        }

        $product->delete();

        return back()->with('success', 'Produit supprimé.');
    }
}
