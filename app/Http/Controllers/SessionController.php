<?php

namespace App\Http\Controllers;

use App\Http\Requests\SessionRequest;
use Illuminate\Support\Facades\DB;

class SessionController extends Controller
{
    public function create($eventId)
    {
        $event = $this->findOrganizerEvent($eventId);
        $rooms = $this->getEventRooms($event->id);

        return view('sessions.create', compact('event', 'rooms'));
    }

    public function store(SessionRequest $request, $eventId)
    {
        $event = $this->findOrganizerEvent($eventId);
        $validated = $request->validated();

        DB::table('sessions')->insert([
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
        $rooms = $this->getEventRooms($event->id);

        $session = DB::table('sessions')
            ->where('id', $sessionId)
            ->whereIn('room_id', $rooms->pluck('id')->all())
            ->first();

        abort_if(!$session, 404);

        return view('sessions.edit', compact('event', 'rooms', 'session'));
    }

    public function update(SessionRequest $request, $eventId, $sessionId)
    {
        $event = $this->findOrganizerEvent($eventId);
        $rooms = $this->getEventRooms($event->id);

        $session = DB::table('sessions')
            ->where('id', $sessionId)
            ->whereIn('room_id', $rooms->pluck('id')->all())
            ->first();

        abort_if(!$session, 404);

        $validated = $request->validated();

        DB::table('sessions')
            ->where('id', $session->id)
            ->update([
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

    private function getEventRooms(int $eventId)
    {
        return DB::table('rooms')
            ->join('channels', 'rooms.channel_id', '=', 'channels.id')
            ->where('channels.event_id', $eventId)
            ->select('rooms.*', 'channels.name as channel_name')
            ->get();
    }

    private function findOrganizerEvent($eventId)
    {
        $event = DB::table('events')
            ->where('id', $eventId)
            ->where('organizer_id', session('organizer_id'))
            ->first();

        abort_if(!$event, 404);
        return $event;
    }
}
