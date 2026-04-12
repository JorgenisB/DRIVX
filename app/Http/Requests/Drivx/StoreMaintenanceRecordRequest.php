<?php

namespace App\Http\Requests\Drivx;

use Illuminate\Foundation\Http\FormRequest;

class StoreMaintenanceRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:120'],
            'category' => ['required', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:2000'],
            'performed_at' => ['required', 'date'],
            'odometer' => ['nullable', 'integer', 'min:0'],
            'cost' => ['required', 'numeric', 'gte:0'],
            'location' => ['nullable', 'string', 'max:120'],
            'attachment' => ['nullable', 'image', 'max:4096'],
            'native_attachment_path' => ['nullable', 'string', 'max:2048'],
            'next_due_at' => ['nullable', 'date'],
            'next_due_odometer' => ['nullable', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}