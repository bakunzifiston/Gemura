<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Services\Auth\PasswordResetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function __construct(private readonly PasswordResetService $resets) {}

    public function request(): View
    {
        return view('auth.forgot-password');
    }

    public function email(ForgotPasswordRequest $request): RedirectResponse
    {
        $this->resets->sendLink($request->validated('email'));

        // Same answer whether or not the address matched an account.
        return back()->with('status', __('auth_ui.reset.link_sent'));
    }

    public function edit(string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'valid' => strlen($token) === 64 && $this->resets->isValidToken($token),
        ]);
    }

    public function update(ResetPasswordRequest $request): RedirectResponse
    {
        $user = $this->resets->reset($request->validated('token'), $request->validated('password'));

        if ($user === null) {
            return back()->withErrors(['password' => __('auth_ui.reset.invalid_token')]);
        }

        return redirect()->route('login')->with('status', __('auth_ui.reset.done'));
    }
}
