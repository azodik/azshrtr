<?php

namespace App\Http\Controllers\Api\Concerns;

use App\Enums\AuditAction;
use App\Enums\EmailOtpPurpose;
use App\Models\User;
use App\Support\SupportedLocale;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

trait HandlesEmailAuth
{
    public function sendEmailOtp(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'preferred_locale' => ['sometimes', 'nullable', 'string', Rule::in(SupportedLocale::ALL)],
        ]);

        $this->emailOtp->send(
            $data['email'],
            EmailOtpPurpose::Login,
            $data['preferred_locale'] ?? SupportedLocale::fromRequest(),
        );

        return response()->json([
            'message' => 'If an account exists for that email, a sign-in code was sent.',
        ]);
    }

    public function verifyEmailOtp(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'code' => ['required', 'string', 'size:6'],
        ]);

        $user = $this->emailOtp->verify($data['email'], $data['code'], EmailOtpPurpose::Login);

        if ($user->mfaEnabled()) {
            $request->session()->put('mfa_pending_user_id', $user->id);
            $request->session()->put('mfa_pending_remember', false);

            return response()->json([
                'mfa_required' => true,
                'message' => 'Enter your authenticator or recovery code to continue.',
            ]);
        }

        Auth::login($user);
        $request->session()->regenerate();
        $this->maybePersistLocale($user, $request);
        $this->signInNotifier->recordSuccessfulLogin($user, $request);
        $this->audit->log(AuditAction::UserLoggedIn, $user);

        return response()->json($this->authPayload($user->fresh() ?? $user));
    }

    public function resendConfirmation(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->email_verified_at !== null) {
            return response()->json([
                'message' => 'Email is already verified.',
                'csrf_token' => csrf_token(),
            ]);
        }

        $this->emailVerification->issue($user);

        return response()->json([
            'message' => 'Confirmation email sent.',
            'csrf_token' => csrf_token(),
        ]);
    }

    public function verifyEmail(Request $request): JsonResponse
    {
        if ($request->filled('token')) {
            $user = $this->emailVerification->verifyToken($request->string('token')->toString());
            Auth::login($user);
            $request->session()->regenerate();

            return response()->json([
                'message' => 'Email verified.',
                ...$this->authPayload($user->fresh() ?? $user),
            ]);
        }

        if ($request->user() === null) {
            throw ValidationException::withMessages([
                'code' => ['Sign in to verify with a code, or use the email link.'],
            ]);
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'size:6'],
        ]);

        /** @var User $authUser */
        $authUser = $request->user();
        $user = $this->emailVerification->verifyCode($authUser, $validated['code']);
        $request->session()->regenerate();

        return response()->json([
            'message' => 'Email verified.',
            ...$this->authPayload($user->fresh() ?? $user),
        ]);
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'preferred_locale' => ['sometimes', 'nullable', 'string', Rule::in(SupportedLocale::ALL)],
        ]);

        $user = User::query()->where('email', $data['email'])->first();
        if ($user !== null) {
            $user->forceFill([
                'preferred_locale' => SupportedLocale::fromRequest($data['preferred_locale'] ?? null),
            ])->save();
        }

        Password::sendResetLink(['email' => $data['email']]);

        return response()->json(['message' => 'If that email exists, a reset link was sent.']);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password): void {
                $user->forceFill(['password' => Hash::make($password)])->save();
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'email' => [__($status)],
            ]);
        }

        return response()->json(['message' => 'Password reset successful.']);
    }
}
