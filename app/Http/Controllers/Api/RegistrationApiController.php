<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreRegistrationRequest;
use App\Models\Attendee;
use App\Models\Event;
use App\Models\EventTicket;
use App\Models\Organizer;
use App\Models\Registration;
use App\Models\Session;
use App\Models\SessionRegistration;
use App\Support\TicketValidity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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

        $organizer = Organizer::where('slug', $organizerSlug)->first();
        if (!$organizer) {
            return response()->json(['message' => 'Organizer not found'], 404);
        }

        $event = Event::where('organizer_id', $organizer->id)
            ->where('slug', $eventSlug)
            ->first();

        if (!$event) {
            return response()->json(['message' => 'Event not found'], 404);
        }

        $alreadyRegistered = Registration::where('attendee_id', $attendee->id)
            ->whereHas('ticket', fn ($q) => $q->where('event_id', $event->id))
            ->exists();

        if ($alreadyRegistered) {
            return response()->json(['message' => 'User already registered'], 401);
        }

        $ticketId = $validated['ticket_id'] ?? null;
        $ticket = $ticketId
            ? EventTicket::where('id', $ticketId)
                ->where('event_id', $event->id)
                ->withCount('registrations')
                ->first()
            : null;

        if (!$ticket || !TicketValidity::isAvailable($ticket->special_validity, (int) $ticket->registrations_count)) {
            return response()->json(['message' => 'Ticket is no longer available'], 401);
        }

        $registration = Registration::create([
            'attendee_id' => $attendee->id,
            'ticket_id' => $ticket->id,
            'registration_time' => now(),
        ]);

        $sessionIds = $validated['session_ids'] ?? null;
        if (is_array($sessionIds) && !empty($sessionIds)) {
            $validSessionIds = Session::whereIn('id', $sessionIds)
                ->whereHas('room.channel', fn ($q) => $q->where('event_id', $event->id))
                ->pluck('id');

            foreach ($validSessionIds as $sessionId) {
                SessionRegistration::create([
                    'registration_id' => $registration->id,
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

        $registrations = Registration::where('attendee_id', $attendee->id)
            ->with(['ticket.event.organizer', 'sessionRegistrations'])
            ->orderBy('id', 'asc')
            ->get()
            ->map(function (Registration $registration) {
                $event = $registration->ticket->event;

                return [
                    'event' => [
                        'id' => (int) $event->id,
                        'name' => $event->name,
                        'slug' => $event->slug,
                        'date' => $event->date,
                        'organizer' => [
                            'id' => (int) $event->organizer->id,
                            'name' => $event->organizer->name,
                            'slug' => $event->organizer->slug,
                        ],
                    ],
                    'session_ids' => $registration->sessionRegistrations
                        ->pluck('session_id')
                        ->map(fn ($id) => (int) $id)
                        ->values(),
                ];
            })
            ->values();

        return response()->json(['registrations' => $registrations]);
    }

    private function resolveAttendee(Request $request): ?Attendee
    {
        $token = (string) ($request->query('token') ?? $request->input('token', ''));
        if ($token === '') {
            return null;
        }

        return Attendee::where('login_token', $token)->first();
    }
}
