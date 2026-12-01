<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SessionController extends Controller
{
    public function create($eventId)
    {
        $event =$this->findOrganizerEvent($eventId);$rooms = $this->getEventRooms($event->id);

        return view('sessions.create', compact('event', 'rooms'));
    }

    public function store(Request $request,$eventId)
    {
        $event =$this->findOrganizerEvent($eventId);$rooms = $this->getEventRooms($event->id);

        $validated =$this->validateSession($request,$rooms->pluck('id')->all());

        if ($this->hasOverlap($validated['room_id'], $validated['start'],$validated['end'])) {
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
            'end' => $validated['end'] . ':00', 'type' =>$validated['type'],
            'cost' => $validated['cost'] !== null && $validated['cost'] !== '' ?$validated['cost'] : null,
        ]);

        return redirect()
            ->route('events.show', $event->id)
            ->with('success', 'Session successfully created');
    }

    public function edit($eventId,$sessionId)
    {
        $event =$this->findOrganizerEvent($eventId);$rooms = $this->getEventRooms($event->id);

        $session = DB::table('sessions')
            ->where('id', $sessionId)
            ->whereIn('room_id', $rooms->pluck('id')->all())
            ->first();

        abort_if(!$session, 404);

        return view('sessions.edit', compact('event', 'rooms', 'session'));
    }

    public function update(Request $request, $eventId,$sessionId)
    {
        $event =$this->findOrganizerEvent($eventId);$rooms = $this->getEventRooms($event->id);

        $session = DB::table('sessions')
            ->where('id', $sessionId)
            ->whereIn('room_id', $rooms->pluck('id')->
# --- ФИЧА A3: БИЛЕТЫ ---
New-Item -ItemType Directory -Force -Path "resources/views/tickets" | Out-Null

@'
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
