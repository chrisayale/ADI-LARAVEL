<?php

namespace App\Http\Controllers\Admin\Concerns;

use App\Models\Sacco;
use App\Models\User;
use App\Support\Activities;
use App\Support\TenantContext;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** The form of a person, whatever the role: same checks when the account is created and when it is changed. */
trait SavesPeople
{
    /** Goes back to the form with every error at once, never with the password or the PIN. */
    protected function checkPerson(Request $request, ?User $user, array $rules): void
    {
        foreach (['phone_number', 'next_of_kin_phone'] as $phone) {
            if (is_string($request->input($phone))) {
                $request->merge([$phone => User::normalizePhone($request->input($phone))]);
            }
        }

        $unique = fn (string $column) => Rule::unique('users', $column)->ignore($user?->id);
        // The same person may be in another SACCO, with the same identity document
        $saccoId = $user ? $user->sacco_id : (TenantContext::id() ?? $request->user()->sacco_id ?? Sacco::default()->id);
        $phone = ['required', 'string', 'regex:/^\+[0-9]{12}$/'];
        $byPin = $request->input('auth_method') === 'pin';
        // Choosing the other way to sign in without giving its code would lock the person out
        $needed = ! $user || ($byPin ? ! $user->pin_code : (bool) $user->pin_code);

        $validator = Validator::make($request->all(), $rules + [
            'name' => 'required|string|max:255',
            'email' => ['nullable', 'string', 'email', 'max:255', $unique('email')],
            'phone_number' => $phone,
            'address' => 'required|string',
            'national_id' => ['required', 'string', $unique('national_id')->where('sacco_id', $saccoId)],
            'gender' => 'nullable|in:male,female,other',
            'membership_number' => ['nullable', 'string', $unique('membership_number')],
            'membership_date' => 'nullable|date',
            'employee_id' => ['nullable', 'string', $unique('employee_id')],
            'employment_date' => 'nullable|date',
            'position' => 'nullable|string|max:255',
            'status' => 'required|in:active,inactive,suspended,pending',
            'next_of_kin_name' => 'required|string|max:255',
            'next_of_kin_phone' => $phone,
            'next_of_kin_relationship' => 'required|string|max:100',
            'profile_photo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'auth_method' => 'required|in:password,pin',
        ] + ($byPin
            ? ['pin' => [$needed ? 'required' : 'nullable', 'string', 'digits:4', 'confirmed']]
            : ['password' => [$needed ? 'required' : 'nullable', 'string', 'min:8', 'confirmed']]),
            Activities::messages() + ['email.unique' => __('pn_email_taken'), 'phone_number.regex' => __('pn_phone_wrong'), 'next_of_kin_phone.regex' => __('pn_phone_wrong')]);

        if ($validator->fails()) {
            throw new HttpResponseException(redirect()->back()->withErrors($validator)
                ->withInput($request->except(['password', 'password_confirmation', 'pin', 'pin_confirmation', 'profile_photo'])));
        }
    }

    /** What is common to every role, ready to be saved. */
    protected function personData(Request $request, ?User $user = null): array
    {
        $data = $request->only(['name', 'phone_number', 'address', 'national_id', 'status', 'next_of_kin_name', 'next_of_kin_phone', 'next_of_kin_relationship']);
        $data['email'] = trim((string) $request->email) ?: ($user?->email ?? User::freeEmail($request->name));
        if ($request->has('gender')) {
            $data['gender'] = $request->gender;
        }

        if ($request->auth_method === 'pin') {
            if ($request->filled('pin')) {
                $data['pin_code'] = Hash::make($request->pin);
            }
            if (! $user) {
                $data['password'] = Hash::make(Str::random(16)); // the column cannot be empty
            }
        } else {
            $data['pin_code'] = null;
            if ($request->filled('password')) {
                $data['password'] = Hash::make($request->password);
            }
        }

        if ($request->hasFile('profile_photo')) {
            if ($user?->profile_photo) {
                Storage::disk('public')->delete($user->profile_photo);
            }
            $data['profile_photo'] = $request->file('profile_photo')->store('profile-photos', 'public');
        }

        return $data;
    }
}
