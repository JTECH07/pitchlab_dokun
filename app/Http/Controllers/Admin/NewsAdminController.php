<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NewsPost;
use App\Support\MediaStorage;
use Illuminate\Http\Request;

class NewsAdminController extends Controller
{
    public function index()
    {
        $posts = NewsPost::orderByDesc('published_at')->orderBy('sort_order')->paginate(15);

        return view('admin.news.index', compact('posts'));
    }

    public function create()
    {
        $post = new NewsPost(['is_active' => true, 'published_at' => now()]);

        return view('admin.news.form', compact('post'));
    }

    public function store(Request $request)
    {
        $validated = $this->validatePayload($request);
        $validated['is_active'] = $request->boolean('is_active');

        if ($request->hasFile('image')) {
            $validated['image_path'] = MediaStorage::store($request->file('image'), 'news');
        }
        unset($validated['image']);

        NewsPost::create($validated);

        return redirect()->route('admin.news.index')->with('success', 'Actualité créée.');
    }

    public function edit(NewsPost $news)
    {
        return view('admin.news.form', ['post' => $news]);
    }

    public function update(Request $request, NewsPost $news)
    {
        $validated = $this->validatePayload($request, $news);
        $validated['is_active'] = $request->boolean('is_active');

        if ($request->hasFile('image')) {
            if ($news->image_path && str_starts_with($news->image_path, 'news/')) {
                MediaStorage::delete($news->image_path);
            }
            $validated['image_path'] = MediaStorage::store($request->file('image'), 'news');
        } else {
            $validated['image_path'] = $news->image_path;
        }
        unset($validated['image']);

        $news->update($validated);

        return redirect()->route('admin.news.index')->with('success', 'Actualité mise à jour.');
    }

    public function destroy(NewsPost $news)
    {
        if ($news->image_path && str_starts_with($news->image_path, 'news/')) {
            MediaStorage::delete($news->image_path);
        }
        $news->delete();

        return back()->with('success', 'Actualité supprimée.');
    }

    public function toggleActive(NewsPost $news)
    {
        $news->update(['is_active' => !$news->is_active]);

        return back()->with('success', $news->is_active ? 'Actualité visible.' : 'Actualité masquée.');
    }

    private function validatePayload(Request $request, ?NewsPost $post = null): array
    {
        return $request->validate([
            'title_fr' => 'required|string|max:255',
            'title_en' => 'nullable|string|max:255',
            'excerpt_fr' => 'nullable|string|max:2000',
            'excerpt_en' => 'nullable|string|max:2000',
            'image' => 'nullable|image|max:4096',
            'url' => 'nullable|string|max:500',
            'tag' => 'nullable|string|max:100',
            'published_at' => 'nullable|date',
            'is_active' => 'boolean',
            'sort_order' => 'nullable|integer|min:0',
        ]);
    }
}
