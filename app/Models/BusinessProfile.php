<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BusinessProfile extends Model
{
    use HasFactory;
    protected $fillable = [
        'business_name',
        'owner_name',
        'address',
        'phone',
        'email',
        'logo',
        'tax_number',
        'invoice_prefix',
        'payment_instructions',
    ];
}
