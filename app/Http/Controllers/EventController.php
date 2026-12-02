<?php

namespace App\Http\Controllers;

use App\Http\Requests\EventRequest;
use App\Models\Event;
use App\Support\TicketValidity;

class EventController extends Controller
{
    public function index()
    {
        $events = Event::where('organizer_id', session('organizer_id'))
            ->withCount('registrations')
            ->orderBy('date', 'asc')
            ->get();

        return view('events.index', compact('events'));
    }

    public function create()
    {
        return view('events.create');
    }

    public function store(EventRequest $request)
    {
        $validated = $request->validated();

        $event = Event::create([
            'organizer_id' => session('organizer_id'),
            'name' => $validated['name'],
            'slug' => $validated['slug'],
            'date' => $validated['date'],
        ]);

        return redirect()
            ->route('events.show', $event->id)
            ->with('success', 'Event successfully created');
    }

    public function show($eventId)
    {
        $event = $this->findOrganizerEvent($eventId);

        $tickets = $event->tickets->map(function ($ticket) {
            $ticket->validity_text = TicketValidity::description($ticket->special_validity);
            return $ticket;
        });

        $channels = $event->channels()
            ->with(['rooms.sessions' => fn ($q) => $q->orderBy('start', 'asc')])
            ->get();

        $rooms = $channels->flatMap(function ($channel) {
            return $channel->rooms->each(fn ($room) => $room->channel_name = $channel->name);
        })->values();

        $sessions = $channels->flatMap(function ($channel) {
            return $channel->rooms->flatMap(function ($room) use ($channel) {
                return $room->sessions->each(function ($session) use ($channel, $room) {
                    $session->room_name = $room->name;
                    $session->channel_name = $channel->name;
                    $session->channel_id = $channel->id;
                });
            });
        })->sortBy('start')->values();

        $channels->each(function ($channel) {
            $channel->rooms_count = $channel->rooms->count();
            $channel->sessions_count = $channel->rooms->sum(fn ($room) => $room->sessions->count());
        });

        return view('events.show', compact('event', 'tickets', 'sessions', 'channels', 'rooms'));
    }

    public function edit($eventId)
    {
        $event = $this->findOrganizerEvent($eventId);

        return view('events.edit', compact('event'));
    }

    public function update(EventRequest $request, $eventId)
    {
        $event = $this->findOrganizerEvent($eventId);
        $validated = $request->validated();

        $event->update([
            'name' => $validated['name'],
            'slug' => $validated['slug'],
            'date' => $validated['date'],
        ]);

        return redirect()
            ->route('events.show', $event->id)
            ->with('success', 'Event successfully updated');
    }

    private function findOrganizerEvent($eventId): Event
    {
        $event = Event::where('id', $eventId)
            ->where('organizer_id', session('organizer_id'))
            ->first();

        abort_if(!$event, 404);

        return $event;
    }
}
