<?php

namespace App\Http\Requests\Drivx;

use Illuminate\Foundation\Http\FormRequest;

class StoreFuelEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'occurred_at' => ['required', 'date'],
            'odometer' => ['required', 'integer', 'min:0'],
            'volume' => ['required', 'numeric', 'gt:0'],
            'total_cost' => ['required', 'numeric', 'gte:0'],
            'station_name' => ['required', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}