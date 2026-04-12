<?php

namespace App\Http\Requests\Drivx;

use Illuminate\Foundation\Http\FormRequest;

class StoreVehicleNoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:120'],
            'content' => ['required', 'string', 'max:4000'],
            'kind' => ['required', 'in:note,event'],
            'occurred_at' => ['required', 'date'],
        ];
    }
}