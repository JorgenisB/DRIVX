<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FuelEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'vehicle_id',
        'occurred_at',
        'odometer',
        'volume',
        'total_cost',
        'price_per_unit',
        'fuel_type',
        'station_name',
        'is_full_tank',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'date',
            'odometer' => 'integer',
            'volume' => 'decimal:3',
            'total_cost' => 'decimal:2',
            'price_per_unit' => 'decimal:3',
            'is_full_tank' => 'boolean',
        ];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }
}