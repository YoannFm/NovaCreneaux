<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlockedIp;
use App\Services\Security\IpBlocker;

/** Parametres > Securite : debloquer une adresse IP bloquee apres trop de connexions refusees (administrateurs). */
class BlockedIpController extends Controller
{
    public function destroy(BlockedIp $blockedIp, IpBlocker $blocker)
    {
        $blocker->unblock($blockedIp);

        return back()->with('success', "L'adresse {$blockedIp->ip} est débloquée.");
    }
}
