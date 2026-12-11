<?php

declare(strict_types=1);

namespace App\Models;

use Laravel\Sanctum\PersonalAccessToken as SanctumPersonalAccessToken;

/**
 * FirmScope on User would otherwise make Sanctum's morphTo return null
 * (no firm context yet while resolving the bearer token), causing 401s
 * on every authenticated API request after a successful login.
 */
class PersonalAccessToken extends SanctumPersonalAccessToken
{
    public function tokenable()
    {
        return $this->morphTo('tokenable')->withoutGlobalScopes();
    }
}
