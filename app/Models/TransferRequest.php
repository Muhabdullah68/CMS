<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TransferRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'house_id',
        'from_unit_id',
        'to_unit_id',
        'to_city_id',
        'to_sector_id',
        'to_office_id',
        'to_house_no',
        'status',
        'admin_notes',
        'created_by',
    ];

    public function house()
    {
        return $this->belongsTo(House::class, 'house_id', 'id')->withTrashed();
    }

    public function fromUnit()
    {
        return $this->belongsTo(HouseUnit::class, 'from_unit_id', 'id');
    }

    public function toUnit()
    {
        return $this->belongsTo(HouseUnit::class, 'to_unit_id', 'id');
    }

    public function toCity()
    {
        return $this->belongsTo(City::class, 'to_city_id', 'id');
    }

    public function toSector()
    {
        return $this->belongsTo(Sector::class, 'to_sector_id', 'id');
    }

    public function toOffice()
    {
        return $this->belongsTo(Office::class, 'to_office_id', 'id');
    }
}
