<?php

namespace App\Models;

use App\Enums\DepositStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Deposit extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'deposit_number',
        'tenant_id',
        'rental_contract_id',
        'room_id',
        'amount',
        'received_date',
        'payment_method_id',
        'status',
        'deduction_amount',
        'refund_amount',
        'refund_date',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'received_date' => 'date:Y-m-d',
        'refund_date' => 'date:Y-m-d',
        'amount' => 'decimal:2',
        'deduction_amount' => 'decimal:2',
        'refund_amount' => 'decimal:2',
        'status' => DepositStatus::class,
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function rentalContract()
    {
        return $this->belongsTo(RentalContract::class);
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function paymentMethod()
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
