<?php

namespace NovaPlugin\Hooks;

use App\Events\ReservationCreated;
use App\Plugins\PluginProvider;
use Illuminate\Support\Facades\Cache;

class HooksProvider extends PluginProvider
{
    public const COUNTER = 'plugin-hooks-reservations';
    public const LAST_RUN = 'plugin-hooks-daily';

    public function boot(): void
    {
        $this->loadViews();
        $this->userRoutes('routes/user.php');
        $this->publicRoutes('routes/public.php');

        $this->listen(ReservationCreated::class, function (ReservationCreated $event) {
            if ($this->setting('compter')) {
                Cache::increment(self::COUNTER);
            }
        });

        $this->dashboardWidget('Exemple', 'hooks::widget', 'voir', fn () => [
            'titre' => $this->setting('titre'),
            'compte' => (int) Cache::get(self::COUNTER, 0),
            'objectif' => $this->setting('objectif'),
        ], 'bi-stars');

        $this->daily('bilan', fn () => Cache::put(self::LAST_RUN, now()->toIso8601String()), '06:30');
    }
}
