<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Http\Request;

/** Members recorded without a phone number: the numbers are typed on one page, and nothing else is asked. */
class MissingPhoneController extends Controller
{
    /** Members of the SACCO without a number. Also used to count them. */
    public static function members()
    {
        return User::inCurrentSacco()->role('member')->where(fn ($query) => $query->whereNull('phone_number')->orWhere('phone_number', ''));
    }

    public function index(Request $request)
    {
        $zone = $request->integer('zone') ?: null;

        return view('admin.users.phones', [
            'zone' => $zone,
            'total' => self::members()->count(),
            'zones' => Zone::orderBy('name')->get(),
            'members' => self::members()->when($zone, fn ($query) => $query->where('zone_id', $zone))->with('zone')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['phones' => 'required|array', 'phones.*' => 'nullable|string|max:30', 'shared' => 'array']);
        $typed = array_filter($data['phones'], fn ($phone) => trim((string) $phone) !== '');
        // Only members who still have no number: a page left open never replaces one
        $members = self::members()->whereKey(array_keys($typed))->get()->keyBy('id');

        $errors = [];
        $saved = 0;
        foreach ($typed as $id => $phone) {
            if (! $member = $members->get($id)) {
                continue;
            }
            $phone = User::normalizePhone($phone);
            if (! preg_match('/^\+[1-9][0-9]{11}$/D', (string) $phone)) {
                $errors["phones.{$id}"] = __('mp_bad');
            } elseif (($owner = User::inCurrentSacco()->withPhone($phone)->first()) && ! isset($data['shared'][$id])) {
                $errors["shared.{$id}"] = __('mp_taken', ['name' => $owner->name]);
            } else {
                $member->update(['phone_number' => $phone]);
                $saved++;
            }
        }

        $redirect = redirect()->route('admin.users.phones', array_filter(['zone' => $request->integer('zone')]));
        if ($saved) {
            $redirect->with('success', __('mp_saved', ['count' => $saved]));
        }

        // The refused numbers stay in their box
        return $errors ? $redirect->withErrors($errors)->withInput() : $redirect;
    }
}
