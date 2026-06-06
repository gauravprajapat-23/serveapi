<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TechnicianDocument extends Model
{
    public $timestamps = false;

    protected $table = 'technician_documents';

    protected $fillable = [
        'technician_id',
        'document_type',
        'document_url',
        'verification_status',
    ];

    public function technician(): BelongsTo
    {
        return $this->belongsTo(Technician::class);
    }
}
