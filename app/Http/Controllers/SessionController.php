<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SessionController extends Controller
{
    public function create($eventId)
    {
        $event = $this->findOrganizerEvent($eventId);
        $rooms = $this->getEventRooms($event->id);

        return view('sessions.create', compact('event', 'rooms'));
    }

    public function store(Request $request, $eventId)
    {
        $event = $this->findOrganizerEvent($eventId);
        $rooms = $this->getEventRooms($event->id);

        $validated = $this->validateSession($request, $rooms->pluck('id')->all());

        if ($this->hasOverlap($validated['room_id'], $validated['start'], $validated['end'])) {
            return back()
                ->withInput()
                ->withErrors(['room_id' => 'Room already booked during this time']);
        }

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

    public function update(Request $request, $eventId, $sessionId)
    {
        $event = $this->findOrganizerEvent($eventId);
        $rooms = $this->getEventRooms($event->id);

        $session = DB::table('sessions')
            ->where('id', $sessionId)
            ->whereIn('room_id', $rooms->pluck('id')->all())
            ->first();

        abort_if(!$session, 404);

        $validated = $this->validateSession($request, $rooms->pluck('id')->all());

        if ($this->hasOverlap($validated['room_id'], $validated['start'], $validated['end'], $session->id)) {
            return back()
                ->withInput()
                ->withErrors(['room_id' => 'Room already booked during this time']);
        }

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

    private function validateSession(Request $request, array $roomIds): array
    {
        return $request->validate([
            'type' => 'required|in:talk,workshop',
            'title' => 'required|string',
            'speaker' => 'required|string',
            'room_id' => 'required|integer|in:' . implode(',', $roomIds ?: [0]),
            'cost' => 'nullable|numeric|min:0',
            'start' => 'required|date_format:Y-m-d H:i',
            'end' => 'required|date_format:Y-m-d H:i|after:start',
            'description' => 'required|string',
        ]);
    }

    private function hasOverlap(int $roomId, string $start, string $end, ?int $ignoreId = null): bool
    {
        return DB::table('sessions')
            ->where('room_id', $roomId)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->where('start', '<', $end . ':00')
            ->where('end', '>', $start . ':00')
            ->exists();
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
