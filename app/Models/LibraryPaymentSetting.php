<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LibraryPaymentSetting extends Model
{
    protected $fillable = [
        'sham_cash_number',
        'qr_code_image',
        'updated_by',
    ];
}