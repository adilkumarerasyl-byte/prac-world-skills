<?php

namespace App\Http\Controllers;

use App\Http\Requests\SessionRequest;
use App\Models\Event;
use App\Models\Session;

class SessionController extends Controller
{
    public function create($eventId)
    {
        $event = $this->findOrganizerEvent($eventId);
        $rooms = $this->getEventRooms($event);

        return view('sessions.create', compact('event', 'rooms'));
    }

    public function store(SessionRequest $request, $eventId)
    {
        $event = $this->findOrganizerEvent($eventId);
        $validated = $request->validated();

        Session::create([
            'room_id' => $validated['room_id'],
            'title' => $validated['title'],
            'description' => $validated['description'],
            'speaker' => $validated['speaker'],
            'start' => $validated['start'] . ':00',
            'end' => $validated['end'] . ':00',
            'type' => $validated['type'],
            'cost' => $validated['cost'] !== null && $validated['cost'] !== '' ? $validated['cost'] : null,
        ]);

        return redirect()
            ->route('events.show', $event->id)
            ->with('success', 'Session successfully created');
    }

    public function edit($eventId, $sessionId)
    {
        $event = $this->findOrganizerEvent($eventId);
        $rooms = $this->getEventRooms($event);

        $session = Session::where('id', $sessionId)
            ->whereIn('room_id', $rooms->pluck('id')->all())
            ->first();

        abort_if(!$session, 404);

        return view('sessions.edit', compact('event', 'rooms', 'session'));
    }

    public function update(SessionRequest $request, $eventId, $sessionId)
    {
        $event = $this->findOrganizerEvent($eventId);
        $rooms = $this->getEventRooms($event);

        $session = Session::where('id', $sessionId)
            ->whereIn('room_id', $rooms->pluck('id')->all())
            ->first();

        abort_if(!$session, 404);

        $validated = $request->validated();

        $session->update([
            'room_id' => $validated['room_id'],
            'title' => $validated['title'],
            'description' => $validated['description'],
            'speaker' => $validated['speaker'],
            'start' => $validated['start'] . ':00',
            'end' => $validated['end'] . ':00',
            'type' => $validated['type'],
            'cost' => $validated['cost'] !== null && $validated['cost'] !== '' ? $validated['cost'] : null,
        ]);

        return redirect()
            ->route('events.show', $event->id)
            ->with('success', 'Session successfully updated');
    }

    private function getEventRooms(Event $event)
    {
        return $event->rooms()
            ->with('channel')
            ->get()
            ->each(fn ($room) => $room->channel_name = $room->channel->name);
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
