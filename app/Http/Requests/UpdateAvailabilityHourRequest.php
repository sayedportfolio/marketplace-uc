<?php

namespace App\Http\Requests;

class UpdateAvailabilityHourRequest extends ApiFormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'day'        => 'sometimes|in:Sunday,Monday,Tuesday,Wednesday,Thursday,Friday,Saturday',
            'start_at'   => 'sometimes|date_format:H:i',
            'end_at'     => 'sometimes|date_format:H:i',
            'is_day_off' => 'boolean',
        ];
    }
}
