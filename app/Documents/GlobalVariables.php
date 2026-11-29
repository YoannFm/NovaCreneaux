<?php

namespace App\Documents;

use App\Support\Customization;

/** Variables communes a tous les documents : nom du site, signature des e-mails, contact, date d'envoi. */
final class GlobalVariables
{
    /** @return array<string, array{0: string, 1: string}> cle => [libelle, exemple] */
    public static function definitions(): array
    {
        return [
            'site' => ['Nom du site', 'NovaCreneaux'],
            'slogan' => ['Sous-titre du site (Paramètres > Général)', 'Réservation de créneaux'],
            'signature' => ['Signature des e-mails (Paramètres > E-mail)', "L'équipe du CDI"],
            'contact' => ['Qui contacter (Paramètres > Général)', 'le secrétariat'],
            'aujourdhui' => ["Date du jour (envoi ou impression)", 'lundi 30 novembre 2026'],
            'heure' => ['Heure (envoi ou impression)', '14:05'],
        ];
    }

    /** @return array<string, string> valeurs actuelles */
    public static function values(): array
    {
        return [
            'site' => (string) setting('app_name', 'NovaCreneaux'),
            'slogan' => (string) Customization::get('app_tagline'),
            'signature' => trim((string) setting('mail_signature', '')),
            'contact' => (string) Customization::get('contact_label'),
            'aujourdhui' => now()->isoFormat('dddd D MMMM YYYY'),
            'heure' => now()->format('H:i'),
        ];
    }
}
