<?php

namespace App\Http\Controllers;

use App\Models\GlossaryTerm;
use Illuminate\Http\Request;

class GlossaryController extends Controller
{
    public function index(Request $request)
    {
        $terms = GlossaryTerm::active()
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%' . mb_strtolower(trim((string) $request->input('q'))) . '%';
                $query->where(function ($q) use ($term) {
                    $q->whereRaw('LOWER(local_term) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(definition_fr) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(COALESCE(definition_en, \'\')) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(COALESCE(pronunciation, \'\')) LIKE ?', [$term]);
                });
            })
            ->when($request->filled('language'), function ($query) use ($request) {
                $query->where('language', $request->input('language'));
            })
            ->when($request->filled('category'), function ($query) use ($request) {
                $query->where('category', $request->input('category'));
            })
            ->orderBy('sort_order')
            ->orderBy('local_term')
            ->paginate(12)
            ->withQueryString();

        $categories = GlossaryTerm::active()
            ->whereNotNull('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        $languages = GlossaryTerm::active()
            ->distinct()
            ->orderBy('language')
            ->pluck('language');

        return view('glossary.index', compact('terms', 'categories', 'languages'));
    }
}
