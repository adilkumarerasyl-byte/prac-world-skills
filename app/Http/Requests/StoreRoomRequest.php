<?php

namespace App\Http\Requests;

use App\Models\Channel;
use Illuminate\Foundation\Http\FormRequest;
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
        $channelIds = Channel::where('event_id', $eventId)
            ->pluck('id')
            ->all();

        return [
            'name' => 'required|string',
            'channel_id' => ['required', 'integer', Rule::in($channelIds ?: [0])],
            'capacity' => 'required|integer|min:1',
        ];
    }
}
