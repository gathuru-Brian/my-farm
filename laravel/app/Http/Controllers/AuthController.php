<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{
    public function create(string $role = 'customer'): Response
    {
        abort_unless(in_array($role, ['customer', 'producer', 'admin'], true), 404);

        return Inertia::render('Auth/Login', [
            'loginRole' => $role,
            'termsVersion' => config('terms.version'),
            'socialProviders' => $this->socialProviders(),
        ]);
    }

    public function register(): Response
    {
        return Inertia::render('Auth/Register', [
            'termsVersion' => config('terms.version'),
            'socialProviders' => $this->socialProviders(),
        ]);
    }

    public function socialRedirect(Request $request, string $provider): RedirectResponse
    {
        abort_unless(in_array($provider, ['google', 'facebook', 'github'], true), 404);
        abort_unless($this->socialProviderConfigured($provider), 503, 'Social sign-in is not configured yet.');

        $intent = $request->query('intent', 'login');
        abort_unless(in_array($intent, ['login', 'register'], true), 422);
        if ($intent === 'register') {
            $data = $request->validate([
                'role' => ['required', Rule::in(['customer', 'producer'])],
                'accepted_terms' => ['accepted'],
                'terms_version' => ['required', Rule::in([config('terms.version')])],
            ]);
            $request->session()->put('social_login_intent', [
                'mode' => 'register',
                'role' => $data['role'],
                'terms_version' => $data['terms_version'],
            ]);
        } else {
            $role = $request->query('role', 'customer');
            abort_unless(in_array($role, ['customer', 'producer', 'admin'], true), 422);
            $request->session()->put('social_login_intent', ['mode' => 'login', 'role' => $role]);
        }

        $driver = Socialite::driver($provider);
        if ($provider === 'github') {
            $driver->scopes(['user:email']);
        }

        return $driver->redirect();
    }

    public function socialCallback(Request $request, string $provider): RedirectResponse
    {
        abort_unless(in_array($provider, ['google', 'facebook', 'github'], true), 404);
        if (! $this->socialProviderConfigured($provider)) {
            return to_route('login')->withErrors(['email' => 'Social sign-in is not configured yet.']);
        }

        try {
            $identity = Socialite::driver($provider)->user();
        } catch (\Throwable) {
            $request->session()->forget('social_login_intent');

            return to_route('login')->withErrors(['email' => 'We could not verify that social account. Please try again.']);
        }

        $email = strtolower(trim((string) $identity->getEmail()));
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $request->session()->forget('social_login_intent');

            return to_route('login')->withErrors(['email' => 'That social account did not provide a usable email address.']);
        }

        $user = User::query()
            ->where('social_provider', $provider)
            ->where('social_provider_id', (string) $identity->getId())
            ->first();
        $intent = $request->session()->pull('social_login_intent', ['mode' => 'login']);

        if (! $user && ($intent['mode'] ?? 'login') === 'register') {
            if (User::query()->where('email', $email)->exists()) {
                return to_route('login')->withErrors(['email' => 'An account already uses that email. Sign in with its existing method first.']);
            }

            $role = $intent['role'] ?? 'customer';
            $user = User::create([
                'full_name' => trim((string) ($identity->getName() ?: strstr($email, '@', true) ?: 'Modern Farms user')),
                'email' => $email,
                'social_provider' => $provider,
                'social_provider_id' => (string) $identity->getId(),
                'password_hash' => Str::random(64),
                'role' => $role,
                'status' => $role === 'producer' ? 'pending' : 'active',
                'terms_accepted_at' => now(),
                'terms_accepted_version' => $intent['terms_version'] ?? config('terms.version'),
            ]);
        }

        if (! $user) {
            $loginPath = $this->loginPathForRole($intent['role'] ?? null);

            return ($intent['mode'] ?? 'login') === 'register'
                ? to_route('register')->withErrors(['email' => 'No account is linked to that social sign-in. Create an account first.'])
                : redirect($loginPath)->withErrors(['email' => 'No account is linked to that social sign-in. Create an account first.']);
        }

        $loginRole = $intent['role'] ?? null;
        $roleMatches = $loginRole === 'admin'
            ? in_array($user->role, ['admin', 'administrator'], true)
            : $loginRole === null || $user->role === $loginRole;

        if (($intent['mode'] ?? 'login') === 'login' && ! $roleMatches) {
            return redirect($this->loginPathForRole($loginRole))
                ->withErrors(['email' => 'This account does not match this sign-in page. Choose the matching workspace.']);
        }

        $isPendingProducer = $user->role === 'producer' && $user->status === 'pending';
        if ($user->status !== 'active' && ! $isPendingProducer) {
            return to_route('login')->withErrors(['email' => 'This account is not active.']);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    private function loginPathForRole(?string $role): string
    {
        return match ($role) {
            'producer' => '/login/producer',
            'admin' => '/login/admin',
            default => '/login/customer',
        };
    }

    /** @return array<string, bool> */
    private function socialProviders(): array
    {
        return collect(['google', 'facebook', 'github'])
            ->mapWithKeys(fn (string $provider): array => [$provider => $this->socialProviderConfigured($provider)])
            ->all();
    }

    private function socialProviderConfigured(string $provider): bool
    {
        return filled(config("services.{$provider}.client_id")) && filled(config("services.{$provider}.client_secret"));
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

        return redirect()->intended(route('dashboard'));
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
