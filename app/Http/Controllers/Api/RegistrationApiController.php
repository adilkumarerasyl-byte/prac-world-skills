<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreRegistrationRequest;
use App\Support\TicketValidity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RegistrationApiController extends Controller
{
    /**
     * B4a: Register the authenticated attendee for an event.
     */
    public function store(StoreRegistrationRequest $request, string $organizerSlug, string $eventSlug): JsonResponse
    {
        $validated = $request->validated();
        $attendee = $this->resolveAttendee($request);
        if (!$attendee) {
            return response()->json(['message' => 'User not logged in'], 401);
        }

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

        $alreadyRegistered = DB::table('registrations')
            ->join('event_tickets', 'registrations.ticket_id', '=', 'event_tickets.id')
            ->where('registrations.attendee_id', $attendee->id)
            ->where('event_tickets.event_id', $event->id)
            ->exists();

        if ($alreadyRegistered) {
            return response()->json(['message' => 'User already registered'], 401);
        }

        $ticketId = $validated['ticket_id'] ?? null;
        $ticket = $ticketId
            ? DB::table('event_tickets')
                ->where('id', $ticketId)
                ->where('event_id', $event->id)
                ->first()
            : null;

        $soldCount = $ticket
            ? DB::table('registrations')->where('ticket_id', $ticket->id)->count()
            : 0;

        if (!$ticket || !TicketValidity::isAvailable($ticket->special_validity, $soldCount)) {
            return response()->json(['message' => 'Ticket is no longer available'], 401);
        }

        $registrationId = DB::table('registrations')->insertGetId([
            'attendee_id' => $attendee->id,
            'ticket_id' => $ticket->id,
            'registration_time' => now(),
        ]);

        $sessionIds = $validated['session_ids'] ?? null;
        if (is_array($sessionIds) && !empty($sessionIds)) {
            $validSessionIds = DB::table('sessions')
                ->join('rooms', 'sessions.room_id', '=', 'rooms.id')
                ->join('channels', 'rooms.channel_id', '=', 'channels.id')
                ->where('channels.event_id', $event->id)
                ->whereIn('sessions.id', $sessionIds)
                ->pluck('sessions.id')
                ->all();

            foreach ($validSessionIds as $sessionId) {
                DB::table('session_registrations')->insert([
                    'registration_id' => $registrationId,
                    'session_id' => $sessionId,
                ]);
            }
        }

        return response()->json(['message' => 'Registration successful']);
    }

    /**
     * B4b: Get all registrations for the authenticated attendee, ordered by registration id ascending.
     */
    public function index(Request $request): JsonResponse
    {
        $attendee = $this->resolveAttendee($request);
        if (!$attendee) {
            return response()->json(['message' => 'User not logged in'], 401);
        }

        $rows = DB::table('registrations')
            ->join('event_tickets', 'registrations.ticket_id', '=', 'event_tickets.id')
            ->join('events', 'event_tickets.event_id', '=', 'events.id')
            ->join('organizers', 'events.organizer_id', '=', 'organizers.id')
            ->where('registrations.attendee_id', $attendee->id)
            ->select(
                'registrations.id as registration_id',
                'events.id as event_id',
                'events.name as event_name',
                'events.slug as event_slug',
                'events.date as event_date',
                'organizers.id as organizer_id',
                'organizers.name as organizer_name',
                'organizers.slug as organizer_slug'
            )
            ->orderBy('registrations.id', 'asc')
            ->get();

        $registrationIds = $rows->pluck('registration_id')->all();
        $sessionMap = empty($registrationIds)
            ? collect()
            : DB::table('session_registrations')
                ->whereIn('registration_id', $registrationIds)
                ->get()
                ->groupBy('registration_id');

        $registrations = $rows->map(function ($row) use ($sessionMap) {
            $sessions = $sessionMap->get($row->registration_id, collect());

            return [
                'event' => [
                    'id' => (int) $row->event_id,
                    'name' => $row->event_name,
                    'slug' => $row->event_slug,
                    'date' => $row->event_date,
                    'organizer' => [
                        'id' => (int) $row->organizer_id,
                        'name' => $row->organizer_name,
                        'slug' => $row->organizer_slug,
                    ],
                ],
                'session_ids' => $sessions->pluck('session_id')->map(fn ($id) => (int) $id)->values(),
            ];
        })->values();

        return response()->json(['registrations' => $registrations]);
    }

    private function resolveAttendee(Request $request): ?object
    {
        $token = (string) ($request->query('token') ?? $request->input('token', ''));
        if ($token === '') {
            return null;
        }

        return DB::table('attendees')->where('login_token', $token)->first();
    }
}
