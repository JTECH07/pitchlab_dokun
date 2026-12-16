<?php

namespace App\Http\Controllers;

use App\Models\Artisan;
use App\Models\Media;
use App\Support\MediaStorage;
use Illuminate\Http\Request;

class MediaController extends Controller
{
    public function store(Request $request)
    {
        $artisan = Artisan::where('user_id', $request->user()->id)->first();
        abort_unless($artisan, 403);

        $validated = $request->validate([
            'file'  => 'required|file|image|mimes:jpeg,png,gif,webp|max:5120',
            'title' => 'nullable|string|max:120',
        ]);

        $file = $request->file('file');
        $path = MediaStorage::store($file, 'media');

        $media = Media::create([
            'artisan_id' => $artisan->id,
            'type'       => 'image',
            'path'       => $path,
            'title'      => $validated['title'] ?? null,
            'status'     => 'pending',
        ]);

        return response()->json([
            'status'  => 'success',
            'media'   => $media,
            'url'     => $media->url,
        ]);
    }

    public function destroy(Request $request, Media $media)
    {
        $artisan = Artisan::where('user_id', $request->user()->id)->first();
        abort_unless($artisan && $media->artisan_id === $artisan->id, 403);

        MediaStorage::delete($media->path);

        $media->delete();

        return response()->json(['status' => 'success']);
    }
}
