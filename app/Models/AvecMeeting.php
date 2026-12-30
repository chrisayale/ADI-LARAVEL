<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Money only moves during a meeting. Once closed, nothing in it can change. */
class AvecMeeting extends Model
{
    public const PRESENCE = ['present', 'late', 'excused', 'absent'];

    protected $guarded = ['id'];

    protected $casts = ['held_on' => 'date', 'closed_at' => 'datetime', 'attendance' => 'array', 'credit_balance' => 'decimal:2', 'social_balance' => 'decimal:2'];

    public function cycle()
    {
        return $this->belongsTo(AvecCycle::class, 'avec_cycle_id');
    }

    public function entries()
    {
        return $this->hasMany(AvecEntry::class);
    }
}
