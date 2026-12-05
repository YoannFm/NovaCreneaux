<?php

namespace App\Documents;

use App\Models\Reservation;
use App\Services\OtpService;
use App\Documents\MailFrame as F;

/** Documents du site : ses e-mails (et les PDF de ReservationsPdf), avec leurs variables, leurs donnees et leur modele d'origine. */
final class SiteDocuments
{
    private const GROUP = 'E-mails du site';
    private const RESERVATION_VARIABLES = [
        'eleve' => ['Nom de la personne', 'Léa Dubois'],
        'ressource' => ['Ressource', 'CDI'],
        'creneau' => ['Créneau', 'Midi'],
        'date' => ['Date de la séance', 'jeudi 26 novembre 2026'],
        'horaire' => ['Horaire', '12:00 - 13:00'],
    ];
    private const RESERVATION_DATASET = ['reservation' => ['label' => 'Détail de la réservation', 'kind' => 'details']];

    /** @return list<DocumentType> e-mails, PDF, puis pages du site */
    public static function all(): array
    {
        return [...self::mails(), ...ReservationsPdf::types(), ...SitePageTypes::all()];
    }

    /** @return list<DocumentType> */
    private static function mails(): array
    {
        return [
            self::mail('mail.reservation_confirmed', 'Réservation confirmée', 'À chaque réservation (si la personne le veut).',
                self::RESERVATION_VARIABLES, self::RESERVATION_DATASET,
                fn () => F::design('Réservation confirmée - {{ site }}', 'Réservation confirmée', [
                    F::block('text', ['html' => '<p>Bonjour <strong>{{ eleve }}</strong>,</p><p>Votre réservation est confirmée :</p>', 'margin_bottom' => 4]),
                    F::block('details', ['dataset' => 'reservation']),
                ])),
            self::mail('mail.reservation_cancelled', 'Réservation annulée', 'Annulation par la personne ou par l\'établissement (avec le motif).',
                self::RESERVATION_VARIABLES + [
                    'annulee_par' => ['« par un administrateur » si l\'établissement a annulé', ' par un administrateur'],
                    'motif' => ['Motif de l\'annulation', 'Fermeture exceptionnelle'],
                ], self::RESERVATION_DATASET,
                fn () => F::design('Réservation annulée - {{ site }}', 'Réservation annulée', [
                    F::block('text', ['html' => '<p>Bonjour <strong>{{ eleve }}</strong>,</p><p>Votre réservation a été annulée{{ annulee_par }} :</p>', 'margin_bottom' => 4]),
                    F::block('details', ['dataset' => 'reservation']),
                    F::block('text', ['html' => '<p><strong>Motif :</strong> {{ motif }}</p>', 'show_if' => 'motif', 'padding_top' => 6]),
                ])),
            self::mail('mail.reservation_rescheduled', 'Horaire modifié', 'Quand l\'horaire d\'un créneau réservé change.',
                self::RESERVATION_VARIABLES + [
                    'ancien_horaire' => ['Ancien horaire', '12:30 - 13:30'],
                ], self::RESERVATION_DATASET,
                fn () => F::design('Horaire modifié - {{ site }}', 'Horaire modifié', [
                    F::block('text', ['html' => '<p>Bonjour <strong>{{ eleve }}</strong>,</p><p>L\'horaire d\'un créneau que vous avez réservé a changé. Votre réservation est conservée :</p>', 'margin_bottom' => 4]),
                    F::block('details', ['dataset' => 'reservation']),
                    F::block('text', ['html' => '<p><strong>Nouvel horaire :</strong> {{ horaire }}<br><span style="color: #6b7280">Ancien horaire : {{ ancien_horaire }}</span></p>'
                        . '<p>Si ce nouvel horaire ne vous convient pas, vous pouvez annuler votre réservation depuis le site.</p>', 'padding_top' => 6]),
                ])),
            self::mail('mail.account_deleted', 'Compte supprimé', 'Avis de suppression d\'un compte (par un administrateur ou par la personne).',
                ['nom' => ['Nom de la personne', 'Léa Dubois'], 'par_administrateur' => ['« oui » si un administrateur a supprimé le compte', 'oui']], [],
                fn () => F::design('Votre compte a été supprimé - {{ site }}', 'Compte supprimé', [
                    F::block('text', ['html' => '<p>Bonjour <strong>{{ nom }}</strong>,</p>', 'margin_bottom' => 0]),
                    F::block('text', ['html' => '<p>Votre compte {{ site }} a été supprimé par un administrateur. Vos réservations ont été supprimées avec lui.</p><p>Si vous pensez qu\'il s\'agit d\'une erreur, contactez {{ contact }}.</p>',
                        'show_if' => 'par_administrateur', 'margin_bottom' => 0]),
                    F::block('text', ['html' => '<p>Votre compte {{ site }} a bien été supprimé, à votre demande. Vos réservations ont été supprimées avec lui.</p><p>Si vous n\'êtes pas à l\'origine de cette suppression, prévenez {{ contact }} sans attendre.</p>',
                        'show_if' => 'par_administrateur', 'show_when' => 'empty']),
                ])),
            self::mail('mail.email_changed', 'Adresse e-mail modifiée', 'Envoyé à l\'ancienne adresse quand l\'adresse d\'un compte change.',
                ['nom' => ['Nom de la personne', 'Léa Dubois'], 'nouvelle_adresse' => ['Nouvelle adresse', 'lea.dubois@exemple.fr']], [],
                fn () => F::design('Adresse e-mail modifiée - {{ site }}', 'Adresse e-mail modifiée', [
                    F::block('text', ['html' => '<p>Bonjour <strong>{{ nom }}</strong>,</p><p>L\'adresse e-mail de votre compte {{ site }} vient d\'être remplacée par <strong>{{ nouvelle_adresse }}</strong>. Les prochains messages du site y seront envoyés.</p>'
                        . '<p>Si vous n\'êtes pas à l\'origine de ce changement, prévenez {{ contact }} sans attendre : quelqu\'un a peut-être utilisé votre compte.</p>']),
                ])),
            self::linkMail('mail.email_verification', 'Confirmation de l\'adresse', 'Lien pour confirmer l\'adresse e-mail d\'un compte.',
                'Confirmer votre adresse e-mail - {{ site }}', 'Adresse e-mail',
                '<p>Bonjour <strong>{{ nom }}</strong>,</p><p>Pour utiliser votre compte {{ site }}, confirmez que cette adresse e-mail vous appartient :</p>',
                'Confirmer mon adresse', ['<p>Ce lien est valable {{ validite }} minutes.</p><p>Si vous n\'avez pas de compte sur ce site, ignorez ce message.</p>']),
            self::linkMail('mail.password_reset', 'Mot de passe oublié', 'Lien pour choisir un nouveau mot de passe.',
                'Réinitialiser votre mot de passe - {{ site }}', 'Nouveau mot de passe',
                '<p>Bonjour <strong>{{ nom }}</strong>,</p><p>Une demande de réinitialisation du mot de passe de votre compte {{ site }} a été faite. Cliquez sur le bouton pour en choisir un nouveau :</p>',
                'Choisir un nouveau mot de passe', ['<p>Ce lien est valable {{ validite }} minutes et ne sert qu\'une fois.</p><p>Si vous n\'êtes pas à l\'origine de cette demande, ignorez ce message : votre mot de passe actuel reste valable.</p>']),
            self::mail('mail.mfa_code', 'Code de vérification', 'Code de double authentification envoyé par e-mail.',
                ['code' => ['Code', '482 913'], 'validite' => ['Validité (minutes)', (string) OtpService::EXPIRY_MINUTES]], [],
                fn () => F::design('Code de vérification - {{ site }}', 'Code de vérification', [
                    F::block('text', ['html' => '<p>Voici votre code de double authentification. Il est valable <strong>{{ validite }} minutes</strong>.</p>']),
                    F::block('text', ['html' => '{{ code }}', 'align' => 'center', 'font' => 'courier', 'font_size' => 34, 'font_weight' => 'bold', 'letter_spacing' => 8,
                        'line_height' => 120, 'border_width' => 2, 'border_color' => 'primary', 'radius' => 6, 'padding_top' => 18, 'padding_bottom' => 18, 'padding_x' => 18,
                        'margin_x' => -1, 'margin_bottom' => 20]),
                    F::note('<p>Si vous n\'êtes pas à l\'origine de cette demande, ignorez ce message : votre compte reste sécurisé.</p>'),
                ])),
            self::mail('mail.admin_alert', 'Alerte aux administrateurs', 'Panne que personne ne verrait sans ouvrir l\'administration : sauvegarde automatique en échec, tâche planifiée arrêtée.',
                ['probleme' => ['Ce qui ne va pas', 'La sauvegarde automatique a échoué'], 'detail' => ['Détail et marche à suivre', 'Espace disque insuffisant.'],
                    'lien' => ['Lien vers Admin > Mise à jour', 'https://exemple.fr/admin/update']], [],
                fn () => F::design('[{{ site }}] {{ probleme }}', 'Alerte', [
                    F::block('text', ['html' => '<p><strong>{{ probleme }}</strong></p><p>{{ detail }}</p>', 'margin_bottom' => 0]),
                    F::block('button', ['label' => 'Ouvrir Admin > Mise à jour', 'url' => '{{ lien }}', 'padding_top' => 14, 'padding_bottom' => 14]),
                    F::note('<p>Un seul e-mail par panne : vous serez prévenu de nouveau seulement si elle revient après avoir été réglée. Ces alertes se coupent dans Paramètres &gt; E-mail.</p>'),
                ])),
            self::mail('mail.test', 'E-mail de test', 'Bouton « Envoyer un e-mail de test » de Paramètres > E-mail.', [], [],
                fn () => F::design('[{{ site }}] E-mail de test', 'E-mail de test', [
                    F::block('text', ['html' => '<p>Cet e-mail confirme que votre configuration de messagerie fonctionne correctement.</p>']),
                    F::note('<p>Envoyé depuis le panneau d\'administration.</p>'),
                ])),
        ];
    }

