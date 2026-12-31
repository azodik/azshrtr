<?php

namespace App\Http\Controllers\Api;

use App\Enums\AuditAction;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Auth\EmailOtpService;
use App\Services\Auth\EmailVerificationService;
use App\Services\Auth\PasskeyService;
use App\Services\Auth\SignInNotifier;
use App\Services\OrganizationService;
use App\Support\SupportedLocale;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    use Concerns\HandlesEmailAuth;
    use Concerns\HandlesProfile;
    use Concerns\ResolvesAuthPayload;

    public function __construct(
        private readonly OrganizationService $organizations,
        private readonly AuditLogger $audit,
        private readonly EmailVerificationService $emailVerification,
        private readonly EmailOtpService $emailOtp,
        private readonly PasskeyService $passkeys,
        private readonly SignInNotifier $signInNotifier,
    ) {}

    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
            'accepted_terms' => ['accepted'],
            'preferred_locale' => ['sometimes', 'nullable', 'string', Rule::in(SupportedLocale::ALL)],
        ], [
            'accepted_terms.accepted' => 'You must accept the Privacy Policy and Terms of Service.',
        ]);

        $locale = SupportedLocale::fromRequest($data['preferred_locale'] ?? null);

        $user = User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'is_active' => true,
            'email_verified_at' => null,
            'preferred_locale' => $locale,
        ]);

        $this->organizations->createForUser($user);
        $this->audit->log(AuditAction::UserRegistered, $user);
        $this->emailVerification->issue($user);

        Auth::login($user);
        $request->session()->regenerate();

        return response()->json($this->authPayload($user->fresh() ?? $user), 201);
    }

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['sometimes', 'boolean'],
            'preferred_locale' => ['sometimes', 'nullable', 'string', Rule::in(SupportedLocale::ALL)],
        ]);

        if (! Auth::attempt(
            ['email' => $credentials['email'], 'password' => $credentials['password']],
            false,
        )) {
            throw ValidationException::withMessages([
                'email' => ['These credentials do not match our records.'],
            ]);
        }

        /** @var User $user */
        $user = Auth::user();
        $user->loadMissing('mfaSettings');

        if (! $user->is_active) {
            Auth::logout();
            throw ValidationException::withMessages([
                'email' => ['This account has been deactivated.'],
            ]);
        }

        if ($user->mfaEnabled()) {
            Auth::logout();
            $request->session()->put('mfa_pending_user_id', $user->id);
            $request->session()->put('mfa_pending_remember', (bool) ($credentials['remember'] ?? false));

            return response()->json([
                'mfa_required' => true,
                'message' => 'Enter your authenticator or recovery code to continue.',
            ]);
        }

        Auth::login($user, (bool) ($credentials['remember'] ?? false));
        $request->session()->regenerate();
        $this->maybePersistLocale($user, $request);
        $this->signInNotifier->recordSuccessfulLogin($user, $request);

        $this->audit->log(AuditAction::UserLoggedIn, $user);

        if ($user->email_verified_at === null) {
            $this->emailVerification->issue($user->fresh() ?? $user);
        }

        return response()->json($this->authPayload($user->fresh() ?? $user));
    }

    public function demoLogin(Request $request): JsonResponse
    {
        abort_unless((bool) config('azshrtr.demo.enabled'), 404);

        $user = User::query()->where('email', (string) config('azshrtr.demo.email'))->first();
        abort_if($user === null || ! $user->is_active, 404, 'Demo account is not available.');

        Auth::login($user, false);
        $request->session()->regenerate();
        $this->audit->log(AuditAction::UserLoggedIn, $user);

        return response()->json($this->authPayload($user->fresh() ?? $user));
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['ok' => true]);
    }

    public function passkeyLoginOptions(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['sometimes', 'nullable', 'email'],
        ]);

        $rpId = $request->getHost();

        return response()->json(
            $this->passkeys->authenticationOptions($rpId, $data['email'] ?? null),
        );
    }

    public function passkeyLoginVerify(Request $request): JsonResponse
    {
        $data = $request->validate([
            'credential' => ['required', 'array'],
            'credential.id' => ['required', 'string'],
            'credential.rawId' => ['required', 'string'],
            'credential.type' => ['required', 'string'],
            'credential.response' => ['required', 'array'],
        ]);

        $user = $this->passkeys->authenticate($data['credential'], $request->getHost());

        if ($user->mfaEnabled()) {
            // Passkey already proves possession; still honor MFA if enabled.
            Auth::logout();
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

    /**
     * @return array{user: array<string, mixed>, csrf_token: string}
     */

    /**
     * @return array<string, mixed>
     */
}
