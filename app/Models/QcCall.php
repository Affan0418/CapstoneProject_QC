<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QcCall extends Model
{
    public const STATUS_CONNECTED = 'connected';
    public const STATUS_NO_ANSWER = 'no_answer';
    public const STATUS_BUSY = 'busy';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_INVALID_NUMBER = 'invalid_number';
    public const STATUS_NOT_CONNECTED = 'not_connected';

    protected $fillable = [
        'qc_record_id',
        'attempt_no',
        'called_at',
        'status',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'attempt_no' => 'integer',
        'called_at' => 'datetime',
    ];

    public function qcRecord(): BelongsTo
    {
        return $this->belongsTo(QcRecord::class);
    }
}