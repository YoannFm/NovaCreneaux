<?php

namespace App\Documents;

use App\Documents\MailFrame as F;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReservationController;

/**
 * Pages du site personnalisables : chacune declare sa vue, ses blocs du site (widgets, voir PageSpec) et son modele
 * d'origine, qui reproduit la page telle qu'elle etait avant d'etre personnalisable.
 */
final class SitePageTypes
{
    private const GROUP = 'Pages du site';

    /** @return list<DocumentType> */
    public static function all(): array
    {
        return [
            self::page('page.login', 'Connexion', 'Page de connexion (formulaire, connexion par l\'établissement, liens).', 'auth.login', [
                'messages' => self::messages(),
                'social' => ['label' => 'Boutons « fournisseurs externes »', 'icon' => 'bi-box-arrow-in-right', 'view' => 'pages.widgets.auth.social',
                    'fields' => ['separator' => ['Texte sous les boutons', 'text']], 'defaults' => ['separator' => '']],
                'sso' => ['label' => 'Bouton « compte de l\'établissement »', 'icon' => 'bi-building', 'view' => 'pages.widgets.auth.sso',
                    'fields' => ['separator' => ['Texte sous le bouton', 'text']], 'defaults' => ['separator' => 'ou avec votre mot de passe']],
                'login_form' => ['label' => 'Formulaire de connexion', 'icon' => 'bi-box-arrow-in-right', 'view' => 'pages.widgets.auth.login-form', 'required' => true,
                    'fields' => ['button' => ['Texte du bouton', 'text'], 'remember' => ['Case « Se souvenir de moi »', 'toggle']],
                    'defaults' => ['button' => 'Se connecter', 'remember' => true]],
                'links' => ['label' => 'Liens (mot de passe oublié, créer un compte)', 'icon' => 'bi-link-45deg', 'view' => 'pages.widgets.auth.login-links',
                    'fields' => ['forgot' => ['Lien « Mot de passe oublié »', 'toggle'], 'register' => ['Lien « Créer un compte » (si les inscriptions sont ouvertes)', 'toggle']],
                    'defaults' => ['forgot' => true, 'register' => true]],
            ], fn () => self::authDesign('Connexion', 'Entrez vos identifiants pour accéder à votre espace.', ['social', 'sso', 'login_form', 'links'])),

            self::page('page.register', 'Créer un compte', 'Page d\'inscription (si les inscriptions sont ouvertes).', 'auth.register', [
                'messages' => self::messages(),
                'social' => ['label' => 'Boutons « fournisseurs externes »', 'icon' => 'bi-box-arrow-in-right', 'view' => 'pages.widgets.auth.social',
                    'fields' => ['separator' => ['Texte sous les boutons', 'text']], 'defaults' => ['separator' => 'ou avec une adresse e-mail']],
                'register_form' => ['label' => 'Formulaire d\'inscription', 'icon' => 'bi-person-plus', 'view' => 'pages.widgets.auth.register-form', 'required' => true,
                    'fields' => ['button' => ['Texte du bouton', 'text']], 'defaults' => ['button' => 'S\'inscrire']],
                'links' => ['label' => 'Lien vers la connexion', 'icon' => 'bi-link-45deg', 'view' => 'pages.widgets.auth.register-links'],
            ], fn () => self::authDesign('Créer un compte', 'Les champs marqués d\'un astérisque sont obligatoires.', ['social', 'register_form', 'links']),
                preview: fn () => ['terms' => (string) setting('registration_terms', '')]),

            self::page('page.forgot_password', 'Mot de passe oublié', 'Demande du lien pour choisir un nouveau mot de passe.', 'auth.forgot-password', [
                'messages' => self::messages(),
                'forgot_form' => ['label' => 'Formulaire (adresse e-mail)', 'icon' => 'bi-envelope', 'view' => 'pages.widgets.auth.forgot-form', 'required' => true,
                    'fields' => ['button' => ['Texte du bouton', 'text']], 'defaults' => ['button' => 'Recevoir le lien']],
                'links' => ['label' => 'Lien de retour à la connexion', 'icon' => 'bi-link-45deg', 'view' => 'pages.widgets.auth.back-to-login'],
            ], function () {
                $design = self::authDesign('Mot de passe oublié', 'Indiquez l\'adresse e-mail de votre compte : vous recevrez un lien pour choisir un nouveau mot de passe.', ['forgot_form', 'links']);
                // Conseil sous le formulaire : un texte libre, avec la duree de validite en variable
                array_splice($design['blocks'], -1, 0, [self::inCard(F::block('text', ['html' => '<p>Le lien reste valable {{ validite }} minutes. Pensez à regarder dans les courriers indésirables.</p>',
                    'font_size' => 12, 'color' => 'muted', 'padding_top' => 18, 'margin_bottom' => 0]))]);

                return $design;
            }, ['validite' => ['Durée de validité du lien (minutes)', '60']], values: fn () => ['validite' => (string) config('auth.passwords.users.expire')]),

            self::page('page.mfa', 'Double authentification', 'Saisie du code (application, e-mail, SMS ou clé physique) après le mot de passe.', 'auth.mfa-challenge', [
                'messages' => self::messages(),
                'icon' => self::icon('bi-shield-lock-fill'),
                'mfa_form' => ['label' => 'Saisie du code', 'icon' => 'bi-shield-check', 'view' => 'pages.widgets.auth.mfa-form', 'required' => true],
                'links' => ['label' => 'Liens (retour, code de récupération)', 'icon' => 'bi-link-45deg', 'view' => 'pages.widgets.auth.mfa-links'],
            ], fn () => self::authDesign('Double authentification', 'Choisissez votre méthode de vérification.', ['mfa_form', 'links'], 'icon'),
                preview: fn () => ['methods' => ['totp', 'email', 'webauthn'], 'webAuthnOptions' => null]),

            self::page('page.mfa_recovery', 'Code de récupération', 'Connexion avec un code de récupération de la double authentification.', 'auth.mfa-challenge-recovery', [
                'messages' => self::messages(),
                'icon' => self::icon('bi-key-fill'),
                'recovery_form' => ['label' => 'Saisie du code de récupération', 'icon' => 'bi-key', 'view' => 'pages.widgets.auth.recovery-form', 'required' => true],
                'links' => ['label' => 'Liens (retour, se reconnecter)', 'icon' => 'bi-link-45deg', 'view' => 'pages.widgets.auth.recovery-links'],
            ], fn () => self::authDesign('Code de récupération', 'Entrez l\'un de vos codes de récupération à usage unique. Ce code sera invalidé après utilisation.', ['recovery_form', 'links'], 'icon')),

            self::page('page.home', 'Accueil', 'Page d\'accueil des comptes connectés.', 'home.index', [
                'hero' => ['label' => 'Bandeau d\'accueil', 'icon' => 'bi-megaphone', 'view' => 'pages.widgets.site.home-hero',
                    'fields' => ['title' => ['Titre (variables permises, ex. {{ nom }})', 'text']], 'defaults' => ['title' => 'Bonjour, {{ nom }} !']],
                'stats' => ['label' => 'Chiffres du jour', 'icon' => 'bi-bar-chart', 'view' => 'pages.widgets.site.home-stats'],
                'quick_links' => ['label' => 'Accès rapides', 'icon' => 'bi-lightning-charge', 'view' => 'pages.widgets.site.home-quick-links'],
                'resources' => ['label' => 'Où réserver aujourd\'hui', 'icon' => 'bi-collection', 'view' => 'pages.widgets.site.home-resources'],
                'upcoming' => ['label' => 'Mes prochaines réservations', 'icon' => 'bi-clock', 'view' => 'pages.widgets.site.home-upcoming'],
                'plugins' => ['label' => 'Blocs des extensions', 'icon' => 'bi-puzzle', 'view' => 'pages.widgets.site.plugin-widgets', 'required' => true],
            ], fn () => self::siteDesign([
                self::widgetBlock('hero', ['margin_bottom' => 0]), // le bandeau a deja sa marge
                self::widgetBlock('stats', ['margin_bottom' => 24]),
                self::widgetBlock('plugins', ['margin_bottom' => 24]),
                self::widgetBlock('quick_links', ['span' => '8', 'margin_bottom' => 24]),
                self::widgetBlock('upcoming', ['span' => '4', 'margin_bottom' => 24]),
                self::widgetBlock('resources', ['span' => '8', 'margin_bottom' => 24]),
            ]), ['nom' => ['Nom de la personne connectée', 'Léa Dubois']],
                preview: self::controllerData([HomeController::class, 'index']), values: fn () => ['nom' => (string) auth()->user()?->name]),

            self::page('page.reservations', 'Réserver', 'Choix du jour et des créneaux de chaque ressource.', 'reservations.index', [
                'messages' => ['label' => 'Messages (erreur, suspension)', 'icon' => 'bi-chat-square-text', 'view' => 'pages.widgets.site.booking-messages', 'required' => true],
                'booking' => ['label' => 'Jours et créneaux à réserver', 'icon' => 'bi-calendar-plus', 'view' => 'pages.widgets.site.booking-grid', 'required' => true],
            ], fn () => self::siteDesign([
                F::block('heading', ['html' => 'Réserver un créneau', 'font_size' => 22, 'line_height' => 120, 'margin_bottom' => 2]),
                F::block('text', ['html' => 'Sélectionnez une date puis un créneau disponible', 'font_size' => 14, 'color' => 'muted', 'margin_bottom' => 24]),
                self::widgetBlock('messages', ['margin_bottom' => 0]),
                self::widgetBlock('booking', ['margin_bottom' => 0]),
            ]), preview: self::controllerData([ReservationController::class, 'index'])),

            self::page('page.my_reservations', 'Mes réservations', 'Liste des réservations du compte, avec l\'annulation.', 'reservations.my', [
                'list' => ['label' => 'Liste de mes réservations', 'icon' => 'bi-bookmark-check', 'view' => 'pages.widgets.site.my-reservations', 'required' => true],
            ], fn () => self::siteDesign([self::widgetBlock('list', ['margin_bottom' => 0])]),
                preview: self::controllerData([ReservationController::class, 'my'])),

            self::page('page.profile', 'Mon profil', 'Informations, mot de passe, e-mails, thème, API, double authentification, suppression du compte.', 'profile.edit', [
                'info' => ['label' => 'Informations personnelles', 'icon' => 'bi-person', 'view' => 'pages.widgets.site.profile-info', 'required' => true],
                'password' => ['label' => 'Mot de passe', 'icon' => 'bi-key', 'view' => 'pages.widgets.site.profile-password', 'required' => true],
                'mails' => ['label' => 'E-mails', 'icon' => 'bi-envelope', 'view' => 'pages.widgets.site.profile-mails', 'required' => true],
                'theme' => ['label' => 'Préférences de thème', 'icon' => 'bi-palette', 'view' => 'pages.widgets.site.profile-theme'],
                'api' => ['label' => 'Jetons d\'API', 'icon' => 'bi-plug', 'view' => 'pages.widgets.site.profile-api', 'required' => true],
                'mfa' => ['label' => 'Double authentification', 'icon' => 'bi-shield-lock', 'view' => 'pages.widgets.site.profile-mfa', 'required' => true],
                'delete' => ['label' => 'Suppression du compte', 'icon' => 'bi-trash', 'view' => 'pages.widgets.site.profile-delete', 'required' => true],
                'plugins' => ['label' => 'Blocs des extensions', 'icon' => 'bi-puzzle', 'view' => 'pages.widgets.site.plugin-widgets', 'required' => true],
            ], fn () => self::siteDesign([
                F::block('heading', ['html' => 'Mon profil', 'font_size' => 26, 'margin_bottom' => 24]),
                ...array_map(fn (string $widget) => self::widgetBlock($widget, ['margin_bottom' => 24]), ['info', 'password', 'mails', 'theme', 'api', 'mfa', 'plugins', 'delete']),
            ], 576), preview: self::controllerData([ProfileController::class, 'edit'])),
        ];
    }

