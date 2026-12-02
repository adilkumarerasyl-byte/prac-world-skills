<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RoomController extends Controller
{
    public function create($eventId)
    {
        $event = $this->findOrganizerEvent($eventId);
        $channels = DB::table('channels')->where('event_id', $event->id)->get();

        return view('rooms.create', compact('event', 'channels'));
    }

    public function store(Request $request, $eventId)
    {
        $event = $this->findOrganizerEvent($eventId);
        $channelIds = DB::table('channels')->where('event_id', $event->id)->pluck('id')->all();

        $validated = $request->validate([
            'name' => 'required|string',
            'channel_id' => 'required|integer|in:' . implode(',', $channelIds ?: [0]),
            'capacity' => 'required|integer|min:1',
        ]);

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
