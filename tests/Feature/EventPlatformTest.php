<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EventPlatformTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createDumpTables();
    }

    private function createDumpTables(): void
    {
        Schema::create('organizers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug');
            $table->string('email');
            $table->string('password_hash');
        });

        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->integer('organizer_id');
            $table->string('name');
            $table->string('slug');
            $table->date('date');
        });

        Schema::create('event_tickets', function (Blueprint $table) {
            $table->id();
            $table->integer('event_id');
            $table->string('name');
            $table->decimal('cost', 10, 2);
            $table->string('special_validity')->nullable();
        });

        Schema::create('channels', function (Blueprint $table) {
            $table->id();
            $table->integer('event_id');
            $table->string('name');
        });

        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->integer('channel_id');
            $table->string('name');
            $table->integer('capacity');
        });

        Schema::dropIfExists('sessions');
        Schema::create('sessions', function (Blueprint $table) {
            $table->id();
            $table->integer('room_id');
            $table->string('title');
            $table->text('description');
            $table->string('speaker');
            $table->dateTime('start');
            $table->dateTime('end');
            $table->string('type');
            $table->decimal('cost', 10, 2)->nullable();
        });

        Schema::create('attendees', function (Blueprint $table) {
            $table->id();
            $table->string('firstname');
            $table->string('lastname');
            $table->string('username');
            $table->string('email');
            $table->string('registration_code');
            $table->string('login_token')->nullable();
        });

        Schema::create('registrations', function (Blueprint $table) {
            $table->id();
            $table->integer('attendee_id');
            $table->integer('ticket_id');
            $table->dateTime('registration_time');
        });

        Schema::create('session_registrations', function (Blueprint $table) {
            $table->id();
            $table->integer('registration_id');
            $table->integer('session_id');
        });
    }

    public function test_rating_tables_exist_with_expected_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('event_ratings', [
            'id', 'attendee_id', 'event_id', 'rating', 'comment', 'rated_at',
        ]));

        $this->assertTrue(Schema::hasColumns('session_ratings', [
            'id', 'attendee_id', 'session_id', 'rating', 'rated_at',
        ]));
    }

    public function test_organizer_login_logout_and_multitenancy(): void
    {
        $org1Id = DB::table('organizers')->insertGetId([
            'name' => 'WorldSkills',
            'slug' => 'worldskills',
            'email' => 'demo1@worldskills.org',
            'password_hash' => Hash::make('demopass1'),
        ]);

        $org2Id = DB::table('organizers')->insertGetId([
            'name' => 'OtherOrg',
            'slug' => 'other-org',
            'email' => 'demo2@worldskills.org',
            'password_hash' => Hash::make('demopass2'),
        ]);

        $org2EventId = DB::table('events')->insertGetId([
            'organizer_id' => $org2Id,
            'name' => 'Secret Event',
            'slug' => 'secret-event',
            'date' => '2026-10-01',
        ]);

        // Invalid login
        $this->post('/login', [
            'email' => 'demo1@worldskills.org',
            'password' => 'wrong',
        ])->assertSessionHasErrors('login');

        // Valid login
        $this->post('/login', [
            'email' => 'demo1@worldskills.org',
            'password' => 'demopass1',
        ])->assertRedirect('/events');

        // Cannot access another organizer's event
        $this->get('/events/' . $org2EventId)->assertStatus(404);

        // Create event for org1
        $this->post('/events', [
            'name' => 'WS Conf',
            'slug' => 'ws-conf',
            'date' => '2026-11-15',
        ])->assertSessionHas('success', 'Event successfully created');

        $this->assertDatabaseHas('events', [
            'organizer_id' => $org1Id,
            'slug' => 'ws-conf',
        ]);

        // Logout
        $this->post('/logout')->assertRedirect('/login');
        $this->get('/events')->assertRedirect('/login');
    }

    public function test_api_b1_b2_b3_b4_full_flow(): void
    {
        $orgId = DB::table('organizers')->insertGetId([
            'name' => 'WorldSkills',
            'slug' => 'worldskills',
            'email' => 'demo1@worldskills.org',
            'password_hash' => Hash::make('demopass1'),
        ]);

        $event1Id = DB::table('events')->insertGetId([
            'organizer_id' => $orgId,
            'name' => 'Later Event',
            'slug' => 'later-event',
            'date' => '2027-05-10',
        ]);

        $event2Id = DB::table('events')->insertGetId([
            'organizer_id' => $orgId,
            'name' => 'Earlier Event',
            'slug' => 'earlier-event',
            'date' => '2027-01-10',
        ]);

        $channelId = DB::table('channels')->insertGetId([
            'event_id' => $event2Id,
            'name' => 'Main',
        ]);

        $roomId = DB::table('rooms')->insertGetId([
            'channel_id' => $channelId,
            'name' => 'Room A',
            'capacity' => 100,
        ]);

        $sessionId = DB::table('sessions')->insertGetId([
            'room_id' => $roomId,
            'title' => 'Hands-on Workshop',
            'description' => 'Learn Laravel',
            'speaker' => 'Jane Doe',
            'start' => '2027-01-10 10:00:00',
            'end' => '2027-01-10 11:00:00',
            'type' => 'workshop',
            'cost' => 50,
        ]);

        $validTicketId = DB::table('event_tickets')->insertGetId([
            'event_id' => $event2Id,
            'name' => 'Early Bird',
            'cost' => 199.99,
            'special_validity' => json_encode(['type' => 'date', 'date' => '2027-01-01']),
        ]);

        $limitedTicketId = DB::table('event_tickets')->insertGetId([
            'event_id' => $event2Id,
            'name' => 'VIP',
            'cost' => 400,
            'special_validity' => json_encode(['type' => 'amount', 'amount' => 1]),
        ]);

        $expiredTicketId = DB::table('event_tickets')->insertGetId([
            'event_id' => $event2Id,
            'name' => 'Expired',
            'cost' => 100,
            'special_validity' => json_encode(['type' => 'date', 'date' => '2020-01-01']),
        ]);

        DB::table('attendees')->insert([
            'firstname' => 'John',
            'lastname' => 'Smith',
            'username' => 'jsmith',
            'email' => 'john@example.com',
            'registration_code' => '123456',
            'login_token' => null,
        ]);

        // B1a: Events sorted by date ascending
        $b1 = $this->getJson('/api/v1/events')->assertStatus(200);
        $this->assertEquals('earlier-event', $b1->json('events.0.slug'));
        $this->assertEquals('later-event', $b1->json('events.1.slug'));
        $this->assertEquals('worldskills', $b1->json('events.0.organizer.slug'));

        // B2a: Organizer/Event not found
        $this->getJson('/api/v1/organizers/unknown/events/earlier-event')
            ->assertStatus(404)
            ->assertExactJson(['message' => 'Organizer not found']);

        $this->getJson('/api/v1/organizers/worldskills/events/unknown')
            ->assertStatus(404)
            ->assertExactJson(['message' => 'Event not found']);

        // B2a: Event detail
        $b2 = $this->getJson('/api/v1/organizers/worldskills/events/earlier-event')->assertStatus(200);
        $b2->assertJsonPath('channels.0.rooms.0.sessions.0.title', 'Hands-on Workshop');
        $b2->assertJsonPath('tickets.0.description', 'Available until January 1, 2027');
        $b2->assertJsonPath('tickets.0.available', true);
        $b2->assertJsonPath('tickets.1.description', '1 tickets available');
        $b2->assertJsonPath('tickets.2.available', false);

        // B3a: Invalid login
        $this->postJson('/api/v1/login', [
            'lastname' => 'Smith',
            'registration_code' => '000000',
        ])->assertStatus(401)->assertExactJson(['message' => 'Invalid login']);

        // B3a: Valid login
        $expectedToken = md5('jsmith');
        $this->postJson('/api/v1/login', [
            'lastname' => 'Smith',
            'registration_code' => '123456',
        ])->assertStatus(200)->assertExactJson([
            'firstname' => 'John',
            'lastname' => 'Smith',
            'username' => 'jsmith',
            'email' => 'john@example.com',
            'token' => $expectedToken,
        ]);

        // B4a: Unauthenticated registration
        $this->postJson('/api/v1/organizers/worldskills/events/earlier-event/registration?token=bad', [
            'ticket_id' => $validTicketId,
        ])->assertStatus(401)->assertExactJson(['message' => 'User not logged in']);

        // B4a: Expired ticket
        $this->postJson('/api/v1/organizers/worldskills/events/earlier-event/registration?token=' . $expectedToken, [
            'ticket_id' => $expiredTicketId,
        ])->assertStatus(401)->assertExactJson(['message' => 'Ticket is no longer available']);

        // B4a: Successful registration with session_ids
        $this->postJson('/api/v1/organizers/worldskills/events/earlier-event/registration?token=' . $expectedToken, [
            'ticket_id' => $limitedTicketId,
            'session_ids' => [$sessionId],
        ])->assertStatus(200)->assertExactJson(['message' => 'Registration successful']);

        // B4a: Duplicate registration
        $this->postJson('/api/v1/organizers/worldskills/events/earlier-event/registration?token=' . $expectedToken, [
            'ticket_id' => $validTicketId,
        ])->assertStatus(401)->assertExactJson(['message' => 'User already registered']);

        // B4b: Get registrations
        $this->getJson('/api/v1/registrations?token=' . $expectedToken)
            ->assertStatus(200)
            ->assertJsonPath('registrations.0.event.slug', 'earlier-event')
            ->assertJsonPath('registrations.0.session_ids', [$sessionId]);

        // B3b: Logout
        $this->postJson('/api/v1/logout?token=invalid')
            ->assertStatus(401)
            ->assertExactJson(['message' => 'Invalid token']);

        $this->postJson('/api/v1/logout?token=' . $expectedToken)
            ->assertStatus(200)
            ->assertExactJson(['message' => 'Logout success']);

        // Token is now invalid
        $this->getJson('/api/v1/registrations?token=' . $expectedToken)
            ->assertStatus(401)
            ->assertExactJson(['message' => 'User not logged in']);
    }
}
