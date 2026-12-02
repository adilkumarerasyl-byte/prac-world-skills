<?php

namespace App\Http\Controllers;

use App\Http\Requests\EventRequest;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class EventController extends Controller
{
    public function index()
    {
        $organizerId = session('organizer_id');

        $events = DB::table('events')
            ->where('organizer_id', $organizerId)
            ->orderBy('date', 'asc')
            ->get()
            ->map(function ($event) {
                $event->registrations_count = DB::table('registrations')
                    ->join('event_tickets', 'registrations.ticket_id', '=', 'event_tickets.id')
                    ->where('event_tickets.event_id', $event->id)
                    ->count();

                return $event;
            });

        return view('events.index', compact('events'));
    }

    public function create()
    {
        return view('events.create');
    }

    public function store(EventRequest $request)
    {
        $organizerId = session('organizer_id');
        $validated = $request->validated();

        $eventId = DB::table('events')->insertGetId([
            'organizer_id' => $organizerId,
            'name' => $validated['name'],
            'slug' => $validated['slug'],
            'date' => $validated['date'],
        ]);

        return redirect()
            ->route('events.show', $eventId)
            ->with('success', 'Event successfully created');
    }

    public function show($eventId)
    {
        $event = $this->findOrganizerEvent($eventId);

        $tickets = DB::table('event_tickets')
            ->where('event_id', $event->id)
            ->get()
            ->map(function ($ticket) {
                $ticket->validity_text = $this->formatValidity($ticket->special_validity);
                return $ticket;
            });

        $channels = DB::table('channels')
            ->where('event_id', $event->id)
            ->get();

        $channelIds = $channels->pluck('id')->all();

        $rooms = empty($channelIds)
            ? collect()
            : DB::table('rooms')
                ->join('channels', 'rooms.channel_id', '=', 'channels.id')
                ->whereIn('rooms.channel_id', $channelIds)
                ->select('rooms.*', 'channels.name as channel_name')
                ->get();

        $roomIds = $rooms->pluck('id')->all();

        $sessions = empty($roomIds)
            ? collect()
            : DB::table('sessions')
                ->join('rooms', 'sessions.room_id', '=', 'rooms.id')
                ->join('channels', 'rooms.channel_id', '=', 'channels.id')
                ->whereIn('sessions.room_id', $roomIds)
                ->select(
                    'sessions.*',
                    'rooms.name as room_name',
                    'channels.name as channel_name',
                    'channels.id as channel_id'
                )
                ->orderBy('sessions.start', 'asc')
                ->get();

        $channels = $channels->map(function ($channel) use ($rooms, $sessions) {
            $channel->rooms_count = $rooms->where('channel_id', $channel->id)->count();
            $channel->sessions_count = $sessions->where('channel_id', $channel->id)->count();
            return $channel;
        });

        return view('events.show', compact('event', 'tickets', 'sessions', 'channels', 'rooms'));
    }

    public function edit($eventId)
    {
        $event = $this->findOrganizerEvent($eventId);

        return view('events.edit', compact('event'));
    }

    public function update(EventRequest $request, $eventId)
    {
        $event = $this->findOrganizerEvent($eventId);
        $validated = $request->validated();

        DB::table('events')
            ->where('id', $event->id)
            ->update([
                'name' => $validated['name'],
                'slug' => $validated['slug'],
                'date' => $validated['date'],
            ]);

        return redirect()
            ->route('events.show', $event->id)
            ->with('success', 'Event successfully updated');
    }

    private function findOrganizerEvent($eventId)
    {
        $event = DB::table('events')
            ->where('id', $eventId)
            ->where('organizer_id', session('organizer_id'))
            ->first();

        if (!$event) {
            abort(404);
        }

        return $event;
    }

    private function formatValidity(?string $specialValidity): ?string
    {
        if (!$specialValidity) {
            return null;
        }

        $data = json_decode($specialValidity, true);
        if (!is_array($data) || empty($data['type'])) {
            return null;
        }

        if ($data['type'] === 'date' && !empty($data['date'])) {
            return 'Available until ' . Carbon::parse($data['date'])->format('F j, Y');
        }

        if ($data['type'] === 'amount' && isset($data['amount'])) {
            return $data['amount'] . ' tickets available';
        }

        return null;
    }
}