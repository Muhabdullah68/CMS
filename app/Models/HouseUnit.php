<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class HouseUnit extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'house_no',
        'city_id',
        'sector_id',
        'office_id',
        'address',
        'is_occupied',
    ];

    protected $casts = [
        'is_occupied' => 'boolean',
    ];

    public function city()
    {
        return $this->belongsTo(City::class, 'city_id', 'id');
    }

    public function sector()
    {
        return $this->belongsTo(Sector::class, 'sector_id', 'id');
    }

    public function office()
    {
        return $this->belongsTo(Office::class, 'office_id', 'id');
    }

    public function houses()
    {
        return $this->hasMany(House::class, 'current_unit_id', 'id');
    }

    public function complaints()
    {
        return $this->hasMany(Complaint::class, 'unit_id', 'id');
    }
}
