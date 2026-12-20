<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | User API key abilities
    |--------------------------------------------------------------------------
    |
    | Abilities that can be granted to a user's personal API keys. The value
    | for each ability is the web permission a user needs in order to see and
    | select it in the settings UI; null means every authenticated user can
    | grant it. Users can never grant abilities outside of this list.
    |
    */

    'user_abilities' => [
        'view-self' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Device API key abilities
    |--------------------------------------------------------------------------
    |
    | Abilities that can be granted to device API keys. Device keys can only
    | be created by users with the "manage api keys" permission and are never
    | tied to a user account.
    |
    */

    'device_abilities' => [
        'send-event-air-quality-data' => null,
        'check-event-air-quality' => null,
        'view-members' => null,
    ],

];
