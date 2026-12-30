<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class RequestSacco extends Model
{
    use SoftDeletes;

    protected $table = 'request_sacos';

    /** What a complete request holds. */
    public const RULES = [
        'name' => 'required|string|max:255',
        'phone_number' => 'required|string|max:20',
        'email' => 'nullable|email|max:255',
        'province' => 'required|string|max:100',
        'territory' => 'required|string|max:100',
        'city_village' => 'required|string|max:100',
        'address' => 'nullable|string|max:255',
        'applicant_name' => 'required|string|max:255',
        'applicant_role' => 'required|string|max:100',
        'applicant_email' => 'nullable|email|max:255',
        'applicant_phone' => 'required|string|max:20',
        'description' => 'nullable|string|max:5000',
        'services' => 'required|array|min:1',
    ];

    protected $fillable = [
        'name',
        'code',
        'registration_number',
        'address',
        'phone_number',
        'email',
        'status',
        'requested_by',
        'reviewed_by',
        'reviewed_at',
        'rejection_reason',
        'settings',
        'services',
        'province',
        'territory',
        'city_village',
        'applicant_name',
        'applicant_role',
        'applicant_email',
        'applicant_phone',
        'description',
        'latitude',
        'longitude',
        'requested_from',
        'member_count',
    ];

    protected $casts = [
        'settings' => 'array',
        'requested_at' => 'datetime',
        'reviewed_at' => 'datetime',
    ];

    /** @param string[] $services the ones that may be chosen */
    public static function rules(array $services = Sacco::REQUESTED_SERVICES): array
    {
        return self::RULES + ['services.*' => 'string|distinct|in:' . implode(',', $services)];
    }

    /** Kept in the settings, which the FC receives when the request is approved. */
    public function getServicesAttribute(): array
    {
        return array_values(array_intersect(Sacco::SERVICES, $this->settings['services'] ?? []));
    }

    public function setServicesAttribute(?array $services): void
    {
        $this->settings = ['services' => array_values(array_intersect(Sacco::SERVICES, $services ?? []))] + ($this->settings ?? []);
    }

    /** Stores a new request with its code, and tells the super admins. */
    public static function submit(array $data): self
    {
        do {
            $code = strtoupper(Str::random(8));
        } while (self::withTrashed()->where('code', $code)->exists());

        $request = self::create($data + ['status' => 'pending', 'code' => $code]);

        $chosen = collect($request->services)->map(fn (string $service) => __("fs_{$service}", [], 'fr'))->implode(', ') ?: '-';
        $message = $request->requested_from
            ? "Une demande de FC est arrivée par WhatsApp : {$request->name}, {$request->member_count} membres, {$request->city_village}. Services : {$chosen}. Demandeur : {$request->applicant_phone}. Elle est incomplète : appelez cette personne, puis complétez la demande en l'approuvant."
            : "Une nouvelle demande de FC a été soumise : {$request->name} par {$request->applicant_name} ({$request->applicant_phone}). Services : {$chosen}.";
        // Notifications belong to a SACCO: the default one, as this one does not exist yet
        $saccoId = Sacco::default()->id;
        foreach (User::whereHas('roles', fn ($query) => $query->where('name', 'super_admin'))->get() as $superAdmin) {
            MemberNotification::create([
                'user_id' => $superAdmin->id,
                'sender_id' => $request->requested_by,
                'title' => 'Nouvelle demande de création de FC',
                'message' => $message,
                'type' => 'system',
                'data' => [
                    'request_sacco_id' => $request->id,
                    'request_sacco_name' => $request->name,
                    'applicant_name' => $request->applicant_name,
                    'applicant_phone' => $request->applicant_phone,
                ],
                'read_at' => null,
                'sacco_id' => $saccoId,
            ]);
        }

        return $request;
    }

    /** Sent from WhatsApp, with things still to ask before it can be approved. */
    public function isIncomplete(): bool
    {
        return $this->requested_from !== null && $this->status === 'pending'
            && collect(self::RULES)->contains(fn ($rule, $field) => str_starts_with($rule, 'required') && blank($this->$field));
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * Get the SACCO associated with this request (based on code).
     */
    public function getSaccoAttribute()
    {
        if (!empty($this->code)) {
            return Sacco::where('code', $this->code)->first();
        }
        return null;
    }

    /**
     * Get the official user account associated with this request's SACCO.
     */
    public function getOfficialUserAttribute()
    {
        $sacco = $this->sacco;
        if ($sacco) {
            return \App\Services\SaccoOfficialAccountService::find($sacco);
        }
        return null;
    }
}
