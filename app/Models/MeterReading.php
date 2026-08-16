<?php

namespace App\Models;

use App\Enums\ReadingType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MeterReading extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'property_id',
        'room_id',
        'tenant_id',
        'reading_type',
        'period',
        'previous_reading',
        'current_reading',
        'usage',
        'rate',
        'total_cost',
        'meter_image',
        'reading_date',
        'recorded_by',
    ];

    protected $casts = [
        'previous_reading' => 'decimal:2',
        'current_reading' => 'decimal:2',
        'usage' => 'decimal:2',
        'rate' => 'decimal:2',
        'total_cost' => 'decimal:2',
        'reading_date' => 'date:Y-m-d',
        'reading_type' => ReadingType::class,
    ];

    public function property()
    {
        return $this->belongsTo(Property::class);
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function recordedBy()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
