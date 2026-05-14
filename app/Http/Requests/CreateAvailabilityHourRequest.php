<?php

namespace App\Http\Requests;

class CreateAvailabilityHourRequest extends ApiFormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'day'        => 'required|in:Sunday,Monday,Tuesday,Wednesday,Thursday,Friday,Saturday',
            'start_at'   => 'required|date_format:H:i',
            'end_at'     => 'required|date_format:H:i|after:start_at',
            'is_day_off' => 'boolean',
        ];
    }
}
