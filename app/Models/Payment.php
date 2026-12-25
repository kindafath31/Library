<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = [
        'borrowing_id',
        'amount',
        'receipt_image',
        'status',
        'reviewed_by',
        'reviewed_at',
    ];
    public function borrowing(): \Illuminate\Database\Eloquent\Relations\BelongsTo
{
    return $this->belongsTo(Borrowing::class);
}
}