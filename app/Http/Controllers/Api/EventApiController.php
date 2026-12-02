<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Organizer;
use App\Support\TicketValidity;
use Illuminate\Http\JsonResponse;

class EventApiController extends Controller
{
    /**
     * B1a: List all events sorted by date ascending.
     */
    public function index(): JsonResponse
    {
        $events = Event::with('organizer')
            ->orderBy('date', 'asc')
            ->get()
            ->map(fn (Event $event) => [
                'id' => (int) $event->id,
                'name' => $event->name,
                'slug' => $event->slug,
                'date' => $event->date,
                'organizer' => [
                    'id' => (int) $event->organizer->id,
                    'name' => $event->organizer->name,
                    'slug' => $event->organizer->slug,
                ],
            ])
            ->values();

        return response()->json(['events' => $events]);
    }

    /**
     * B2a: Get detailed information for a specific event by organizer and event slug.
     */
    public function show(string $organizerSlug, string $eventSlug): JsonResponse
    {
        $organizer = Organizer::where('slug', $organizerSlug)->first();
        if (!$organizer) {
            return response()->json(['message' => 'Organizer not found'], 404);
        }

        $event = Event::where('organizer_id', $organizer->id)
            ->where('slug', $eventSlug)
            ->with([
                'channels.rooms.sessions' => fn ($q) => $q->orderBy('start', 'asc'),
                'tickets' => fn ($q) => $q->withCount('registrations'),
            ])
            ->first();

        if (!$event) {
            return response()->json(['message' => 'Event not found'], 404);
        }

        $formattedChannels = $event->channels->map(fn ($channel) => [
            'id' => (int) $channel->id,
            'name' => $channel->name,
            'rooms' => $channel->rooms->map(fn ($room) => [
                'id' => (int) $room->id,
                'name' => $room->name,
                'sessions' => $room->sessions->map(fn ($session) => [
                    'id' => (int) $session->id,
                    'title' => $session->title,
                    'description' => $session->description,
                    'speaker' => $session->speaker,
                    'start' => $session->start,
                    'end' => $session->end,
                    'type' => $session->type,
                    'cost' => $session->cost !== null ? (float) $session->cost : null,
                ])->values(),
            ])->values(),
        ])->values();

        $formattedTickets = $event->tickets->map(fn ($ticket) => [
            'id' => (int) $ticket->id,
            'name' => $ticket->name,
            'description' => TicketValidity::description($ticket->special_validity),
            'cost' => (float) $ticket->cost,
            'available' => TicketValidity::isAvailable($ticket->special_validity, (int) $ticket->registrations_count),
        ])->values();

        return response()->json([
            'id' => (int) $event->id,
            'name' => $event->name,
            'slug' => $event->slug,
            'date' => $event->date,
            'channels' => $formattedChannels,
            'tickets' => $formattedTickets,
        ]);
    }
}
