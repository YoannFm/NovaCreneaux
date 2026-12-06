<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Adresse IP bloquee sur les pages de connexion jusqu'a `blocked_until` ; `strikes` compte les blocages successifs (duree
 * croissante). La ligne reste apres la fin du blocage pour s'en souvenir (Services\Security\IpBlocker).
 */
class BlockedIp extends Model
{
    protected $fillable = ['ip', 'reason', 'blocked_until', 'strikes'];

    protected function casts(): array
    {
        return ['blocked_until' => 'datetime', 'strikes' => 'integer'];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('blocked_until', '>', now());
    }
}
