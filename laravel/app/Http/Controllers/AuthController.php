<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AuthController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Auth/Login', [
            'termsVersion' => config('terms.version'),
        ]);
    }

    public function register(): Response
    {
        return Inertia::render('Auth/Register', [
            'termsVersion' => config('terms.version'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => strtolower(trim((string) $request->input('email'))),
        ]);
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'role' => ['nullable', Rule::in(['customer', 'producer', 'admin'])],
            'accepted_terms' => ['accepted'],
            'terms_version' => ['required', Rule::in([config('terms.version')])],
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if ($user && $user->hasLegacyPasswordHash()) {
            return back()
                ->withErrors(['email' => 'Invalid email or password.'])
                ->onlyInput('email');
        }

        if (! Auth::attempt([
            'email' => $credentials['email'],
            'password' => $credentials['password'],
        ], $request->boolean('remember'))) {
            return back()
                ->withErrors(['email' => 'Invalid email or password.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        $authenticatedUser = $request->user();

        $selectedRoleMatches = $credentials['role'] === 'admin'
            ? in_array($authenticatedUser->role, ['admin', 'administrator'], true)
            : $authenticatedUser->role === $credentials['role'];

        if (! empty($credentials['role']) && ! $selectedRoleMatches) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withErrors(['role' => 'This account does not match the selected workspace.'])
                ->onlyInput('email');
        }

        $isPendingProducer = $authenticatedUser->role === 'producer'
            && $authenticatedUser->status === 'pending';

        if ($authenticatedUser->status !== 'active' && ! $isPendingProducer) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withErrors(['email' => 'This account is not active.'])
                ->onlyInput('email');
        }

        $authenticatedUser->forceFill([
            'terms_accepted_at' => now(),
            'terms_accepted_version' => $credentials['terms_version'],
        ])->save();

        return to_route('dashboard');
    }

    public function createAccount(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => strtolower(trim((string) $request->input('email'))),
        ]);

        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', Rule::in(['customer', 'producer'])],
            'accepted_terms' => ['accepted'],
            'terms_version' => ['required', Rule::in([config('terms.version')])],
        ]);

        $user = User::create([
            'full_name' => trim($data['full_name']),
            'email' => strtolower(trim($data['email'])),
            'phone' => $data['phone'] ?? null,
            'password_hash' => Hash::make($data['password']),
            'role' => $data['role'],
            'status' => $data['role'] === 'producer' ? 'pending' : 'active',
            'terms_accepted_at' => now(),
            'terms_accepted_version' => $data['terms_version'],
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return to_route('dashboard');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('home');
    }
}
