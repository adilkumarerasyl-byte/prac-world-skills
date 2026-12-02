<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ChannelController extends Controller
{
    public function create($eventId)
    {
        $event = $this->findOrganizerEvent($eventId);
        return view('channels.create', compact('event'));
    }

    public function store(Request $request, $eventId)
    {
        $event = $this->findOrganizerEvent($eventId);

        $validated = $request->validate([
            'name' => 'required|string',
        ]);

        DB::table('channels')->insert([
            'event_id' => $event->id,
            'name' => $validated['name'],
        ]);

        return redirect()
            ->route('events.show', $event->id)
            ->with('success', 'Channel successfully created');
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
