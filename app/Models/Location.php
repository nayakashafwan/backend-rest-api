<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class Location extends Model
{
    use HasUlids;

    protected $fillable = [
        'name', 'address', 'latitude', 'longitude', 'radius_meters',
        'timezone', 'polygon_geojson', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'polygon_geojson' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function employees()
    {
        return $this->belongsToMany(Employee::class, 'employee_locations')
            ->withPivot('is_primary')
            ->withTimestamps();
    }
}