    /** Messages de la page (confirmation, erreur) : obligatoires, sinon une erreur de saisie passerait inapercue. */
    private static function messages(): array
    {
        return ['label' => 'Messages (confirmation, erreur)', 'icon' => 'bi-chat-square-text', 'view' => 'pages.widgets.auth.messages', 'required' => true];
    }

    /** Icone ronde au-dessus du titre (pages de double authentification). */
    private static function icon(string $icon): array
    {
        return ['label' => 'Icône', 'icon' => 'bi-circle', 'view' => 'pages.widgets.auth.icon', 'fields' => ['icon' => ['Icône (Bootstrap Icons, ex. bi-shield-lock-fill)', 'text']],
            'defaults' => ['icon' => $icon]];
    }

    /**
     * @param  ?\Closure(): array  $preview  variables de la vue pour l'apercu de l'editeur
     * @param  ?\Closure(array): array  $values  valeurs des variables de la page
     */
    private static function page(string $key, string $label, string $description, string $view, array $widgets, \Closure $design, array $variables = [],
        ?\Closure $preview = null, ?\Closure $values = null): DocumentType
    {
        $sample = fn () => new DocumentData(array_map(fn (array $variable) => $variable[1], $variables));

        return new DocumentType($key, DocumentType::PAGE, $label, self::GROUP, $description, $variables, [], $design, $sample,
            new PageSpec($view, $widgets, $preview ?? fn () => [], $values));
    }

