<?php

namespace App\Http\Requests\Drivx;

use Illuminate\Foundation\Http\FormRequest;

class UpdateReminderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'category' => ['required', 'string', 'max:60'],
            'due_at' => ['required', 'date', 'after:today'],
            'status' => ['required', 'in:active,completed'],
            'filter' => ['nullable', 'string'],
        ];
    }
}