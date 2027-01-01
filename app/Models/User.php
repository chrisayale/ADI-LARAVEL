<?php
// app/Models/User.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Scopes\SaccoScope;
use App\Support\TenantContext;
use Illuminate\Validation\Rule;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasRoles, SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'password',
        'pin_code',
        'phone_number',
        'address',
        'national_id',
        'membership_number',
        'membership_date',
        'status',
        'next_of_kin_name',
        'next_of_kin_phone',
        'next_of_kin_relationship',
        'profile_photo',
        'sacco_id',
        'employee_id',
        'branch',
        'employment_date',
        'position',
        'collection_zone',
        'zone_id',
        'birth_date',
        'activity',
        'gender',
        'id_document_type',
        'id_document_number'
    ];

    protected $hidden = [
        'password',
        'pin_code',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'membership_date' => 'date',
        'employment_date' => 'date',
        'birth_date' => 'date',
        'whatsapp_notifications' => 'boolean',
    ];

    /**
     * Users of the current SACCO. Not a global scope: signing in, and showing
     * who approved a loan, must also find users outside of it.
     */
    public function scopeInCurrentSacco($query)
    {
        (new SaccoScope())->apply($query, $this);

        return $query;
    }

    /** Validation rule: the submitted user id belongs to the current SACCO. */
    public static function inCurrentSaccoRule()
    {
        return Rule::exists('users', 'id')->where(function ($query) {
            if (TenantContext::isDenied()) {
                $query->whereRaw('1 = 0');
            } elseif (TenantContext::has()) {
                $query->where('sacco_id', TenantContext::id());
            }
        });
    }

    /** A link to a user never opens another SACCO's user, nor a super admin. */
    public function resolveRouteBindingQuery($query, $value, $field = null)
    {
        $query = parent::resolveRouteBindingQuery($query, $value, $field);
        (new SaccoScope())->apply($query, $this);

        if (!auth()->user()?->hasRole('super_admin')) {
            $query->whereDoesntHave('roles', fn ($roles) => $roles->where('name', 'super_admin'));
        }

        return $query;
    }

    /**
     * Get the SACCO that the user belongs to.
     */
    public function sacco()
    {
        return $this->belongsTo(Sacco::class);
    }

    /**
     * Get the zone this member belongs to.
     */
    public function zone()
    {
        return $this->belongsTo(Zone::class);
    }

    /**
     * Get the zones assigned to this collector.
     */
    public function zones()
    {
        return $this->belongsToMany(Zone::class, 'collector_zone', 'collector_id', 'zone_id')
            ->withTimestamps();
    }

    /**
     * Get the zone IDs assigned to this collector.
     */
    public function getZoneIdsAttribute()
    {
        return $this->zones()->pluck('zones.id');
    }


/**
 * Get the loan applications where this user is the primary applicant
 */
public function loanApplications()
{
    return $this->hasMany(LoanApplication::class);
}

/**
 * Get the loan applications where this user is a guarantor (for external guarantors)
 * Note: This is for when the user is a guarantor for other people's loans
 */
