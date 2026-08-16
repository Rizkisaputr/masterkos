<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Enums\ContractExtensionStatus;

class ContractExtension extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'rental_contract_id',
        'previous_end_date',
        'new_end_date',
        'previous_price',
        'new_price',
        'extension_duration',
        'notes',
        'created_by',
        'status',
        'updated_by',
    ];

    protected $casts = [
        'previous_end_date' => 'date:Y-m-d',
        'new_end_date' => 'date:Y-m-d',
        'previous_price' => 'decimal:2',
        'new_price' => 'decimal:2',
        'extension_duration' => 'integer',
        'status' => ContractExtensionStatus::class,
    ];

    public function rentalContract()
    {
        return $this->belongsTo(RentalContract::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
