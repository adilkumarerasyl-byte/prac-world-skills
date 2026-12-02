<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $organizerId = session('organizer_id');
        $eventId = $this->route('event');

        return [
            'name' => ['required', 'string'],
            'slug' => [
                'required',
                'regex:/^[a-z0-9-]+$/',
                Rule::unique('events', 'slug')
                    ->where(fn ($query) => $query->where('organizer_id', $organizerId))
                    ->ignore($eventId),
            ],
            'date' => ['required', 'date_format:Y-m-d'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Name is required.',
            'slug.required' => "Slug must not be empty and only contain a-z, 0-9 and '-'",
            'slug.regex' => "Slug must not be empty and only contain a-z, 0-9 and '-'",
            'slug.unique' => 'Slug is already used',
            'date.required' => 'Date is required (yyyy-mm-dd).',
            'date.date_format' => 'Date is required (yyyy-mm-dd).',
        ];
    }
}
