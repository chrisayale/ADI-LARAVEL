<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One hand of a person: one contribution per round and one turn. Most people hold a single one. */
class TontineMember extends Model
{
    protected $guarded = ['id'];

    /** Which hand of the person, out of how many; filled by Tontine::hands() */
    public int $hand = 1;
    public int $hands = 1;

    public function label(): string
    {
        return $this->user->name . ($this->hands > 1 ? ' (' . __('tn_hand', ['number' => $this->hand]) . ')' : '');
    }

    public function tontine()
    {
        return $this->belongsTo(Tontine::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function entries()
    {
        return $this->hasMany(TontineEntry::class);
    }
}
