<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TenantDocument extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'document_type',
        'document_number',
        'file_path',
        'expired_at',
        'notes',
    ];

    protected $casts = [
        'expired_at' => 'date:Y-m-d',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }
}
