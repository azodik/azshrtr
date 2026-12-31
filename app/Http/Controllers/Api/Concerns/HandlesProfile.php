<?php

namespace App\Http\Controllers\Api\Concerns;

use App\Enums\AuditAction;
use App\Models\User;
use App\Support\SupportedLocale;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

trait HandlesProfile
{
    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json($this->authPayload($user));
    }

    public function updateProfile(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'preferred_locale' => ['sometimes', 'required', 'string', Rule::in(SupportedLocale::ALL)],
            'theme_preference' => ['sometimes', 'required', 'string', Rule::in(['light', 'dark', 'system'])],
        ]);

        $updates = [];
        if (array_key_exists('name', $data)) {
            $updates['name'] = $data['name'];
        }
        if (array_key_exists('preferred_locale', $data)) {
            $updates['preferred_locale'] = SupportedLocale::normalize($data['preferred_locale']);
        }
        if (array_key_exists('theme_preference', $data)) {
            $updates['theme_preference'] = $data['theme_preference'];
        }

        if ($updates !== []) {
            $user->forceFill($updates)->save();
            $this->audit->log(AuditAction::ProfileUpdated, $user, null, 'user', (string) $user->id);
        }

        return response()->json($this->authPayload($user->fresh() ?? $user));
    }

    public function updatePassword(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ]);

        if (! Hash::check($data['current_password'], $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['Current password is incorrect.'],
            ]);
        }

        $user->forceFill(['password' => $data['password']])->save();
        $this->audit->log(AuditAction::PasswordChanged, $user, null, 'user', (string) $user->id);

        return response()->json(['message' => 'Password updated.']);
    }
}
