<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sacco extends Model
{
    protected $table = 'sacos';
    protected $fillable = [
        'name',
        'code',
        'registration_number',
        'mobile_money',
        'official_email',
        'physical_address',
        'primary_currency',
        'secondary_currency',
        'status',
        'settings',
        'province',
        'territory',
        'city_quartier',
        'applicant_name',
        'applicant_role',
        'applicant_email',
        'applicant_phone',
        'description'
    ];

    protected $attributes = [
        'primary_currency' => 'CDF',
        'secondary_currency' => 'CDF',
    ];

    protected $casts = [
        'status' => 'string',
        'settings' => 'array',
    ];

    /**
     * The membership card, as the administrator of the FC decided: nothing is printed before a price is set.
     *
     * @return array{price: ?float, months: int, warn: int} warn: days before the end when the member is told
     */
    public function cardSettings(): array
    {
        $price = (float) ($this->settings['card_price'] ?? 0);

        return ['price' => $price > 0 ? $price : null, 'months' => (int) ($this->settings['card_months'] ?? 12), 'warn' => (int) ($this->settings['card_warn'] ?? 30)];
    }

    /** The default SACCO: the first one, created with the database. */
    public static function default(): self
    {
        return static::orderBy('id')->firstOrFail();
    }

    /**
     * Contact details for the documents given to members. The login address and the phone
     * number of the contact person are private: they are never part of it.
     *
     * @return array{address: ?string, phone: ?string, email: ?string}
     */
    public function contact(): array
    {
        $place = [$this->city_quartier ?? $this->settings['city_village'] ?? null, $this->territory ?? $this->settings['territory'] ?? null,
            $this->province ?? $this->settings['province'] ?? null];
        $contact = [
            'address' => implode(', ', array_unique(array_filter([$this->physical_address, ...$place]))) ?: null,
            'phone' => $this->mobile_money ?: null,
            'email' => ($this->settings['contact_email'] ?? null) ?: null,
        ];

        // config/contact.php describes the SACCO of the site itself: used until its page is filled in
        if (!array_filter($contact) && $this->name === config('contact.name') && $this->is(static::default())) {
            return ['address' => config('contact.address'), 'phone' => config('contact.phone'), 'email' => config('contact.email')];
        }

        return $contact;
    }

    /** SACCOs with this name; capital letters make no difference. */
    public function scopeNamed($query, string $name)
    {
        $name = trim($name);

        // SQLite does not lower accented letters: the exact name is compared too
        return $query->where(fn ($query) => $query->where('name', $name)->orWhereRaw('LOWER(name) = ?', [mb_strtolower($name)]));
    }

    /**
     * Get all users belonging to this SACCO.
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Check if SACCO is active.
     */
    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /**
     * Get the official email for the SACCO.
     */
    public function getOfficialEmailAttribute()
    {
        return $this->attributes['official_email'] ?? null;
    }
}