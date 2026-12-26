<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class GeoCity extends Model
{
    protected $fillable = [
        'adcode',
        'name',
        'province',
        'country',
        'lat',
        'lng',
        'is_hot',
    ];

    protected function casts(): array
    {
        return [
            'lat' => 'float',
            'lng' => 'float',
            'is_hot' => 'boolean',
        ];
    }

    public function footprint(): HasOne
    {
        return $this->hasOne(Footprint::class, 'city_id');
    }
}
