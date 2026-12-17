<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventRegistration;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class EventController extends Controller
{
    public function index(Request $request)
    {
        $showPast = $request->boolean('past');

        $query = Event::query()
            ->where('status', 'published')
            ->with('organizer');

        if ($showPast) {
            $query->where('start_at', '<', now())->orderByDesc('start_at');
        } else {
            $query->where('start_at', '>=', now())->orderBy('start_at');
        }

        if ($request->filled('q')) {
            $term = trim((string) $request->query('q'));
            $query->where(function ($q) use ($term) {
                $q->where('title', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%")
                    ->orWhere('location_name', 'like', "%{$term}%")
                    ->orWhere('city', 'like', "%{$term}%");
            });
        }

        if ($request->filled('category')) {
            $query->where('category', $request->query('category'));
        }

        $events = $query->paginate(9)->withQueryString();

        $categories = Event::where('status', 'published')
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        return view('events.index', compact('events', 'categories', 'showPast'));
    }

    public function show(Event $event)
    {
        $canPreview = auth()->check() && (
            auth()->id() === $event->user_id || auth()->user()->role === 'admin'
        );

        abort_unless($event->status === 'published' || $canPreview, 404);

        $registrationsCount = $event->registered_count;

        return view('events.show', compact('event', 'registrationsCount'));
    }

    public function register(Request $request, Event $event)
    {
        abort_unless($event->status === 'published', 404);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:40',
            'quantity' => 'required|integer|min:1|max:20',
        ]);

        if ($event->start_at->isPast()) {
            throw ValidationException::withMessages([
                'event' => 'Cet événement est déjà terminé.',
            ]);
        }

        $remaining = $event->remaining_seats;
        if ($remaining !== null && $validated['quantity'] > $remaining) {
            throw ValidationException::withMessages([
                'quantity' => "Il ne reste que {$remaining} place(s) disponible(s).",
            ]);
        }

        EventRegistration::create([
            ...$validated,
            'event_id' => $event->id,
            'user_id' => $request->user()?->id,
            'status' => 'confirmed',
        ]);

        return redirect()->route('events.show', $event)
            ->with('success', 'Votre inscription est enregistrée. À très bientôt !');
    }
}
