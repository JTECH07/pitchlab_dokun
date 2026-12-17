<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Support\MediaStorage;
use Illuminate\Http\Request;

class PartnerEventController extends Controller
{
    public function index(Request $request)
    {
        $events = Event::where('user_id', $request->user()->id)
            ->withCount('registrations')
            ->latest()
            ->paginate(10);

        return view('partner.events.index', compact('events'));
    }

    public function create()
    {
        return view('partner.events.form', ['event' => new Event()]);
    }

    public function store(Request $request)
    {
        $validated = $this->validateEvent($request);
        unset($validated['image']);

        if ($request->hasFile('image')) {
            $validated['image_path'] = MediaStorage::store($request->file('image'), 'events');
        }

        $validated['user_id'] = $request->user()->id;
        $validated['status'] = 'pending';

        Event::create($validated);

        return redirect()->route('partner.events.index')
            ->with('success', 'Événement soumis. Il sera visible après validation par l\'équipe ƉƆKUN.');
    }

    public function edit(Request $request, Event $event)
    {
        $this->authorizeOwner($request, $event);

        return view('partner.events.form', compact('event'));
    }

    public function update(Request $request, Event $event)
    {
        $this->authorizeOwner($request, $event);

        $validated = $this->validateEvent($request);
        unset($validated['image']);

        if ($request->hasFile('image')) {
            $old = $event->image_path;
            $validated['image_path'] = MediaStorage::store($request->file('image'), 'events');
            if ($old && str_starts_with($old, 'events/')) {
                MediaStorage::delete($old);
            }
        }

        if ($event->status === 'rejected') {
            $validated['status'] = 'pending';
        }

        $event->update($validated);

        return redirect()->route('partner.events.index')
            ->with('success', 'Événement mis à jour.');
    }

    public function destroy(Request $request, Event $event)
    {
        $this->authorizeOwner($request, $event);

        if ($event->image_path && str_starts_with($event->image_path, 'events/')) {
            MediaStorage::delete($event->image_path);
        }

        $event->delete();

        return back()->with('success', 'Événement supprimé.');
    }

    public function registrations(Request $request, Event $event)
    {
        $this->authorizeOwner($request, $event);

        $registrations = $event->registrations()->latest()->paginate(30);

        return view('partner.events.registrations', compact('event', 'registrations'));
    }

    private function authorizeOwner(Request $request, Event $event): void
    {
        abort_unless($event->user_id === $request->user()->id, 403);
    }

    private function validateEvent(Request $request): array
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string|max:5000',
            'category' => 'nullable|string|max:120',
            'location_name' => 'required|string|max:255',
            'city' => 'required|string|max:120',
            'address' => 'nullable|string|max:1000',
            'start_at' => 'required|date',
            'end_at' => 'nullable|date|after_or_equal:start_at',
            'price' => 'nullable|numeric|min:0|max:100000000',
            'capacity' => 'nullable|integer|min:1|max:1000000',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp,gif|max:5120',
        ]);

        $validated['price'] = $validated['price'] ?? 0;
        $validated['currency'] = 'XOF';

        return $validated;
    }
}
