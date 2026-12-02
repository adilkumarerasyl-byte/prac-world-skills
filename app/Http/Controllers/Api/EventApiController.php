<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\TicketValidity;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class EventApiController extends Controller
{
    /**
     * B1a: List all events sorted by date ascending.
     */
    public function index(): JsonResponse
    {
        $rows = DB::table('events')
            ->join('organizers', 'events.organizer_id', '=', 'organizers.id')
            ->select(
                'events.id',
                'events.name',
                'events.slug',
                'events.date',
                'organizers.id as organizer_id',
                'organizers.name as organizer_name',
                'organizers.slug as organizer_slug'
            )
            ->orderBy('events.date', 'asc')
            ->get();

        $events = $rows->map(fn ($row) => [
            'id' => (int) $row->id,
            'name' => $row->name,
            'slug' => $row->slug,
            'date' => $row->date,
            'organizer' => [
                'id' => (int) $row->organizer_id,
                'name' => $row->organizer_name,
                'slug' => $row->organizer_slug,
            ],
        ])->values();

        return response()->json(['events' => $events]);
    }

    /**
     * B2a: Get detailed information for a specific event by organizer and event slug.
     */
    public function show(string $organizerSlug, string $eventSlug): JsonResponse
    {
        $organizer = DB::table('organizers')->where('slug', $organizerSlug)->first();
        if (!$organizer) {
            return response()->json(['message' => 'Organizer not found'], 404);
        }

        $event = DB::table('events')
            ->where('organizer_id', $organizer->id)
            ->where('slug', $eventSlug)
            ->first();

        if (!$event) {
            return response()->json(['message' => 'Event not found'], 404);
        }

        $channels = DB::table('channels')->where('event_id', $event->id)->get();
        $channelIds = $channels->pluck('id')->all();

        $rooms = empty($channelIds)
            ? collect()
            : DB::table('rooms')->whereIn('channel_id', $channelIds)->get();
        $roomIds = $rooms->pluck('id')->all();

        $sessions = empty($roomIds)
            ? collect()
            : DB::table('sessions')
                ->whereIn('room_id', $roomIds)
                ->orderBy('start', 'asc')
                ->get();

        $sessionsByRoom = $sessions->groupBy('room_id');
        $roomsByChannel = $rooms->groupBy('channel_id');

        $formattedChannels = $channels->map(function ($channel) use ($roomsByChannel, $sessionsByRoom) {
            $channelRooms = $roomsByChannel->get($channel->id, collect());

            return [
                'id' => (int) $channel->id,
                'name' => $channel->name,
                'rooms' => $channelRooms->map(function ($room) use ($sessionsByRoom) {
                    $roomSessions = $sessionsByRoom->get($room->id, collect());

                    return [
                        'id' => (int) $room->id,
                        'name' => $room->name,
                        'sessions' => $roomSessions->map(fn ($session) => [
                            'id' => (int) $session->id,
                            'title' => $session->title,
                            'description' => $session->description,
                            'speaker' => $session->speaker,
                            'start' => $session->start,
                            'end' => $session->end,
                            'type' => $session->type,
                            'cost' => $session->cost !== null ? (float) $session->cost : null,
                        ])->values(),
                    ];
                })->values(),
            ];
        })->values();

        $tickets = DB::table('event_tickets')->where('event_id', $event->id)->get();
        $soldCounts = DB::table('registrations')
            ->whereIn('ticket_id', $tickets->pluck('id')->all() ?: [0])
            ->select('ticket_id', DB::raw('COUNT(*) as total'))
            ->groupBy('ticket_id')
            ->pluck('total', 'ticket_id');

        $formattedTickets = $tickets->map(function ($ticket) use ($soldCounts) {
            $sold = (int) ($soldCounts[$ticket->id] ?? 0);

            return [
                'id' => (int) $ticket->id,
                'name' => $ticket->name,
                'description' => TicketValidity::description($ticket->special_validity),
                'cost' => (float) $ticket->cost,
                'available' => TicketValidity::isAvailable($ticket->special_validity, $sold),
            ];
        })->values();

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