public function guaranteedLoans()
{
    return $this->belongsToMany(LoanApplication::class, 'loan_guarantors', 'user_id', 'loan_application_id')
                ->withPivot('status', 'verified_at')
                ->withTimestamps();
}



    public function assignedLoans()
    {
        return $this->hasMany(LoanApplication::class, 'treasurer_id');
    }

    /**
     * Get the member notifications for the user.
     */
    public function memberNotifications()
    {
        return $this->hasMany(MemberNotification::class);
    }

    /**
     * Get unread member notifications.
     */
    public function unreadMemberNotifications()
    {
        return $this->memberNotifications()->whereNull('read_at');
    }

    // Helper methods
    public function isAdmin(): bool
    {
        return $this->hasRole('admin');
    }

    public function isTreasurer(): bool
    {
        return $this->hasRole('treasurer');
    }

    public function isCollector(): bool
    {
        return $this->hasRole('collector');
    }

    public function isMember(): bool
    {
        return $this->hasRole('member');
    }

    /**
     * One way to write a phone number: "0970 000 001" and "00243970000001" give "+243970000001".
     */
    public static function normalizePhone(?string $phone): ?string
    {
        $phone = preg_replace('/[^0-9+]/', '', (string) $phone);
        $phone = preg_replace('/^00/', '+', $phone);

        return match (true) {
            $phone === '' => null,
            (bool) preg_match('/^0?([1-9][0-9]{8})$/', $phone, $local) => '+243' . $local[1],
            (bool) preg_match('/^243[0-9]{9}$/', $phone) => '+' . $phone,
            default => $phone,
        };
    }

    /**
     * Accounts with this phone number, also when it was saved without "+243".
     */
    public function scopeWithPhone($query, string $phone)
    {
        $phone = self::normalizePhone($phone);
        $numbers = [$phone];

        if ($phone && str_starts_with($phone, '+243')) {
            $local = substr($phone, 4);
            $numbers = [$phone, "243$local", "0$local", $local];
        }

        return $phone ? $query->whereIn('phone_number', $numbers) : $query->whereRaw('1 = 0');
    }

    /** Asked on WhatsApp to join the SACCO: it gets the member role when the office accepts it. */
    public function isMembershipRequest(): bool
    {
        return $this->requested_from !== null && $this->status === 'pending' && $this->roles->isEmpty();
    }

    /** An address for an account created without one. */
    public static function freeEmail(string $name): string
    {
        $slug = \Illuminate\Support\Str::slug($name, '.') ?: 'user';
        for ($number = 0, $email = "{$slug}@adi-digital.cd"; self::withTrashed()->where('email', $email)->exists(); $email = $slug . ++$number . '@adi-digital.cd');

        return $email;
    }

    /**
     * Next free membership number of the year. Deleted members keep theirs.
     */
    public static function nextMembershipNumber(): string
    {
        return self::nextNumber('membership_number', 'MEM', 5);
    }

    /** COL for a collector, EMP for the others. Deleted accounts keep theirs, whatever their role and SACCO. */
    public static function nextEmployeeId(string $kind): string
    {
        return self::nextNumber('employee_id', $kind, 4);
    }

    private static function nextNumber(string $column, string $kind, int $digits): string
    {
        $prefix = $kind . '-' . date('Y') . '-';
        $last = self::withTrashed()->where($column, 'like', $prefix . '%')->pluck($column)
            ->map(fn ($number) => substr($number, strlen($prefix)))
            ->filter(fn ($number) => ctype_digit($number) && strlen($number) <= 9)
            ->max(fn ($number) => (int) $number) ?? 0;

        return $prefix . str_pad($last + 1, $digits, '0', STR_PAD_LEFT);
    }

    /** Every word must be found; a phone number is found however it is written. */
    /** The code printed on a card (member number) or on a booklet (loan number): exactly one member. */
    public function scopeWithCode($query, string $code)
    {
        $code = mb_strtolower(ltrim(trim($code), '# '));

        return $query->where(fn ($query) => $query->whereRaw('LOWER(users.membership_number) = ?', [$code])
            ->orWhereIn('users.id', LoanApplication::whereRaw('LOWER(application_number) = ?', [$code])->select('user_id')));
    }

    public function scopeMatching($query, string $search)
    {
        if (preg_match('/^[\d\s+().-]+$/', $search) && strlen($digits = preg_replace('/^(00243|243|0)/', '', preg_replace('/\D/', '', $search))) >= 4) {
            return $query->where(fn ($query) => $query->where('users.phone_number', 'like', "%{$digits}%")->orWhere('users.membership_number', 'like', '%' . trim($search) . '%'));
        }

        foreach (preg_split('/\s+/u', mb_strtolower($search), -1, PREG_SPLIT_NO_EMPTY) as $word) {
            // Lower case on both sides: PostgreSQL makes a difference between "ALINE" and "aline"
            $query->where(function ($query) use ($word) {
                foreach (['name', 'email', 'membership_number', 'employee_id', 'phone_number'] as $column) {
                    $query->orWhereRaw("LOWER(users.{$column}) LIKE ?", ["%{$word}%"]);
                }
            });
        }

        return $query;
    }

    /**
     * Has this person recorded money, for a receipt to name?
     */
    public function hasRecordedMoney(): bool
    {
        return PaymentTransaction::allSaccos()->where('recorded_by', $this->id)->exists()
            || SavingsTransaction::allSaccos()->where('recorded_by', $this->id)->exists();
    }

    public function getTotalSavingsAttribute()
    {
        $deposits = $this->savingsTransactions()
            ->where('transaction_type', 'deposit')
            ->where('status', 'approved')
            ->sum('amount');

        $withdrawals = $this->savingsTransactions()
            ->where('transaction_type', 'withdrawal')
            ->where('status', 'approved')
            ->sum('amount');

        return $deposits - $withdrawals;
    }


public function completedSavingsTransactions()
{
    return $this->hasMany(SavingsTransaction::class)->where('status', 'completed');
}


public function getPendingSavingsAttribute()
{
    return $this->savingsTransactions()
        ->where('status', 'pending')
        ->sum('amount');
}


public function approvedSavingsTransactions()
{
    return $this->hasMany(SavingsTransaction::class)->where('status', 'approved');
}


public function getLastTransactionAttribute()
{
    return $this->savingsTransactions()
        ->where('status', 'approved')
        ->latest()
        ->first();

}
    /** Every membership card paid by the member. */
    public function cards()
    {
        return $this->hasMany(MemberCard::class);
    }

    /** The card in use: the last one paid. */
    public function card()
    {
        return $this->hasOne(MemberCard::class)->ofMany(['id' => 'max'], fn ($query) => $query->whereNull('cancelled_at'));
    }

  public function savingsTransactions()
    {
        return $this->hasMany(SavingsTransaction::class);
    }

    /**
     * Get approved/deposit transactions only.
     */
    public function savingsDeposits()
    {
        return $this->hasMany(SavingsTransaction::class)
                    ->where('transaction_type', 'deposit')
                    ->where('status', 'approved');
    }

    /**
     * Get withdrawal transactions.
     */
    public function savingsWithdrawals()
    {
        return $this->hasMany(SavingsTransaction::class)
                    ->where('transaction_type', 'withdrawal')
                    ->where('status', 'approved');
    }

    /**
     * Calculate current savings balance.
     */
    public function getSavingsBalanceAttribute()
    {
        $deposits = $this->savingsTransactions()
                        ->where('transaction_type', 'deposit')
                        ->where('status', 'approved')
                        ->sum('amount');

        $withdrawals = $this->savingsTransactions()
                          ->where('transaction_type', 'withdrawal')
                          ->where('status', 'approved')
                          ->sum('amount');

        return $deposits - $withdrawals;
    }

    /**
     * Get the profile associated with the user.
     */
}
