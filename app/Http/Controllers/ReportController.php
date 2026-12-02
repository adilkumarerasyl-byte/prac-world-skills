<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function capacity($eventId)
    {
        $event = DB::table('events')
            ->where('id', $eventId)
            ->where('organizer_id', session('organizer_id'))
            ->first();

        abort_if(!$event, 404);

        $eventRegistrationsCount = DB::table('registrations')
            ->join('event_tickets', 'registrations.ticket_id', '=', 'event_tickets.id')
            ->where('event_tickets.event_id', $event->id)
            ->count();

        $sessions = DB::table('sessions')
            ->join('rooms', 'sessions.room_id', '=', 'rooms.id')
            ->join('channels', 'rooms.channel_id', '=', 'channels.id')
            ->where('channels.event_id', $event->id)
            ->select('sessions.id', 'sessions.title', 'sessions.type', 'rooms.capacity')
            ->orderBy('sessions.start', 'asc')
            ->get();

        $labels = [];
        $attendees = [];
        $capacities = [];
        $colors = [];

        foreach ($sessions as $session) {
            $count = $session->type === 'workshop'
                ? DB::table('session_registrations')->where('session_id', $session->id)->count()
                : $eventRegistrationsCount;

            $labels[] = $session->title;
            $attendees[] = $count;
            $capacities[] = (int) $session->capacity;
            $colors[] = $count > $session->capacity
                ? 'rgba(235, 115, 115, 0.85)'
                : 'rgba(181, 217, 148, 0.85)';
        }

        return view('reports.capacity', compact('event', 'labels', 'attendees', 'capacities', 'colors'));
    }
}
