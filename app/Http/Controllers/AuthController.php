<?php

namespace App\Http\Controllers;

use App\Services\FirebaseService;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class AuthController extends Controller
{
    public function __construct(private FirebaseService $firebase)
    {
    }

    public function showLogin(): View|RedirectResponse
    {
        if (session('admin.role') === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        try {
            $auth = $this->firebase->signInWithPassword($credentials['email'], $credentials['password']);
            $user = $this->firebase->get('users/'.$auth['localId'], $auth['idToken']);

            if (! is_array($user) || ($user['role'] ?? null) !== 'admin') {
                return back()->withInput($request->only('email'))->withErrors([
                    'email' => 'This account is not an admin.',
                ]);
            }

            session([
                'admin' => [
                    'uid' => $auth['localId'],
                    'email' => $auth['email'] ?? $credentials['email'],
                    'idToken' => $auth['idToken'],
                    'username' => $user['username'] ?? 'Admin',
                    'role' => $user['role'],
                ],
            ]);

            $request->session()->regenerate();

            return redirect()->route('admin.dashboard');
        } catch (RequestException $exception) {
            report($exception);

            return back()->withInput($request->only('email'))->withErrors([
                'email' => $this->firebaseLoginError($exception),
            ]);
        } catch (RuntimeException $exception) {
            report($exception);

            return back()->withInput($request->only('email'))->withErrors([
                'email' => $exception->getMessage(),
            ]);
        }
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget('admin');
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('success', 'Logged out successfully.');
    }

    private function firebaseLoginError(RequestException $exception): string
    {
        $message = $exception->response?->json('error.message');

        // return match ($message) {
        //     'EMAIL_NOT_FOUND', 'INVALID_PASSWORD', 'INVALID_LOGIN_CREDENTIALS' => 'Firebase rejected the email or password.',
        //     'USER_DISABLED' => 'This Firebase account is disabled.',
        //     default => app()->hasDebugModeEnabled()
        //         ? 'Firebase login failed: '.($message ?: $exception->getMessage())
        //         : 'Login failed. Check your Firebase settings, email, and password.',
        // };

        return 'Firebase login failed: ' . ($message ?: $exception->getMessage());
    }
}
