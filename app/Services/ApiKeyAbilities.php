<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Central catalog and policy for API key abilities.
 *
 * User keys may only be granted abilities from the user catalog, and only
 * those the user is allowed to see. Device keys may only be granted
 * abilities from the device catalog and are managed by staff only.
 */
final class ApiKeyAbilities
{
    /**
     * The abilities grantable on user API keys, mapped to the web permission
     * required to see them (null = visible to everyone).
     *
     * @return array<string, string|null>
     */
    public static function userAbilities(): array
    {
        return config('api-keys.user_abilities', []);
    }

    /**
     * The abilities grantable on device API keys.
     *
     * @return list<string>
     */
    public static function deviceAbilities(): array
    {
        return array_keys(config('api-keys.device_abilities', []));
    }

    /**
     * The user abilities the given user is allowed to see and grant.
     *
     * @return list<string>
     */
    public static function visibleUserAbilities(User $user): array
    {
        $abilities = self::userAbilities();

        return array_values(array_filter(
            array_keys($abilities),
            static fn (string $ability): bool => ($abilities[$ability] ?? null) === null
                || $user->can($abilities[$ability]),
        ));
    }

    /**
     * Ensure the user is allowed to grant the given abilities to their own key.
     *
     * @param  list<string>  $abilities
     *
     * @throws HttpException
     */
    public static function assertUserMayGrant(User $user, array $abilities): void
    {
        $unknown = array_diff($abilities, self::visibleUserAbilities($user));

        if ($unknown !== []) {
            abort(403, 'You are not allowed to grant these abilities to your own API key.');
        }
    }

    /**
     * Ensure the given abilities are all valid device abilities.
     *
     * @param  list<string>  $abilities
     *
     * @throws HttpException
     */
    public static function assertDeviceAbilities(array $abilities): void
    {
        $unknown = array_diff($abilities, self::deviceAbilities());

        if ($unknown !== []) {
            abort(403, 'These abilities cannot be granted to a device API key.');
        }
    }
}
