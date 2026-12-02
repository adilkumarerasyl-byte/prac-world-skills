<?php

namespace Tests\Unit;

use App\Models\Attendee;
use App\Models\Channel;
use App\Models\Event;
use App\Models\EventRating;
use App\Models\EventTicket;
use App\Models\Organizer;
use App\Models\Registration;
use App\Models\Room;
use App\Models\Session;
use App\Models\SessionRating;
use App\Models\SessionRegistration;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Tests\TestCase;

class ModelsTest extends TestCase
{
    public function test_models_disable_timestamps_and_define_fillable_attributes(): void
    {
        $expectedFillables = [
            Organizer::class => ['name', 'slug', 'email', 'password_hash'],
            Event::class => ['organizer_id', 'name', 'slug', 'date'],
            EventTicket::class => ['event_id', 'name', 'cost', 'special_validity'],
            Channel::class => ['event_id', 'name'],
            Room::class => ['channel_id', 'name', 'capacity'],
            Session::class => ['room_id', 'title', 'description', 'speaker', 'start', 'end', 'type', 'cost'],
            Attendee::class => ['firstname', 'lastname', 'username', 'email', 'registration_code', 'login_token'],
            Registration::class => ['attendee_id', 'ticket_id', 'registration_time'],
            SessionRegistration::class => ['registration_id', 'session_id'],
            EventRating::class => ['attendee_id', 'event_id', 'rating', 'comment', 'rated_at'],
            SessionRating::class => ['attendee_id', 'session_id', 'rating', 'rated_at'],
        ];

        foreach ($expectedFillables as $modelClass => $fillable) {
            $model = new $modelClass();
            $this->assertFalse($model->timestamps, "{$modelClass} should have \$timestamps = false");
            $this->assertSame($fillable, $model->getFillable(), "{$modelClass} fillable mismatch");
        }
    }

    public function test_model_relationships_return_expected_eloquent_relations(): void
    {
        $organizer = new Organizer();
        $this->assertInstanceOf(HasMany::class, $organizer->events());

        $event = new Event();
        $this->assertInstanceOf(BelongsTo::class, $event->organizer());
        $this->assertInstanceOf(HasMany::class, $event->tickets());
        $this->assertInstanceOf(HasMany::class, $event->channels());
        $this->assertInstanceOf(HasManyThrough::class, $event->rooms());
        $this->assertInstanceOf(HasManyThrough::class, $event->registrations());

        $ticket = new EventTicket();
        $this->assertInstanceOf(BelongsTo::class, $ticket->event());
        $this->assertInstanceOf(HasMany::class, $ticket->registrations());

        $channel = new Channel();
        $this->assertInstanceOf(BelongsTo::class, $channel->event());
        $this->assertInstanceOf(HasMany::class, $channel->rooms());

        $room = new Room();
        $this->assertInstanceOf(BelongsTo::class, $room->channel());
        $this->assertInstanceOf(HasMany::class, $room->sessions());

        $session = new Session();
        $this->assertInstanceOf(BelongsTo::class, $session->room());
        $this->assertInstanceOf(HasMany::class, $session->sessionRegistrations());

        $attendee = new Attendee();
        $this->assertInstanceOf(HasMany::class, $attendee->registrations());

        $registration = new Registration();
        $this->assertInstanceOf(BelongsTo::class, $registration->attendee());
        $this->assertInstanceOf(BelongsTo::class, $registration->ticket());
        $this->assertInstanceOf(HasMany::class, $registration->sessionRegistrations());

        $sessionRegistration = new SessionRegistration();
        $this->assertInstanceOf(BelongsTo::class, $sessionRegistration->registration());
        $this->assertInstanceOf(BelongsTo::class, $sessionRegistration->session());
    }
}
