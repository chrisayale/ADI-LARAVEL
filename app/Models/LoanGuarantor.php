<?php
// app/Models/LoanGuarantor.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LoanGuarantor extends Model
{
    use HasFactory, \App\Models\Concerns\BelongsToSacco;

    protected $fillable = [
        'loan_application_id',
        'sacco_id',
        'name',
        'phone',
        'email',
        'id_number',
        'occupation',
        'address',
        'relationship',
        'status',
        'verification_notes',
        'verified_by',
        'verified_at'
    ];

    protected $casts = [
        'verified_at' => 'datetime'
    ];

    /** Always written the same way, to recognise the guarantor who writes on WhatsApp. */
    public function setPhoneAttribute(?string $phone): void
    {
        $this->attributes['phone'] = \App\Services\WhatsApp\Gateway::number($phone) ?? $phone;
    }

    public function loanApplication()
    {
        return $this->belongsTo(LoanApplication::class);
    }

    public function verifiedBy()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
