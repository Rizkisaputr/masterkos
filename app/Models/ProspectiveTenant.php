<?php

namespace App\Models;

use App\Enums\ProspectStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProspectiveTenant extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'property_id',
        'room_type_id',
        'name',
        'phone',
        'email',
        'gender',
        'occupation',
        'origin_city',
        'planned_check_in_date',
        'lead_source',
        'status',
        'notes',
    ];

    protected $casts = [
        'planned_check_in_date' => 'date:Y-m-d',
        'status' => ProspectStatus::class,
    ];

    public function property()
    {
        return $this->belongsTo(Property::class);
    }

    public function roomType()
    {
        return $this->belongsTo(RoomType::class);
    }

    public function reservation()
    {
        return $this->hasOne(Reservation::class);
    }
}
