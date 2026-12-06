# NovaCreneaux

[![Version](https://img.shields.io/github/v/release/YoannFm/NovaCreneaux?label=version)](https://github.com/YoannFm/NovaCreneaux/releases/latest)
[![Téléchargements](https://img.shields.io/github/downloads/YoannFm/NovaCreneaux/total?label=t%C3%A9l%C3%A9chargements)](https://github.com/YoannFm/NovaCreneaux/releases)
[![Issues ouvertes](https://img.shields.io/github/issues/YoannFm/NovaCreneaux?label=issues%20ouvertes)](https://github.com/YoannFm/NovaCreneaux/issues)
[![Dernière modification](https://img.shields.io/github/last-commit/YoannFm/NovaCreneaux?label=derni%C3%A8re%20modification)](https://github.com/YoannFm/NovaCreneaux/commits/main)
[![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white)](#prérequis)
[![Licence](https://img.shields.io/github/license/YoannFm/NovaCreneaux?label=licence)](LICENSE)

Logiciel libre de réservation de créneaux pour un établissement : CDI, médiathèque, salle de travail, postes informatiques, matériel. Les élèves (ou adhérents, agents…) réservent en quelques clics ; le personnel gère les ressources, les créneaux et les présences depuis une administration complète.

Interface en français, thème clair et sombre, utilisable sur téléphone.

<p align="center">
  <img src="docs/images/reservation.png" alt="Page de réservation d'un créneau" width="900">
</p>

Page de présentation : [`docs/index.html`](docs/index.html).

## Aperçu

| | |
|:---:|:---:|
| ![Planning du jour](docs/images/planning.png) | ![Détail du journal d'activité](docs/images/journal.png) |
| **Planning du jour** : réservations par ressource et par créneau, ajout pour le compte d'un élève | **Journal d'activité** : qui a modifié quoi, avant et après |
| ![Limites par rôle](docs/images/limites.png) | ![Tableau de bord en thème sombre](docs/images/tableau-de-bord.png) |
| **Limites par rôle** : par jour, par semaine, annulation, jours à l'avance | **Tableau de bord**, ici en thème sombre |
| ![Connexion](docs/images/connexion.png) | ![Modèles prêts à importer](docs/images/configuration.png) |
| **Connexion**, avec mot de passe oublié par e-mail et double authentification | **Modèles prêts à importer** : CDI, salle informatique, salle de travail, prêt de matériel |

## Fonctionnalités

**Pour les personnes qui réservent**
- Réservation d'un créneau par jour, avec les places restantes en direct
- « Mes réservations » : historique et annulation jusqu'à l'heure limite affichée
- E-mail de confirmation et d'annulation, notifications sur le site
- Double authentification facultative (application, e-mail, SMS, clé physique)
- Connexion avec le compte de l'établissement (OpenID Connect ou CAS), en plus du mot de passe

**Pour le personnel**
- Ressources (salles, postes, matériel) et créneaux, jours de fermeture, ouverture des réservations la veille à l'heure choisie
- Planning du jour par ressource et par créneau, export CSV et PDF
- Réservation pour le compte d'un élève qui n'a pas accès au sien
- Limites par rôle : réservations par jour et par semaine, délai d'annulation, nombre de jours à l'avance
- Comptes : import CSV, actions groupées, suspension (raison, gravité, durée ou définitive)
- Rôles et permissions délégables : un membre du personnel n'accède qu'à ce qu'on lui confie
- Journal d'activité détaillé (qui, quand, depuis quelle adresse, avant / après de chaque modification)

**Pour l'administrateur**
- Export et import de la configuration, modèles prêts à importer (CDI, salle informatique, salle de travail, prêt de matériel)
- Personnalisation sans toucher au code : nom, logo, couleurs, vocabulaire (« élève », « classe »…), textes et signature des e-mails
- Mises à jour en un clic depuis l'administration, par archive signée
- Sauvegardes automatiques de la base de données
- API REST documentée (jetons, droits par rôle) et webhooks vers d'autres services
- Extensions signées, installables depuis un catalogue

## Prérequis

- PHP 8.3 ou plus, avec les extensions `pdo_mysql`, `mbstring`, `openssl`, `zip`, `sodium` et `dom`
- MySQL ou MariaDB
- Un serveur web dont la racine pointe sur le dossier `public/`
- Node.js n'est **pas** nécessaire : les fichiers compilés sont fournis

## Installation

**Le plus simple : l'installateur en un fichier.** Créez un dossier vide pour le site, avec un sous-dossier `public/` sur lequel pointe la racine du site. Déposez-y `novacreneaux-installer.php`, joint à chaque [version](https://github.com/YoannFm/NovaCreneaux/releases/latest), et ouvrez-le dans le navigateur (`https://votre-site/novacreneaux-installer.php`). Il vérifie le serveur, télécharge la dernière version, contrôle sa signature, prépare `.env` et sa clé, se supprime, puis ouvre l'assistant d'installation. Passez ensuite à l'étape 6.

**À la main :**

1. Téléchargez l'archive `novacreneaux-X.Y.Z.zip` de la [dernière version](https://github.com/YoannFm/NovaCreneaux/releases/latest) et décompressez-la sur le serveur.
2. Faites pointer la racine du site sur le dossier `public/`.
3. Créez le fichier de configuration et la clé de l'application :

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. Donnez au serveur web le droit d'écrire dans `storage/` et `bootstrap/cache/`.
5. Ouvrez le site dans un navigateur : l'assistant d'installation vérifie les prérequis, configure la base de données et crée le compte administrateur.
6. Ajoutez la tâche planifiée (sauvegardes automatiques, envoi des webhooks) :

   ```
   * * * * * cd /chemin/vers/novacreneaux && php artisan schedule:run >> /dev/null 2>&1
   ```

   Sans elle, ces tâches se lancent à la visite suivante du site.

Conservez une copie du fichier `.env` : la clé `APP_KEY` chiffre certains réglages (mot de passe SMTP, jetons SMS) et ne doit jamais changer.

## Mises à jour

Dans **Administration > Mise à jour** : le site télécharge la nouvelle version, vérifie sa signature, sauvegarde la base et les fichiers remplacés, puis installe. Si une migration échoue, le site reste en maintenance et propose de réessayer. Le retour en arrière remet les fichiers précédents et, si vous le choisissez, la base telle qu'avant la mise à jour. Aucune donnée n'est envoyée.

## API

La documentation interactive de l'API est disponible sur votre site, à l'adresse `/api/docs`. Les jetons se créent dans **Administration > Intégrations API** ou, pour chaque compte autorisé, depuis son profil.

## Documentation

La documentation complète est un PDF : [NovaCreneaux - Documentation complete.pdf](<docs/pdf/NovaCreneaux - Documentation complete.pdf>), en trois parties (Utilisateurs, Personnel, Administrateur).

Les chapitres sont dans `docs/complete/fr/` (un dossier par partie). Les tableaux sont générés depuis le code par `docs/build/sources.py`. Un établissement peut ajouter sa propre édition dans `docs/complete/<nom>/` (voir le chapitre « Guide du développeur »). Pour reconstruire la documentation :

```bash
docs/build/.venv/bin/python docs/build/build_complete.py
```

Il faut Python avec `pymupdf` et `pyyaml`, `pandoc` et le navigateur Brave. Le chapitre « Guide du développeur » détaille l'installation de ces outils.

## Licence

NovaCreneaux est distribué sous [licence MIT](LICENSE).

Il livre aussi des composants d'autres auteurs, chacun sous sa propre licence : le thème de l'administration [AdminKit](https://adminkit.io/) (MIT), Bootstrap et Bootstrap Icons (MIT), l'éditeur de texte TinyMCE (GPL-2.0 ou ultérieure), Swagger UI (Apache-2.0), ainsi que les bibliothèques PHP installées par Composer. La liste complète, avec les auteurs, les versions et l'emplacement de chaque licence, est dans [THIRD-PARTY-NOTICES.md](THIRD-PARTY-NOTICES.md).
