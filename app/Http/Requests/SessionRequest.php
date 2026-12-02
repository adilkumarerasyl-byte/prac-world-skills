<?php

namespace App\Http\Requests;

use App\Models\Room;
use App\Models\Session;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $eventId = (int) $this->route('event');
        $roomIds = Room::whereHas('channel', fn ($q) => $q->where('event_id', $eventId))
            ->pluck('id')
            ->all();

        return [
            'type' => 'required|in:talk,workshop',
            'title' => 'required|string',
            'speaker' => 'required|string',
            'room_id' => ['required', 'integer', Rule::in($roomIds ?: [0])],
            'cost' => 'nullable|numeric|min:0',
            'start' => 'required|date_format:Y-m-d H:i',
            'end' => 'required|date_format:Y-m-d H:i|after:start',
            'description' => 'required|string',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->hasAny(['room_id', 'start', 'end'])) {
                    return;
                }

                $ignoreId = $this->route('session');
                $hasOverlap = Session::where('room_id', (int) $this->input('room_id'))
                    ->when($ignoreId, fn ($q) => $q->where('id', '!=', (int) $ignoreId))
                    ->where('start', '<', $this->input('end') . ':00')
                    ->where('end', '>', $this->input('start') . ':00')
                    ->exists();

                if ($hasOverlap) {
                    $validator->errors()->add('room_id', 'Room already booked during this time');
                }
            },
        ];
    }
}
