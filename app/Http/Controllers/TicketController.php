<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TicketController extends Controller
{
    public function create($eventId)
    {
        $event = $this->findOrganizerEvent($eventId);
        return view('tickets.create', compact('event'));
    }

    public function store(Request $request, $eventId)
    {
        $event = $this->findOrganizerEvent($eventId);

        $rules = [
            'name' => 'required|string',
            'cost' => 'required|numeric|min:0',
            'special_validity' => 'nullable|in:amount,date',
        ];

        if ($request->input('special_validity') === 'amount') {
            $rules['amount'] = 'required|integer|min:1';
        } elseif ($request->input('special_validity') === 'date') {
            $rules['valid_until'] = 'required|date_format:Y-m-d H:i';
        }

        $validated = $request->validate($rules);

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

        DB::table('event_tickets')->insert([
            'event_id' => $event->id,
            'name' => $validated['name'],
            'cost' => $validated['cost'],
            'special_validity' => $specialValidity,
        ]);

        return redirect()
            ->route('events.show', $event->id)
            ->with('success', 'Ticket successfully created');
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
