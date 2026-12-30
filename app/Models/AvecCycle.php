<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSacco;
use Illuminate\Database\Eloquent\Model;

/** One cycle of an AVEC (about a year): its rules do not change before the share-out. */
class AvecCycle extends Model
{
    use BelongsToSacco;

    /** The usual reasons of the training guide; each group sets the amounts. */
    public const FINES = ['absent', 'late', 'rules', 'card', 'key', 'talking', 'respect', 'balances', 'duty'];

    protected $guarded = ['id'];

    protected $casts = [
        'starts_on' => 'date', 'ends_on' => 'date', 'closed_at' => 'datetime', 'rules' => 'array',
        'share_price' => 'decimal:2', 'social_contribution' => 'decimal:2', 'monthly_fee' => 'decimal:2', 'late_fee' => 'decimal:2', 'share_value' => 'decimal:3',
    ];

    public function sacco()
    {
        return $this->belongsTo(Sacco::class);
    }

    public function members()
    {
        return $this->hasMany(AvecMember::class)->orderBy('number');
    }

    public function meetings()
    {
        return $this->hasMany(AvecMeeting::class)->orderByDesc('number');
    }

    public function loans()
    {
        return $this->hasMany(AvecLoan::class);
    }

    public function entries()
    {
        return $this->hasMany(AvecEntry::class);
    }

    public function next()
    {
        return $this->hasOne(self::class, 'previous_cycle_id');
    }

    public function isOpen(): bool
    {
        return $this->status === 'open';
    }

    public function openMeeting(): ?AvecMeeting
    {
        return $this->meetings()->whereNull('closed_at')->first();
    }

    /** Money in the bag of a fund: "credit" or "social". The two are never mixed. */
    public function balance(string $fund): float
    {
        return round((float) $this->entries()->where('fund', $fund)->sum('amount'), 2);
    }

    public function money($amount): string
    {
        return format_amount($amount) . ' ' . $this->currency;
    }
}
