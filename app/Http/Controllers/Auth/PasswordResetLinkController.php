<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    public function __construct(private readonly AuthService $authService)
    {
    }

    /**
     * Display the password reset link request view.
     */
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Handle an incoming password reset link request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
            'captcha' => ['required', 'string'],
        ], [
            'email.required' => 'Vui lòng nhập email.',
            'email.email' => 'Email không đúng định dạng.',
            'captcha.required' => 'Vui lòng nhập mã xác thực bảo mật CAPTCHA.',
        ]);

        if (! $this->authService->verifyCaptcha($request->input('captcha'))) {
            return back()
                ->withErrors(['captcha' => AuthService::INVALID_CAPTCHA_MESSAGE])
                ->withInput($request->only('email'));
        }

        $result = $this->authService->sendPasswordResetLink($request->input('email'));

        if ($result['sent']) {
            return back()->with('status', $result['message']);
        }

        return back()
            ->withErrors(['email' => $result['message']])
            ->withInput($request->only('email'));
    }
}
