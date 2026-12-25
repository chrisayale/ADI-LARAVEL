<?php

namespace App\Services;

use App\Models\Sacco;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** The official account is the first administrator of a SACCO. */
class SaccoOfficialAccountService
{
    /**
     * @return array{0: User, 1: string} The account, and its password to hand over once
     */
    public static function create(Sacco $sacco, ?string $email = null, ?string $password = null): array
    {
        $password ??= Str::password(12, symbols: false);

        $user = User::create([
            'name' => 'Compte Officiel - ' . $sacco->name,
            'email' => $email ?? self::availableEmail($sacco->name),
            'password' => Hash::make($password),
            'sacco_id' => $sacco->id,
            'status' => 'active',
        ]);
        $user->assignRole('admin');

        return [$user, $password];
    }

    /** The official account of a SACCO, even after the SACCO was renamed. */
    public static function find(Sacco $sacco): ?User
    {
        return User::where('sacco_id', $sacco->id)
            ->where(fn ($query) => $query->where('name', 'like', 'Compte Officiel - %')
                ->orWhere(fn ($query) => $query->whereNotNull('email')->where('email', $sacco->official_email)
                    ->whereHas('roles', fn ($roles) => $roles->where('name', 'admin'))))
            ->orderBy('id')->first();
    }

    public static function availableEmail(string $saccoName): string
    {
        $name = preg_replace('/[^a-z0-9]/', '', Str::lower(Str::ascii($saccoName))) ?: 'sacco';
        $email = "{$name}@adi.com";

        for ($number = 1; User::where('email', $email)->exists(); $number++) {
            $email = "{$name}{$number}@adi.com";
        }

        return $email;
    }
}
