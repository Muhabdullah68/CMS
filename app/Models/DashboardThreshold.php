<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DashboardThreshold extends Model
{
    use HasFactory;

    protected $fillable = [
        'entity_type',
        'entity_name',
        'threshold_percentage',
    ];

    protected $casts = [
        'threshold_percentage' => 'float',
    ];

    public static function forEntity(string $type, string $name): float
    {
        $threshold = static::query()
            ->where('entity_type', $type)
            ->where('entity_name', $name)
            ->value('threshold_percentage');

        return $threshold !== null ? (float) $threshold : 85.0;
    }
}
