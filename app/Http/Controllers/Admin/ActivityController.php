<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Activities;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** The list of business activities proposed when a member is created. */
class ActivityController extends Controller
{
    private const MAX = 100;

    public function edit(Request $request)
    {
        $sacco = $request->user()->sacco;
        abort_unless($sacco, 403);
        $used = User::where('sacco_id', $sacco->id)->role('member')->whereNotNull('activity')->toBase()
            ->selectRaw('activity, COUNT(*) as members')->groupBy('activity')->orderByDesc('members')->orderBy('activity')->pluck('members', 'activity');

        return view('admin.users.activities', ['list' => $sacco->activities(), 'others' => $used->except($sacco->activities())]);
    }

    public function update(Request $request)
    {
        $sacco = $request->user()->sacco;
        abort_unless($sacco, 403);
        $request->validate(['activities' => 'required|string|max:20000'], ['activities.required' => __('biz_empty')]);

        $list = collect(preg_split('/\R/u', $request->activities))->map(Activities::clean(...))
            // "Other" is always proposed after the list
            ->reject(fn (string $name) => $name === '' || in_array(mb_strtolower($name), ['autre', 'autres', 'other'], true))
            ->unique(fn (string $name) => mb_strtolower($name))->values();
        $problem = match (true) {
            $list->isEmpty() => __('biz_empty'),
            $list->count() > self::MAX => __('biz_too_many', ['count' => self::MAX]),
            $list->contains(fn (string $name) => mb_strlen($name) > Activities::LENGTH) => __('biz_too_long', ['count' => Activities::LENGTH]),
            default => null,
        };
        if ($problem) {
            throw ValidationException::withMessages(['activities' => $problem]);
        }

        // Members keep what was saved for them, also when it leaves the list
        $sacco->update(['settings' => ['activities' => $list->all()] + ($sacco->settings ?? [])]);

        return redirect()->route('admin.activities.edit')->with('success', __('biz_saved', ['count' => $list->count()]));
    }
}
