<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AvecEntry extends Model
{
    /** What can be undone while the meeting is open; shares and contributions are corrected in the sheet. */
    public const UNDOABLE = ['fine', 'grant', 'withdrawal', 'loan', 'repayment'];

    protected $guarded = ['id'];

    protected $casts = ['amount' => 'decimal:2', 'shares' => 'integer'];

    public function member()
    {
        return $this->belongsTo(AvecMember::class, 'avec_member_id');
    }

    public function meeting()
    {
        return $this->belongsTo(AvecMeeting::class, 'avec_meeting_id');
    }

    public function loan()
    {
        return $this->belongsTo(AvecLoan::class, 'avec_loan_id');
    }
}
