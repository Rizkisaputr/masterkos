<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CheckOutItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'check_out_id',
        'facility_id',
        'quantity',
        'condition',
        'damage_cost',
        'image',
        'notes',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'damage_cost' => 'decimal:2',
    ];

    public function checkOut()
    {
        return $this->belongsTo(CheckOut::class);
    }

    public function facility()
    {
        return $this->belongsTo(Facility::class);
    }
}
