<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $isProducer = $user->role === 'producer';
        $request->merge([
            'username' => $request->filled('username')
                ? strtolower(trim((string) $request->input('username')))
                : null,
        ]);
        $mpesaNumberRule = $isProducer && $request->input('mpesa_account_type') === 'phone'
            ? 'regex:/^(?:(?:\+?254)|0)?[17]\d{8}$/'
            : 'digits_between:5,10';

        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'username' => [
                'nullable',
                'string',
                'min:3',
                'max:40',
                'regex:/^[A-Za-z0-9._-]+$/',
                Rule::unique('users', 'username')->ignore($user->id),
            ],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^(?:(?:\+?254)|0)?[17]\d{8}$/'],
            'profile_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'mpesa_account_type' => [$isProducer ? 'nullable' : 'prohibited', Rule::in(['till', 'paybill', 'phone'])],
            'mpesa_business_number' => [$isProducer ? 'nullable' : 'prohibited', 'required_with:mpesa_account_type', 'string', 'max:30', $mpesaNumberRule],
            'mpesa_account_number' => [$isProducer ? 'nullable' : 'prohibited', 'required_if:mpesa_account_type,paybill', 'prohibited_unless:mpesa_account_type,paybill', 'string', 'max:50'],
            'mpesa_account_name' => [$isProducer ? 'nullable' : 'prohibited', 'required_with:mpesa_account_type', 'string', 'max:150'],
        ]);

        $oldPhoto = $user->profile_photo_path;
        $user->fill([
            'full_name' => trim($data['full_name']),
            'username' => $data['username'] ?? null,
            'phone' => $data['phone'] ?? null,
        ]);

        if ($isProducer) {
            $user->fill([
                'mpesa_account_type' => $data['mpesa_account_type'] ?? null,
                'mpesa_business_number' => ($data['mpesa_account_type'] ?? null) ? ($data['mpesa_business_number'] ?? null) : null,
                'mpesa_account_number' => ($data['mpesa_account_type'] ?? null) === 'paybill' ? ($data['mpesa_account_number'] ?? null) : null,
                'mpesa_account_name' => $data['mpesa_account_type'] ? ($data['mpesa_account_name'] ?? null) : null,
            ]);
        }

        if ($request->hasFile('profile_photo')) {
            $photoPath = $request->file('profile_photo')->store('profile-photos', 'public');

            if ($photoPath === false) {
                return back()->withErrors([
                    'profile_photo' => 'The photo could not be saved. Check storage availability and try again.',
                ]);
            }

            $user->profile_photo_path = $photoPath;
        }

        $user->save();

        if ($oldPhoto && $oldPhoto !== $user->profile_photo_path) {
            Storage::disk('public')->delete($oldPhoto);
        }

        return back()->with('status', 'Profile updated.');
    }
}
