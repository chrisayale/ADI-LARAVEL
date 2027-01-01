<?php

namespace App\Support;

use App\Models\Sacco;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** What a member does for a living: one of the activities prepared by the administrator of the FC, or another one in words. */
class Activities
{
    /** The choice "other, to be specified" in the form; it is never saved. */
    public const OTHER = '__other';

    public const LENGTH = 100;

    public static function rules(?Sacco $sacco, bool $required): array
    {
        return [
            'activity' => [$required ? 'required' : 'nullable', 'string', Rule::in([...self::of($sacco), self::OTHER])],
            'activity_other' => ['nullable', 'required_if:activity,' . self::OTHER, 'string', 'max:' . self::LENGTH],
            'birth_date' => 'nullable|date|before:today|after:1900-01-01',
        ];
    }

    public static function messages(): array
    {
        return ['activity.required' => __('biz_required'), 'activity.in' => __('biz_unknown'), 'activity_other.required_if' => __('biz_specify')];
    }

    /** The activity to save, once the request is checked. */
    public static function chosen(Request $request, ?Sacco $sacco): ?string
    {
        if ($request->activity !== self::OTHER) {
            return $request->activity ?: null;
        }
        $typed = self::clean((string) $request->activity_other);

        // Typed by hand although it is in the list: the same spelling for everyone
        return collect(self::of($sacco))->first(fn (string $name) => mb_strtolower($name) === mb_strtolower($typed)) ?? $typed;
    }

    /** @return string[] */
    public static function of(?Sacco $sacco): array
    {
        return $sacco?->activities() ?? config('activities');
    }

    public static function clean(string $name): string
    {
        return trim(preg_replace('/\s+/u', ' ', $name));
    }
}