    /** Page du site connecte : blocs dans la largeur du contenu ($width px, 0 = toute la largeur), sans carte. */
    private static function siteDesign(array $blocks, int $width = 0): array
    {
        return ['style' => ['page_width' => $width] + DocumentStyle::PAGE_DEFAULTS, 'blocks' => $blocks];
    }

    private static function widgetBlock(string $widget, array $props = []): array
    {
        return F::block('widget', ['widget' => $widget] + $props);
    }

    /**
     * Apercu d'une page du site connecte : les variables que son controleur donne a sa vue, pour le compte qui
     * construit la page (l'administrateur voit ses propres reservations, son propre profil).
     */
    private static function controllerData(array $action): \Closure
    {
        return fn () => app()->call([app($action[0]), $action[1]])->getData();
    }

    private static function inCard(array $block): array
    {
        return ['type' => $block['type'], 'props' => ['in_card' => true] + $block['props']];
    }

    /**
     * Habillage d'origine des pages de compte : nom et sous-titre du site au-dessus d'une carte qui porte le titre, le
     * texte d'introduction, les messages et les blocs du site.
     *
     * @param  list<string>  $widgets  blocs du site dans la carte, apres les messages
     * @param  ?string  $icon  bloc du site (icone) au-dessus du titre, centre avec lui
     */
    private static function authDesign(string $title, string $intro, array $widgets, ?string $icon = null): array
    {
        $inCard = fn (array $block) => self::inCard($block);
        $align = $icon === null ? 'left' : 'center';

        return [
            'style' => ['page_width' => 420, 'page_card_padding' => 32] + DocumentStyle::PAGE_DEFAULTS,
            'blocks' => [
                F::block('text', ['html' => '{{ site }}', 'align' => 'center', 'font_size' => 32, 'font_weight' => 'bold', 'color' => 'primary', 'line_height' => 120, 'margin_bottom' => 2]),
                F::block('text', ['html' => '{{ slogan }}', 'align' => 'center', 'font_size' => 12, 'uppercase' => true, 'letter_spacing' => 1, 'color' => 'muted', 'margin_bottom' => 32]),
                ...($icon === null ? [] : [$inCard(F::block('widget', ['widget' => $icon, 'margin_bottom' => 20]))]),
                $inCard(F::block('heading', ['html' => e($title), 'font_size' => 17, 'align' => $align, 'margin_bottom' => 3])),
                $inCard(F::block('text', ['html' => e($intro), 'font_size' => 13, 'color' => 'muted', 'align' => $align, 'margin_bottom' => 28])),
                ...array_map(fn (string $widget) => $inCard(F::block('widget', ['widget' => $widget, 'margin_bottom' => 0])), ['messages', ...$widgets]),
            ],
        ];
    }
}
