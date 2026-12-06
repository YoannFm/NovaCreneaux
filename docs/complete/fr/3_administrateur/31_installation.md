# Installation

Ce chapitre s'adresse à la personne qui installe le site sur un serveur.

## Avant de commencer

Il vous faut :

- un hébergement avec PHP 8.3 ou plus et les extensions `pdo_mysql`, `mbstring`, `openssl`, `zip`, `sodium` et `dom` ;
- une base de données MySQL ou MariaDB vide, avec un utilisateur qui a tous les droits sur elle ;
- la possibilité de faire pointer la racine du site (le dossier servi par le serveur web) sur un dossier précis ;
- de préférence, un accès à la tâche planifiée du serveur (cron) ;
- une adresse e-mail d'expédition et ses paramètres SMTP, pour les e-mails de confirmation.

## Le plus simple : l'installateur en un fichier

Chaque version publiée joint le fichier `novacreneaux-installer.php`. Il remplace les étapes 1 à 4 ci-dessous :

1. Créez un dossier vide pour le site, avec un sous-dossier `public/`, et faites pointer la racine du site sur `public/`.
2. Déposez `novacreneaux-installer.php` dans `public/`, puis ouvrez-le dans le navigateur (`https://votre-site/novacreneaux-installer.php`).
3. Il vérifie le serveur (PHP, extensions `sodium` et `zip`, téléchargement, dossiers accessibles en écriture) et dit quoi corriger. Cliquez sur **Installer la version X.Y.Z**.
4. Il télécharge la dernière version, vérifie sa signature ed25519 (la seconde signature, ML-DSA, est vérifiée par les mises à jour du site, pas par l'installateur), décompresse l'archive à côté de `public/`, crée `storage/`, le fichier `.env` et sa clé `APP_KEY`, se supprime, puis ouvre l'assistant d'installation.

Il refuse de s'exécuter hors d'un dossier `public/` (les autres fichiers du site seraient accessibles depuis le Web) ou dans un dossier qui contient déjà le site (utilisez alors **Mise à jour**). Si la page par défaut de l'hébergeur (`public/index.html`) est présente, supprimez-la : elle s'afficherait à la place du site.

## Installation à la main

1. Téléchargez l'archive `novacreneaux-X.Y.Z.zip` de la dernière version publiée et décompressez-la sur le serveur, par exemple dans `/var/www/novacreneaux`.
2. Faites pointer la racine du site sur le dossier **`public/`**, jamais sur le dossier du projet : les autres dossiers (configuration, sauvegardes) ne doivent pas être accessibles depuis le Web.
3. Créez le fichier de configuration et la clé de l'application :

   ```
   cp .env.example .env
   php artisan key:generate
   ```

4. Donnez au serveur web le droit d'écrire dans `storage/` et `bootstrap/cache/`.
5. Ouvrez le site dans un navigateur. L'assistant d'installation s'affiche (adresse `/install`).
6. Ajoutez la tâche planifiée (voir plus bas).
7. Faites une copie du fichier `.env` et rangez-la en lieu sûr.

## L'assistant d'installation

L'assistant enchaîne cinq étapes. Il ne s'ouvre que tant que le site n'est pas installé. Il s'affiche même si la base de données n'est pas encore joignable (fichier `.env` tout juste copié) : les autres pages du site renvoient alors vers lui au lieu d'afficher une erreur.

**1. Prérequis.** L'assistant vérifie le serveur :

[[prereq]]

Pour chaque contrôle qui échoue, l'assistant dit quoi faire (sur Debian ou Ubuntu, la commande `apt` qui installe l'extension manquante). Corrigez le serveur, puis cliquez sur **Vérifier de nouveau**.

**2. Base de données.** Saisissez le serveur, le port, le nom de la base, l'utilisateur et le mot de passe. L'assistant teste la connexion, enregistre ces valeurs dans `.env`, puis crée les tables. Il crée aussi deux rôles (Administrateur et Utilisateur) et trois liens dans la barre de navigation (Accueil, Réserver, Mes réservations).

**3. Site.** Saisissez le nom du site, son adresse (proposée d'après celle de la page ouverte), le fuseau horaire (appliqués aussitôt) et le choix d'ouvrir ou non l'inscription libre. Les limites de réservation se règlent ensuite par rôle (chapitre [[n regles]]).

**4. Compte administrateur.** Saisissez le nom, l'adresse e-mail et le mot de passe (8 caractères au moins) du premier administrateur.

**5. Fin.** L'installation est verrouillée dès la création de l'administrateur, et `/install` redirige ensuite vers le site. Vous êtes envoyé vers la page de connexion.

## Tâche planifiée (cron)

**Le plus simple :** tant que la tâche ne tourne pas, le tableau de bord et la page **Mise à jour** l'affichent dans un encadré orange. Le bouton **Mettre en place** l'ajoute au cron du compte qui fait tourner le site, sans rien taper sur le serveur (les tâches déjà présentes sont gardées) ; l'encadré disparaît à son premier passage, dans la minute. Si l'hébergement l'interdit, le message le dit : ajoutez alors à la main la ligne que donne l'encadré (« Le faire à la main »).

À la main, ajoutez cette ligne à la table cron de l'utilisateur du serveur web :

```
* * * * * cd /chemin/vers/novacreneaux && php artisan schedule:run >> /dev/null 2>&1
```

Elle lance chaque minute les tâches de fond :

[[schedule]]

**Sans cron**, le site rattrape ces tâches à la visite suivante : une sauvegarde due part à la première visite après l'heure prévue, et les webhooks en attente partent après la réponse d'une requête. Ce mode de secours se désactive avec les variables `NOVA_BACKUPS_ON_REQUEST` et `NOVA_WEBHOOKS_ON_REQUEST` (chapitre [[n configuration-serveur]]). Avec cron, les horaires sont respectés à la minute près. Les tâches des extensions (rappels, bilan des statistiques, nettoyages) n'ont pas ce mode de secours : **elles ne tournent qu'avec cron**.

Si la tâche s'arrête après avoir tourné (serveur déplacé, cron effacé), chaque administrateur actif reçoit un e-mail au bout d'une heure, à la visite suivante d'une page (réglage dans **Paramètres > E-mail**).

## La clé APP_KEY

La valeur `APP_KEY` du fichier `.env` chiffre les sessions, les réglages secrets (mot de passe SMTP, jetons SMS) et les secrets des webhooks.

- Elle ne doit **jamais changer** une fois le site en service. Sans elle, les réglages secrets deviennent illisibles et sont traités comme vides.
- Gardez une copie du fichier `.env` hors du serveur.
- Ne relancez pas `php artisan key:generate` sur un site déjà installé.

## Après l'installation

Le chapitre [[n premiers-pas]], « Premiers pas de l'administrateur », donne, dans l'ordre, tout ce qu'il reste à régler avant d'ouvrir le site.
