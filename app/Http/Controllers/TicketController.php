<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTicketRequest;
use App\Models\Event;
use App\Models\EventTicket;

class TicketController extends Controller
{
    public function create($eventId)
    {
        $event = $this->findOrganizerEvent($eventId);
        return view('tickets.create', compact('event'));
    }

    public function store(StoreTicketRequest $request, $eventId)
    {
        $event = $this->findOrganizerEvent($eventId);
        $validated = $request->validated();

        $specialValidity = null;
        if ($request->input('special_validity') === 'amount') {
            $specialValidity = json_encode([
                'type' => 'amount',
                'amount' => (int) $validated['amount'],
            ]);
        } elseif ($request->input('special_validity') === 'date') {
            $specialValidity = json_encode([
                'type' => 'date',
                'date' => $validated['valid_until'],
            ]);
        }

        EventTicket::create([
            'event_id' => $event->id,
            'name' => $validated['name'],
            'cost' => $validated['cost'],
            'special_validity' => $specialValidity,
        ]);

        return redirect()
            ->route('events.show', $event->id)
            ->with('success', 'Ticket successfully created');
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
