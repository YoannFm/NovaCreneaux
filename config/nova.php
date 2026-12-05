<?php

return [
    // Version installee. A modifier uniquement au moment d'une release : l'etiquette vX.Y.Z doit avoir la meme valeur.
    'version' => '1.10.0',

    // Bouton Support de l'administration : une fenetre propose le Discord ou un e-mail a l'auteur du logiciel.
    'support_discord' => 'https://discord.gg/invite/HtjPAfqUXu',
    'support_email' => 'yoannfm.pro@gmail.com',

    // Depot GitHub dont les releases servent de source aux mises a jour (Admin > Mise a jour).
    'repo' => 'YoannFm/NovaCreneaux',

    // Cle publique ed25519 (base64) qui verifie la signature des archives. Generee par
    // `php scripts/release/keys.php` ; la cle secrete reste uniquement dans les secrets GitHub.
    // Vide : les mises a jour sont refusees.
    'update_public_key' => 'ijaZgVcmX/35Asi/stoZtg26Py820QpjJ6gR7HtWPIM=',

    // Cle publique ML-DSA-65 (base64), seconde signature des archives, resistante a un ordinateur quantique. Generee par
    // `php scripts/release/keys.php --mldsa` ; la cle secrete reste dans le secret GitHub UPDATE_SIGNING_KEY_MLDSA.
    // Renseignee : une archive n'est installee que si ses deux signatures sont valides. Vide : signature ed25519 seule.
    'update_public_key_mldsa' => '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',

    // Recensement des sites installes (App\Services\SiteCensus) : adresse (https) qui recoit chaque jour l'adresse, le nom
    // et la version de chaque site, sauf si l'administrateur l'a coupe dans Parametres > Securite. Vide : rien n'est envoye.
    'census_url' => 'https://script.google.com/macros/s/AKfycbwWFIzaWcPUFdPJyzyu_or-5ZfqIaX8vMzdvnjLXAl4G7mg6bjDVsqjFVFbJhOlQ2zi/exec',

    'plugins' => [
        // Dossier des extensions et fichier d'etat (extensions actives ou en echec). Hors de la base : lisible meme si elle plante.
        'path' => base_path('plugins'),
        'state' => storage_path('app/plugins.json'),

        // Catalogue : depot GitHub public qui publie index.json (signe) et les archives des extensions.
        'catalog_repo' => env('NOVA_PLUGINS_CATALOG_REPO', 'YoannFm/NovaCreneaux-plugins'),

        // Cle publique ed25519 (base64) des extensions, distincte de celle des mises a jour. Generee par
        // `php scripts/release/keys.php` ; la cle secrete reste chez l'editeur du catalogue.
        // Vide : l'installation d'extensions est refusee.
        'public_key' => '5+2pMcWv9K97xEPO3zkA841hx5ORzx8CDpEnRDaq7Fg=',

        // Developpement seulement : accepte une extension copiee a la main, sans archive signee.
        'allow_unsigned' => env('NOVA_PLUGINS_ALLOW_UNSIGNED', false),
    ],

    // Verrou d'installation (App\Services\InstallationState) : ne jamais le supprimer, il garde /install ferme.
    // Les tests le remplacent par un fichier temporaire pour ne jamais toucher a celui du site.
    'install_lock' => storage_path('app/installed.lock'),

    // Derniere minute ou la tache planifiee du serveur (cron, `php artisan schedule:run`) a tourne
    // (App\Services\Scheduler\SchedulerHeartbeat) : sans elle, Admin > Mise a jour et le tableau de bord previennent.
    'scheduler_heartbeat' => storage_path('app/scheduler-heartbeat'),

    // Logo du site (Parametres > General) : garde hors de public/, servi par le site lui-meme (route site.logo)
    'logo_directory' => storage_path('app/logo'),

    // Images des modeles des e-mails, PDF et pages (App\Documents\DocumentImages)
    'documents' => [
        'images_directory' => storage_path('app/document-images'),
    ],

    'backups' => [
        // Sauvegardes de la base (Admin > Mise a jour). Hors de public/ : jamais servies directement.
        'directory' => storage_path('app/database-backups'),

        // Sans tache cron (`php artisan schedule:run` chaque minute), une sauvegarde due se lance
        // a la premiere visite apres l'heure prevue.
        'on_request' => env('NOVA_BACKUPS_ON_REQUEST', true),
    ],

    'webhooks' => [
        // Sans tache cron, les webhooks en attente partent apres la reponse de la requete suivante.
        'on_request' => env('NOVA_WEBHOOKS_ON_REQUEST', true),

        // Par defaut, une adresse de webhook doit etre en https et ne jamais viser le reseau interne du serveur.
        // A mettre a true seulement pour un service interne de confiance (http et adresses privees acceptes).
        'allow_private_targets' => env('NOVA_WEBHOOKS_ALLOW_PRIVATE', false),
    ],
];
