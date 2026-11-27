<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FinanceTarget extends Model
{
    protected $table = 'finance_targets';

    protected $fillable = ['license_id', 'year', 'month', 'type', 'amount'];

    protected $casts = [
        'year'   => 'integer',
        'month'  => 'integer',
        'amount' => 'decimal:2',
    ];
}