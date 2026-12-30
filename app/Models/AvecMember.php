<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AvecMember extends Model
{
    /** The committee, and the three key holders who are never part of it: how many of each. */
    public const ROLES = ['president' => 1, 'secretary' => 1, 'treasurer' => 1, 'counter' => 2, 'key' => 3];

    protected $guarded = ['id'];

    protected $casts = ['left_on' => 'date'];

    public function cycle()
    {
        return $this->belongsTo(AvecCycle::class, 'avec_cycle_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function entries()
    {
        return $this->hasMany(AvecEntry::class);
    }

    public function loans()
    {
        return $this->hasMany(AvecLoan::class);
    }

    public function shares(): int
    {
        return (int) $this->entries()->sum('shares');
    }

    public function openLoan(): ?AvecLoan
    {
        return $this->loans()->whereNull('closed_on')->first();
    }

    /** Contributions to the social fund not paid yet, for the meetings already closed. */
    public function socialArrears(): int
    {
        $price = (float) $this->cycle->social_contribution;
        if ($price <= 0) {
            return 0;
        }
        $paid = (int) round((float) $this->entries()->where('type', 'social')->sum('amount') / $price);

        return max(0, $this->cycle->meetings()->whereNotNull('closed_at')->count() - $paid);
    }
}
