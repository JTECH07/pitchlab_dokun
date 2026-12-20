<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GlossaryTerm;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GlossaryAdminController extends Controller
{
    public function index()
    {
        $terms = GlossaryTerm::orderBy('language')
            ->orderBy('sort_order')
            ->orderBy('local_term')
            ->paginate(20);

        return view('admin.glossary.index', compact('terms'));
    }

    public function create()
    {
        $term = new GlossaryTerm(['language' => 'fon', 'is_active' => true]);

        return view('admin.glossary.form', compact('term'));
    }

    public function store(Request $request)
    {
        $validated = $this->validatePayload($request);
        $validated['is_active'] = $request->boolean('is_active');

        GlossaryTerm::create($validated);

        return redirect()->route('admin.glossary.index')
            ->with('success', 'Terme ajouté au glossaire.');
    }

    public function edit(GlossaryTerm $glossary)
    {
        return view('admin.glossary.form', ['term' => $glossary]);
    }

    public function update(Request $request, GlossaryTerm $glossary)
    {
        $validated = $this->validatePayload($request, $glossary);
        $validated['is_active'] = $request->boolean('is_active');

        $glossary->update($validated);

        return redirect()->route('admin.glossary.index')
            ->with('success', 'Terme mis à jour.');
    }

    public function destroy(GlossaryTerm $glossary)
    {
        $glossary->delete();

        return back()->with('success', 'Terme supprimé.');
    }

    public function toggleActive(GlossaryTerm $glossary)
    {
        $glossary->update(['is_active' => ! $glossary->is_active]);

        return back()->with('success', $glossary->is_active ? 'Terme activé.' : 'Terme masqué du public.');
    }

    private function validatePayload(Request $request, ?GlossaryTerm $term = null): array
    {
        return $request->validate([
            'local_term' => [
                'required', 'string', 'max:255',
                Rule::unique('glossary_terms', 'local_term')
                    ->where(fn ($query) => $query->where('language', $request->input('language')))
                    ->ignore($term?->id),
            ],
            'language' => ['required', Rule::in(['fon', 'gun'])],
            'pronunciation' => 'nullable|string|max:255',
            'definition_fr' => 'required|string|max:2000',
            'definition_en' => 'nullable|string|max:2000',
            'context_fr' => 'nullable|string|max:2000',
            'context_en' => 'nullable|string|max:2000',
            'category' => 'nullable|string|max:100',
            'example_fr' => 'nullable|string|max:500',
            'example_en' => 'nullable|string|max:500',
            'is_active' => 'boolean',
            'sort_order' => 'nullable|integer|min:0',
        ]);
    }
}
