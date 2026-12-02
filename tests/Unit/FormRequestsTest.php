<?php

namespace Tests\Unit;

use App\Http\Requests\Api\AttendeeLoginRequest;
use App\Http\Requests\Api\StoreRegistrationRequest;
use App\Http\Requests\EventRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\SessionRequest;
use App\Http\Requests\StoreChannelRequest;
use App\Http\Requests\StoreRoomRequest;
use App\Http\Requests\StoreTicketRequest;
use Tests\TestCase;

class FormRequestsTest extends TestCase
{
    public function test_all_form_requests_authorize_requests(): void
    {
        $requests = [
            new LoginRequest(),
            new EventRequest(),
            new StoreTicketRequest(),
            new StoreChannelRequest(),
            new StoreRoomRequest(),
            new SessionRequest(),
            new AttendeeLoginRequest(),
            new StoreRegistrationRequest(),
        ];

        foreach ($requests as $request) {
            $this->assertTrue($request->authorize(), get_class($request) . ' should authorize');
        }
    }

    public function test_standard_form_request_rules_keys(): void
    {
        $this->assertSame(['email', 'password'], array_keys((new LoginRequest())->rules()));
        $this->assertSame(['name'], array_keys((new StoreChannelRequest())->rules()));
        $this->assertSame(['lastname', 'registration_code'], array_keys((new AttendeeLoginRequest())->rules()));
        $this->assertSame(['ticket_id', 'session_ids', 'session_ids.*'], array_keys((new StoreRegistrationRequest())->rules()));
    }

    public function test_store_ticket_request_rules_depend_on_special_validity(): void
    {
        $noneRequest = StoreTicketRequest::create('/events/1/tickets', 'POST', []);
        $this->assertSame(['name', 'cost', 'special_validity'], array_keys($noneRequest->rules()));

        $amountRequest = StoreTicketRequest::create('/events/1/tickets', 'POST', ['special_validity' => 'amount']);
        $this->assertSame(['name', 'cost', 'special_validity', 'amount'], array_keys($amountRequest->rules()));

        $dateRequest = StoreTicketRequest::create('/events/1/tickets', 'POST', ['special_validity' => 'date']);
        $this->assertSame(['name', 'cost', 'special_validity', 'valid_until'], array_keys($dateRequest->rules()));
    }

    public function test_event_request_messages_match_specification(): void
    {
        $messages = (new EventRequest())->messages();

        $this->assertSame('Name is required.', $messages['name.required']);
        $this->assertSame('Slug is already used', $messages['slug.unique']);
        $this->assertSame("Slug must not be empty and only contain a-z, 0-9 and '-'", $messages['slug.required']);
        $this->assertSame("Slug must not be empty and only contain a-z, 0-9 and '-'", $messages['slug.regex']);
    }
}
