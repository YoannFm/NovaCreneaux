<?php

namespace App\Support;

/**
 * Bouton Support de l'administration : ouvre la messagerie de la personne sur un e-mail a l'adresse du support
 * (config nova.support_email), avec un objet et un debut de message qui disent quel site et quelle version.
 */
final class SupportMail
{
    public static function url(): string
    {
        $version = (string) config('nova.version');
        $query = http_build_query([
            'subject' => "Support NovaCreneaux {$version} - " . setting('app_name', 'NovaCreneaux'),
            'body' => 'Site : ' . url('/') . "\nVersion : {$version}\n\nVotre question :\n",
        ], '', '&', PHP_QUERY_RFC3986);

        return 'mailto:' . config('nova.support_email') . '?' . $query;
    }
}
