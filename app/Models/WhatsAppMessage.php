<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WhatsAppMessage extends Model
{
    protected $table = 'whatsapp_messages';

    protected $guarded = [];

    protected $casts = ['available_at' => 'datetime', 'sent_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    /** Set instead of the user when the message is for the guarantor of a loan. */
    public function guarantor()
    {
        return $this->belongsTo(LoanGuarantor::class, 'loan_guarantor_id');
    }
}
