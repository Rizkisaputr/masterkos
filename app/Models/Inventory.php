<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Inventory extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'property_id',
        'room_id',
        'code',
        'name',
        'category',
        'quantity',
        'unit',
        'condition',
        'purchase_date',
        'purchase_price',
        'warranty_expired_at',
        'image',
        'status',
        'notes',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'purchase_date' => 'date',
        'warranty_expired_at' => 'date',
        'purchase_price' => 'decimal:2',
    ];

    public function property()
    {
        return $this->belongsTo(Property::class);
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }
}
