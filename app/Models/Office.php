<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Office extends Model
{
    use HasFactory;

    protected $fillable = [
        'office_name',
        'cme_id',
        'city_id',
        'sector_id',
        'status',
    ];

    protected $casts = [
        'status' => 'integer',
    ];

    public function cme()
    {
        return $this->belongsTo(Cme::class, 'cme_id', 'id');
    }

    public function city()
    {
        return $this->belongsTo(City::class, 'city_id', 'id');
    }

    public function sector()
    {
        return $this->belongsTo(Sector::class, 'sector_id', 'id');
    }

    public function houses()
    {
        return $this->hasMany(House::class, 'office_id', 'id');
    }
}