    /** Detail d'une reservation (liste « Ressource, Créneau, Date ») et ses variables. */
    public static function reservationData(Reservation $reservation, array $more = []): DocumentData
    {
        $slot = $reservation->slot;
        $date = $reservation->reservation_date->isoFormat('dddd D MMMM YYYY');

        return new DocumentData([
            'eleve' => $reservation->user?->name,
            'ressource' => $slot->resource->name,
            'creneau' => $slot->name,
            'date' => $date,
            'horaire' => substr($slot->start_time, 0, 5) . ' - ' . substr($slot->end_time, 0, 5),
        ] + $more, ['reservation' => [
            ['label' => 'Ressource', 'value' => $slot->resource->name],
            ['label' => 'Créneau', 'value' => $slot->name],
            ['label' => 'Date', 'value' => $date],
        ]]);
    }

    private static function mail(string $key, string $label, string $description, array $variables, array $datasets, \Closure $design): DocumentType
    {
        return new DocumentType($key, DocumentType::MAIL, $label, self::GROUP, $description, $variables, $datasets, $design,
            fn () => self::sample($variables, $datasets));
    }

    /** E-mail avec un bouton de lien (confirmation d'adresse, mot de passe oublie) et l'adresse en clair dessous. */
    private static function linkMail(string $key, string $label, string $description, string $subject, string $title, string $intro, string $button, array $notes): DocumentType
    {
        $variables = ['nom' => ['Nom de la personne', 'Léa Dubois'], 'lien' => ['Lien', 'https://exemple.fr/lien'], 'validite' => ['Validité du lien (minutes)', '60']];

        return self::mail($key, $label, $description, $variables, [], fn () => F::design($subject, $title, [
            F::block('text', ['html' => $intro, 'margin_bottom' => 0]),
            F::block('button', ['label' => $button, 'url' => '{{ lien }}', 'padding_top' => 14, 'padding_bottom' => 14]),
            ...array_map(fn (string $note) => F::note($note), $notes),
            F::note('<p>Si le bouton ne fonctionne pas, copiez cette adresse dans votre navigateur :<br>{{ lien }}</p>', 12, '#888888'),
        ]));
    }

    /** Apercu : la valeur d'exemple de chaque variable (les variables communes gardent leur vraie valeur), un detail de reservation fictif. */
    private static function sample(array $variables, array $datasets): DocumentData
    {
        return new DocumentData(array_map(fn (array $variable) => $variable[1], $variables), isset($datasets['reservation']) ? ['reservation' => [
            ['label' => 'Ressource', 'value' => 'CDI'], ['label' => 'Créneau', 'value' => 'Midi'], ['label' => 'Date', 'value' => 'jeudi 26 novembre 2026'],
        ]] : []);
    }
}
