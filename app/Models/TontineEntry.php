<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** payment: a member pays the round; fine: paid late, kept by the group; payout: the pot is handed over. */
class TontineEntry extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['amount' => 'decimal:2', 'paid_on' => 'date'];
}
