<?php

namespace App\Support;

use Carbon\Carbon;

class TicketValidity
{
    public static function description(?string $specialValidity): ?string
    {
        if (!$specialValidity) {
            return null;
        }

        $data = json_decode($specialValidity, true);
        if (!is_array($data) || empty($data['type'])) {
            return null;
        }

        if ($data['type'] === 'date' && !empty($data['date'])) {
            return 'Available until ' . Carbon::parse($data['date'])->format('F j, Y');
        }

        if ($data['type'] === 'amount' && isset($data['amount'])) {
            return $data['amount'] . ' tickets available';
        }

        return null;
    }

    public static function isAvailable(?string $specialValidity, int $soldCount): bool
    {
        if (!$specialValidity) {
            return true;
        }

        $data = json_decode($specialValidity, true);
        if (!is_array($data) || empty($data['type'])) {
            return true;
        }

        if ($data['type'] === 'date' && !empty($data['date'])) {
            return Carbon::parse($data['date'])->greaterThanOrEqualTo(now());
        }

        if ($data['type'] === 'amount' && isset($data['amount'])) {
            return $soldCount < (int) $data['amount'];
        }

        return true;
    }
}
