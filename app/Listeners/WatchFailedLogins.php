<?php

namespace App\Listeners;

use App\Services\Security\IpBlocker;
use Illuminate\Auth\Events\Failed;

/** Compte les connexions refusees par adresse IP pour IpBlocker. */
class WatchFailedLogins
{
    public function __construct(private IpBlocker $blocker) {}

    public function handle(Failed $event): void
    {
        $this->blocker->recordFailure(request()->ip());
    }
}
