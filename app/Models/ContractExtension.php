<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ContractExtension extends Model
{
    use HasFactory;

    protected $fillable = [
        'rental_contract_id',
        'previous_end_date',
        'new_end_date',
        'previous_price',
        'new_price',
        'extension_duration',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'previous_end_date' => 'date',
        'new_end_date' => 'date',
        'previous_price' => 'decimal:2',
        'new_price' => 'decimal:2',
        'extension_duration' => 'integer',
    ];

    public function rentalContract()
    {
        return $this->belongsTo(RentalContract::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
