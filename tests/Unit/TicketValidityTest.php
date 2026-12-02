<?php

namespace Tests\Unit;

use App\Support\TicketValidity;
use Tests\TestCase;

class TicketValidityTest extends TestCase
{
    public function test_description_returns_null_for_empty_or_invalid_json(): void
    {
        $this->assertNull(TicketValidity::description(null));
        $this->assertNull(TicketValidity::description(''));
        $this->assertNull(TicketValidity::description('invalid-json'));
        $this->assertNull(TicketValidity::description(json_encode(['type' => 'unknown'])));
    }

    public function test_description_formats_date_and_amount_validity(): void
    {
        $dateJson = json_encode(['type' => 'date', 'date' => '2019-07-07']);
        $this->assertSame('Available until July 7, 2019', TicketValidity::description($dateJson));

        $amountJson = json_encode(['type' => 'amount', 'amount' => 30]);
        $this->assertSame('30 tickets available', TicketValidity::description($amountJson));
    }

    public function test_is_available_handles_null_and_date_validity(): void
    {
        $this->assertTrue(TicketValidity::isAvailable(null, 0));
        $this->assertTrue(TicketValidity::isAvailable('', 100));

        $futureDate = json_encode(['type' => 'date', 'date' => now()->addDay()->format('Y-m-d H:i')]);
        $this->assertTrue(TicketValidity::isAvailable($futureDate, 0));

        $pastDate = json_encode(['type' => 'date', 'date' => now()->subDay()->format('Y-m-d H:i')]);
        $this->assertFalse(TicketValidity::isAvailable($pastDate, 0));
    }

    public function test_is_available_handles_amount_validity(): void
    {
        $amountJson = json_encode(['type' => 'amount', 'amount' => 10]);

        $this->assertTrue(TicketValidity::isAvailable($amountJson, 0));
        $this->assertTrue(TicketValidity::isAvailable($amountJson, 9));
        $this->assertFalse(TicketValidity::isAvailable($amountJson, 10));
        $this->assertFalse(TicketValidity::isAvailable($amountJson, 15));
    }
}
