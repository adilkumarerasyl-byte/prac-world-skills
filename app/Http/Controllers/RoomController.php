<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRoomRequest;
use Illuminate\Support\Facades\DB;

class RoomController extends Controller
{
    public function create($eventId)
    {
        $event = $this->findOrganizerEvent($eventId);
        $channels = DB::table('channels')->where('event_id', $event->id)->get();

        return view('rooms.create', compact('event', 'channels'));
    }

    public function store(StoreRoomRequest $request, $eventId)
    {
        $event = $this->findOrganizerEvent($eventId);
        $validated = $request->validated();

        DB::table('rooms')->insert([
            'channel_id' => $validated['channel_id'],
            'name' => $validated['name'],
            'capacity' => $validated['capacity'],
        ]);

        return redirect()
            ->route('events.show', $event->id)
            ->with('success', 'Room successfully created');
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
