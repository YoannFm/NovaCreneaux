<?php

namespace App\Plugins;

use App\Models\User;

/** Permission demandee par un bloc ou une astuce d'extension : une cle (site ou `id.cle`), Manifest::ADMIN_ONLY, ou aucune. */
final class PluginPermission
{
    public static function allows(User $user, ?string $permission): bool
    {
        return match ($permission) {
            null => true,
            Manifest::ADMIN_ONLY => $user->isAdmin(),
            default => $user->hasPermission($permission),
        };
    }
}
