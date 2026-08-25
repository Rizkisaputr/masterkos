<?php

namespace App\Models;

use App\Enums\BillStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class Bill extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'bill_number',
        'tenant_id',
        'rental_contract_id',
        'property_id',
        'room_id',
        'billing_period_start',
        'billing_period_end',
        'bill_date',
        'due_date',
        'subtotal',
        'discount',
        'late_fee',
        'total_amount',
        'paid_amount',
        'remaining_amount',
        'status',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'billing_period_start' => 'date:Y-m-d',
        'billing_period_end' => 'date:Y-m-d',
        'bill_date' => 'date:Y-m-d',
        'due_date' => 'date:Y-m-d',
        'subtotal' => 'decimal:2',
        'discount' => 'decimal:2',
        'late_fee' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'remaining_amount' => 'decimal:2',
        'status' => BillStatus::class,
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function rentalContract()
    {
        return $this->belongsTo(RentalContract::class);
    }

    public function property()
    {
        return $this->belongsTo(Property::class);
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function billItems()
    {
        return $this->hasMany(BillItem::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function reminderEvents()
    {
        return $this->hasMany(BillReminderEvent::class);
    }

    public function scopeUnpaid($query)
    {
        return $query->whereIn('status', [BillStatus::Unpaid, BillStatus::Partial]);
    }

    public function scopeOverdue($query)
    {
        return $query->where('status', BillStatus::Overdue);
    }
}
