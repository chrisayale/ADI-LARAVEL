<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Zone extends Model
{
    use \App\Models\Concerns\BelongsToSacco;

    protected $fillable = [
        'sacco_id',
        'name',
        'code',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    protected $appends = ['collectors_count'];

    /** The zone given in a form must be one of the current SACCO. */
    public static function inCurrentSaccoRule(): \Illuminate\Validation\Rules\Exists
    {
        return \Illuminate\Validation\Rule::exists('zones', 'id')->where('sacco_id', \App\Support\TenantContext::id() ?? auth()->user()?->sacco_id);
    }

    /**
     * Boot the model and register event listeners.
     */
    protected static function booted()
    {
        static::creating(function ($zone) {
            if (empty($zone->code)) {
                // Generate base code from first letters of name (only alphabetic chars)
                $baseCode = strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', $zone->name), 0, 3));
                if (empty($baseCode)) {
                    $baseCode = 'ZN';
                }

                $code = $baseCode;
                $counter = 1;
                // Ensure uniqueness within the same SACCO
                while (static::where('code', $code)
                    ->where('sacco_id', $zone->sacco_id ?? auth()->user()->sacco_id ?? 1)
                    ->exists()) {
                    $code = $baseCode . $counter;
                    $counter++;
                }
                $zone->code = $code;
            }
        });
    }

    /**
     * Get the SACCO that owns the zone.
     */
    public function sacco(): BelongsTo
    {
        return $this->belongsTo(Sacco::class);
    }

    /**
     * Get the members in this zone.
     */
    public function members(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Get the collectors assigned to this zone.
     */
    public function collectors(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'collector_zone', 'zone_id', 'collector_id')
            ->withTimestamps();
    }

    /**
     * Get the collectors count attribute.
     */
    public function getCollectorsCountAttribute(): int
    {
        return $this->collectors()->count();
    }
}