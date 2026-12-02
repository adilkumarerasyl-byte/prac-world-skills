<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class StoreRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $eventId = (int) $this->route('event');
        $channelIds = DB::table('channels')
            ->where('event_id', $eventId)
            ->pluck('id')
            ->all();

        return [
            'name' => 'required|string',
            'channel_id' => ['required', 'integer', Rule::in($channelIds ?: [0])],
            'capacity' => 'required|integer|min:1',
        ];
    }
}
