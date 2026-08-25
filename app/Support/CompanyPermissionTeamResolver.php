<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Contracts\PermissionsTeamResolver;

class CompanyPermissionTeamResolver implements PermissionsTeamResolver
{
    public const PLATFORM_TEAM_ID = 0;

    private int|string $teamId = self::PLATFORM_TEAM_ID;

    public function setPermissionsTeamId(int|string|Model|null $id): void
    {
        if ($id instanceof Model) {
            $id = $id->getKey();
        }

        $this->teamId = $id ?? self::PLATFORM_TEAM_ID;
    }

    public function getPermissionsTeamId(): int|string
    {
        return $this->teamId;
    }
}
