<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Session;

class ReportController extends Controller
{
    public function capacity($eventId)
    {
        $event = Event::where('id', $eventId)
            ->where('organizer_id', session('organizer_id'))
            ->first();

        abort_if(!$event, 404);

        $eventRegistrationsCount = $event->registrations()->count();

        $sessions = Session::whereHas('room.channel', fn ($q) => $q->where('event_id', $event->id))
            ->with('room')
            ->withCount('sessionRegistrations')
            ->orderBy('start', 'asc')
            ->get();

        $labels = [];
        $attendees = [];
        $capacities = [];
        $colors = [];

        foreach ($sessions as $session) {
            $count = $session->type === 'workshop'
                ? $session->session_registrations_count
                : $eventRegistrationsCount;

            $labels[] = $session->title;
            $attendees[] = $count;
            $capacities[] = (int) $session->room->capacity;
            $colors[] = $count > $session->room->capacity
                ? 'rgba(235, 115, 115, 0.85)'
                : 'rgba(181, 217, 148, 0.85)';
        }

        return view('reports.capacity', compact('event', 'labels', 'attendees', 'capacities', 'colors'));
    }
}
