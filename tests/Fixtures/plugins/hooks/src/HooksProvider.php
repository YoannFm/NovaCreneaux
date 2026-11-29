<?php

namespace NovaPlugin\Hooks;

use App\Documents\DocumentData;
use App\Documents\DocumentType;
use App\Documents\MailFrame;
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

        // API 4 : e-mail et PDF personnalisables dans Admin > Modeles (envoi : SummaryMail, PDF : DocumentPdf)
        $this->document('resume', DocumentType::MAIL, 'Résumé de mes réservations', 'Envoyé après chaque réservation.',
            ['ressource' => ['Ressource réservée', 'CDI']], [],
            fn () => MailFrame::design('Résumé - {{ site }}', 'Votre résumé', [MailFrame::block('text', ['html' => '<p>Vous avez réservé : {{ ressource }}.</p>'])]),
            fn () => new DocumentData(['ressource' => 'CDI']));
        $this->document('passages', DocumentType::PDF, 'Liste des passages', 'Export des passages comptés.', [],
            ['passages' => ['label' => 'Passages', 'kind' => 'table', 'columns' => ['nom' => 'Nom', 'heure' => 'Heure']]],
            fn () => ['blocks' => [
                MailFrame::block('heading', ['html' => 'Passages']),
                MailFrame::block('table', ['dataset' => 'passages', 'columns' => ['nom', 'heure']]),
            ]],
            fn () => new DocumentData([], ['passages' => DocumentData::table([['nom' => 'Léa Dubois', 'heure' => '10:05']])]));

        // API 5 : page personnalisable (la vue `hooks::mine` inclut documents.page)
        $this->page('mes_passages', 'Mes passages', 'Page du compte : nombre de réservations.', 'hooks::mine', [
            'count' => ['label' => 'Nombre de réservations', 'view' => 'hooks::widgets.count', 'required' => true],
        ], fn () => ['blocks' => [
            MailFrame::block('heading', ['html' => 'Mes passages']),
            MailFrame::block('widget', ['widget' => 'count']),
        ]], preview: fn () => ['count' => 3]);

        $this->daily('bilan', fn () => Cache::put(self::LAST_RUN, now()->toIso8601String()), '06:30');
    }
}
