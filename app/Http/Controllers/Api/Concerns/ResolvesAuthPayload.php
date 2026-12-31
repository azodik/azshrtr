<?php

namespace App\Http\Controllers\Api\Concerns;

use App\Models\User;
use App\Support\SupportedLocale;
use Illuminate\Http\Request;

trait ResolvesAuthPayload
{
    private function maybePersistLocale(User $user, Request $request): void
    {
        $locale = $request->input('preferred_locale');
        if (! is_string($locale) || $locale === '') {
            $locale = SupportedLocale::fromRequest();
            // Only persist Accept-Language when the user still has the default.
            if ($user->preferred_locale !== null && $user->preferred_locale !== SupportedLocale::DEFAULT) {
                return;
            }
        }

        $normalized = SupportedLocale::normalize($locale);
        if ($user->preferred_locale !== $normalized) {
            $user->forceFill(['preferred_locale' => $normalized])->save();
        }
    }

    public function authPayload(User $user): array
    {
        return [
            'user' => $this->serializeUser($user),
            'csrf_token' => csrf_token(),
        ];
    }

    public function serializeUser(User $user): array
    {
        $user->load([
            'mfaSettings',
            'organizations' => fn ($q) => $q->orderBy('name'),
        ]);

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'email_verified_at' => $user->email_verified_at?->toIso8601String(),
            'theme_preference' => $user->theme_preference,
            'preferred_locale' => $user->preferred_locale,
            'mfa_enabled' => $user->mfaEnabled(),
            'organizations' => $user->organizations->map(fn ($org) => [
                'id' => $org->id,
                'name' => $org->name,
                'slug' => $org->slug,
                'role' => $org->pivot->role instanceof \BackedEnum
                    ? $org->pivot->role->value
                    : $org->pivot->role,
            ])->values(),
        ];
    }
}
