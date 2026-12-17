<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Support\MediaStorage;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EventAdminController extends Controller
{
    public function index(Request $request)
    {
        $query = Event::with('organizer')->withCount('registrations')->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        if ($request->filled('q')) {
            $term = trim((string) $request->query('q'));
            $query->where(function ($q) use ($term) {
                $q->where('title', 'like', "%{$term}%")
                    ->orWhere('location_name', 'like', "%{$term}%")
                    ->orWhere('city', 'like', "%{$term}%");
            });
        }

        $events = $query->paginate(15)->withQueryString();

        $counts = [
            'all' => Event::count(),
            'pending' => Event::where('status', 'pending')->count(),
            'published' => Event::where('status', 'published')->count(),
            'rejected' => Event::where('status', 'rejected')->count(),
        ];

        return view('admin.events.index', compact('events', 'counts'));
    }

    public function updateStatus(Request $request, Event $event)
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['pending', 'published', 'rejected'])],
        ]);

        $event->update($validated);

        return back()->with('success', 'Statut de l\'événement mis à jour.');
    }

    public function toggleFeatured(Event $event)
    {
        $event->update(['is_featured' => ! $event->is_featured]);

        return back()->with('success', $event->is_featured ? 'Événement mis en avant.' : 'Événement retiré de la mise en avant.');
    }

    public function destroy(Event $event)
    {
        if ($event->image_path && str_starts_with($event->image_path, 'events/')) {
            MediaStorage::delete($event->image_path);
        }

        $event->delete();

        return back()->with('success', 'Événement supprimé.');
    }
}
