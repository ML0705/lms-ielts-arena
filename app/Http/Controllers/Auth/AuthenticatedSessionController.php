<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function __construct(private readonly AuthService $authService)
    {
    }

    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login', [
            'requiresCaptcha' => $this->authService->requiresLoginCaptcha(),
        ]);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        if ($this->authService->requiresLoginCaptcha() && ! $this->authService->verifyCaptcha($request->input('captcha'))) {
            return back()
                ->withErrors(['captcha' => AuthService::INVALID_CAPTCHA_MESSAGE])
                ->withInput($request->only('email', 'remember'));
        }

        $request->authenticate();

        $request->session()->regenerate();

        $user = Auth::user();
        $redirectUrl = $this->authService->redirectUrlFor($user);

        if (! $user->isActive()) {
            return redirect()->to($redirectUrl);
        }

        return redirect()->intended($redirectUrl);
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
