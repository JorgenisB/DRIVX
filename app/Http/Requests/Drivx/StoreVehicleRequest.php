<?php

namespace App\Http\Requests\Drivx;

use Illuminate\Foundation\Http\FormRequest;

class StoreVehicleRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'preferred_volume_unit' => $this->input('preferred_volume_unit', 'gal'),
            'preferred_currency' => 'DOP',
        ]);
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'make' => ['nullable', 'string', 'max:120'],
            'model' => ['nullable', 'string', 'max:120'],
            'year' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'license_plate' => ['nullable', 'string', 'max:30'],
            'vin' => ['nullable', 'string', 'max:40'],
            'photo' => ['nullable', 'image', 'max:4096'],
            'native_photo_path' => ['nullable', 'string', 'max:2048'],
            'current_odometer' => ['nullable', 'integer', 'min:0'],
            'preferred_distance_unit' => ['required', 'in:km,mi'],
            'preferred_volume_unit' => ['required', 'in:l,gal'],
            'preferred_currency' => ['required', 'string', 'size:3'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}