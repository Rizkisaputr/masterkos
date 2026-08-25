<?php

namespace App\Models;

use App\Enums\DocumentType;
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
        'document_type' => DocumentType::class,
        'expired_at' => 'date:Y-m-d',
    ];

    protected $appends = [
        'document_type_label',
    ];

    public function getDocumentTypeLabelAttribute(): string
    {
        return $this->document_type?->label() ?? '-';
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }
}
