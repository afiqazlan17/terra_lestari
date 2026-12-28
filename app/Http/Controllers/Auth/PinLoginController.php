<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Login is "tap your name, enter your PIN". The account password is only
 * ever asked for when setting or resetting a PIN.
 */
class PinLoginController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    private const LOCK_SECONDS = 900;

    public function index(): View
    {
        return view('auth.login', [
            'users' => User::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function show(User $user): View|RedirectResponse
    {
        $this->ensureActive($user);

        return $user->pin
            ? view('auth.pin', ['user' => $user])
            : redirect()->route('login.pin.edit', $user);
    }

    public function store(Request $request, User $user): RedirectResponse
    {
        $this->ensureActive($user);
        $request->validate(['pin' => ['required', 'digits_between:4,6']]);
        $this->ensureNotLocked($request, $user, 'pin');

        if (! $user->pin || ! Hash::check($request->string('pin'), $user->pin)) {
            $this->fail($request, $user, 'pin', 'PIN salah.');
        }

        return $this->signIn($request, $user);
    }

    public function editPin(User $user): View
    {
        $this->ensureActive($user);

        return view('auth.set-pin', ['user' => $user]);
    }

    public function updatePin(Request $request, User $user): RedirectResponse
    {
        $this->ensureActive($user);

        $validated = $request->validate([
            'password' => ['required', 'string'],
            'pin' => ['required', 'digits:6', 'confirmed'],
        ], [
            'pin.digits' => 'PIN mesti 6 angka.',
            'pin.confirmed' => 'Dua PIN tu tak sama.',
        ]);

        $this->ensureNotLocked($request, $user, 'password');

        if (! Hash::check($validated['password'], $user->password)) {
            $this->fail($request, $user, 'password', 'Kata laluan salah.');
        }

        $user->update(['pin' => $validated['pin']]);

        return $this->signIn($request, $user)->with('success', 'PIN baru disimpan. Lepas ni log masuk guna PIN je.');
    }

    private function signIn(Request $request, User $user): RedirectResponse
    {
        RateLimiter::clear($this->throttleKey($request, $user));
        Auth::login($user);
        $request->session()->regenerate();

        // Deliberately not redirect()->intended(): a stale intended URL from
        // an earlier visit to a role-gated page would land the user on a 403.
        return redirect()->route('dashboard');
    }

    private function ensureActive(User $user): void
    {
        abort_unless($user->is_active, 404);
    }

    private function ensureNotLocked(Request $request, User $user, string $field): void
    {
        $key = $this->throttleKey($request, $user);

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);

            throw ValidationException::withMessages([
                $field => "Terlalu banyak cubaan. Cuba lagi dalam {$minutes} minit.",
            ]);
        }
    }

    private function fail(Request $request, User $user, string $field, string $message): never
    {
        RateLimiter::hit($this->throttleKey($request, $user), self::LOCK_SECONDS);

        throw ValidationException::withMessages([$field => $message]);
    }

    private function throttleKey(Request $request, User $user): string
    {
        return 'pin-login|'.$user->id.'|'.$request->ip();
    }
}
