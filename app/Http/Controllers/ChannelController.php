<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreChannelRequest;
use App\Models\Channel;
use App\Models\Event;

class ChannelController extends Controller
{
    public function create($eventId)
    {
        $event = $this->findOrganizerEvent($eventId);
        return view('channels.create', compact('event'));
    }

    public function store(StoreChannelRequest $request, $eventId)
    {
        $event = $this->findOrganizerEvent($eventId);
        $validated = $request->validated();

        Channel::create([
            'event_id' => $event->id,
            'name' => $validated['name'],
        ]);

        return redirect()
            ->route('events.show', $event->id)
            ->with('success', 'Channel successfully created');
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
