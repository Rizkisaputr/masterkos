<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CheckInItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'check_in_id',
        'facility_id',
        'quantity',
        'condition',
        'image',
        'notes',
    ];

    protected $casts = [
        'quantity' => 'integer',
    ];

    public function checkIn()
    {
        return $this->belongsTo(CheckIn::class);
    }

    public function facility()
    {
        return $this->belongsTo(Facility::class);
    }
}
