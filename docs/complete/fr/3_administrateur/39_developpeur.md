# Guide du développeur

Ce chapitre s'adresse à qui veut faire évoluer NovaCreneaux. Il décrit l'organisation du code, la mise en route en local, les tests et la publication d'une version, à partir des sources de la version [[version]].

## Technologies

| Couche | Outil |
|---|---|
| Langage, cadriciel | PHP 8.3, Laravel 13 |
| Pages | Gabarits Blade (`resources/views`), Tailwind CSS et Vite pour les fichiers du site public |
| Administration | Fichiers compilés fournis (`public/assets/vendor/admin.css`, `admin.js`), Bootstrap Icons |
| Base de données | MySQL ou MariaDB en production, SQLite pour les tests |
| API | Laravel Sanctum (jetons), description OpenAPI 3.1 (`public/docs/openapi.yaml`) |
| PDF, QR codes | Dompdf, Bacon QR Code |

## Organisation du code

| Dossier | Contenu |
|---|---|
| `app/Http/Controllers` | Contrôleurs : site (`ReservationController`, `ProfileController`, `MfaController`...), `Admin/` (administration), `Api/V1/` (API), `Auth/` (connexion, inscription, mot de passe). |
| `app/Http/Middleware` | Filtres des requêtes : installation, maintenance, compte actif, permissions, double authentification obligatoire, en-têtes de sécurité, tâches de fond sans cron. |
| `app/Models` | Modèles de données : `User`, `Role`, `Resource`, `Slot`, `Reservation`, `Sanction`, `Setting`, `Page`, `NavItem`, `UserNotification`, `ActivityLog`, `Webhook`, `WebhookDelivery`, `MfaCode`. |
| `app/Services` | Logique métier : `ReservationService` (règles de réservation), `AvailabilityService`, `SettingService`, `ActivityLogger`, `Backup/`, `Update/`, `Webhook/`, double authentification (`TotpService`, `OtpService`, `SmsService`, `WebAuthnService`). |
| `app/Support` | Sources uniques de vérité : `Permission`, `ReservationLimits`, `Customization`, `ThemeSettings`, `WebhookEvent`, nettoyage HTML (`HtmlSanitizer`, `SafeMarkdown`). |
| `app/Plugins` | Système d'extensions : manifeste, catalogue, installation, chargement. |
| `app/Console/Commands` | Commandes `php artisan` du chapitre [[n exploitation-serveur]]. |
| `database/migrations` | Structure de la base, dans l'ordre chronologique. |
| `resources/webhook-presets` | Un fichier JSON par service préréglé de webhook. |
| `routes` | `web.php` (site et administration), `auth.php`, `api.php`, `console.php` (tâches planifiées). |
| `scripts/release`, `scripts/plugins` | Construction et signature des versions et des extensions. Ces dossiers ne sont pas livrés dans l'archive. |
| `tests` | Tests automatisés (voir plus bas). |
| `docs` | Cette documentation et les captures d'écran. |

**Principes à respecter**

- **Une seule source par règle.** Les règles de réservation sont dans `ReservationService`, partagé par le site et l'API. Chaque refus renvoie un code stable (chapitre [[n regles]]), que l'API transforme en statut HTTP dans `app/Http/ApiError.php`. Les limites par rôle sont décrites une seule fois dans `ReservationLimits` (formulaire, validation, enregistrement). Il en va de même pour `Customization`, `ThemeSettings` et `Permission`.
- **Réglages.** On lit un réglage avec `setting('cle', 'défaut')` et on l'écrit avec `SettingService::set()`. Une clé ajoutée à `SettingService::SECRET_KEYS` est chiffrée automatiquement et masquée dans le journal.
- **Journal.** Les modèles qui utilisent le trait `Loggable` journalisent eux-mêmes leurs créations, modifications (avant et après) et suppressions. Pour une action, on appelle `ActivityLogger::log()`.
- **Contenus HTML.** Tout HTML saisi dans l'administration passe par `HtmlSanitizer::clean()` avant d'être enregistré.
- **Pas de service externe implicite.** Les QR codes sont produits sur le serveur, les avatars sont des initiales, et les webhooks n'envoient jamais d'adresse e-mail.

## Installer un poste de développement

Prérequis : PHP 8.3, Composer, Node.js et npm. SQLite suffit pour commencer.

```
git clone https://github.com/YoannFm/NovaCreneaux.git
cd NovaCreneaux
composer setup
```

Le script `setup` de `composer.json` installe les dépendances PHP, copie `.env.example`, crée la clé, lance les migrations, installe les dépendances JavaScript et compile les fichiers. Pour travailler :

```
composer dev
```

Cette commande lance ensemble le serveur PHP, la file d'attente, l'affichage du journal technique et la compilation en direct de Vite.

Pour tester une extension non signée en local, ajoutez `NOVA_PLUGINS_ALLOW_UNSIGNED=true` à `.env`.

**Thème et fichiers compilés.** `npm run build` compile les fichiers du site (Vite, dans `public/build/`) puis le thème commun de l'administration et des pages (`npm run build:theme`, sources dans `resources/admin-theme`, fichiers `public/assets/vendor/admin.css` et `admin.js`). Le thème part des sources d'AdminKit, Bootstrap et SimpleBar (licence MIT), non modifiées ; les réglages propres au site sont dans `_variables.scss`, `_surfaces.scss` et `_sidebar.scss`. Les fichiers compilés sont versionnés : un serveur sans Node.js reçoit des fichiers prêts. Après une modification de `resources/css`, `resources/js` ou `resources/admin-theme`, recompilez et validez les fichiers produits.

## Tests automatisés

Les tests utilisent PHPUnit, avec une base SQLite en mémoire et des e-mails capturés (`phpunit.xml`). Ils ne touchent ni à la base réelle ni au réseau.

```
composer test
```

ou directement `php artisan test`. Pour un seul fichier : `php artisan test tests/Feature/ReservationRulesTest.php`.

Inventaire au moment de cette documentation ([[tests_files]] fichiers, [[tests_count]] méthodes de test). Le décompte est fait par la documentation, pas par une exécution :

[[tests_table]]

Les dossiers couvrent : `Admin` (pages d'administration), `Api` (API et jetons), `Auth` (connexion, inscription, mots de passe), `Backup` (sauvegardes), `Plugins` (extensions), `Update` (mises à jour signées), `Webhook` (envoi, signature, protection du réseau interne), `Unit` (fonctions isolées : signature, nettoyage HTML, calendrier des sauvegardes...).

Les fichiers de `tests/Support` (`BuildsPlugins`, `BuildsReleases`, `CreatesStaff`) aident à fabriquer des extensions, des archives de version et des comptes du personnel pour les tests. `tests/Fixtures/plugins` contient des extensions d'exemple.

**Test visuel du thème.** `tests/Visual` (Playwright) compare les pages principales, en clair et en sombre, sur ordinateur et sur téléphone, à des captures de référence prises sur sa machine. Prendre les références sur la version qui fonctionne (`npm run build`, puis `npm run test:visual:reference`), modifier, puis comparer (`npm run build`, puis `npm run test:visual`). Le rapport `tests/Visual/report/index.html` montre chaque différence. Le site y tourne sur une base SQLite neuve, avec l'heure figée : mode d'emploi dans `tests/Visual/README.md`. `tests/Unit/ThemeClassesTest` vérifie en plus, à chaque suite, que chaque classe écrite dans les gabarits a un style ou sert à un script.

**Procédure avant toute publication**

1. `composer test` : tous les tests passent.
2. `php scripts/audit-composants.php` : aucune faille connue dans les paquets PHP ni dans les bibliothèques du navigateur (`--liste` affiche tout l'inventaire). Une bibliothèque ajoutée ou mise à jour a sa ligne dans `third-party.json` et dans `THIRD-PARTY-NOTICES.md` (un test le vérifie).
3. Si la version touche au thème, aux styles ou aux gabarits : le test visuel.
4. Vérification manuelle des parcours principaux sur une copie du site : réserver, annuler, réserver pour un élève, exporter le planning, mettre à jour depuis la version précédente.

## Intégration continue

Deux processus GitHub Actions sont définis dans `.github/workflows` :

| Fichier | Déclenchement | Travail |
|---|---|---|
| `laravel.yml` | Envoi sur `main` et demande de fusion vers `main` | Toute la suite de tests sur SQLite, et une seconde fois sur MySQL 8.4. |
| `audit.yml` | Envoi sur `main`, demande de fusion, et chaque lundi | Failles connues des paquets PHP (`composer.lock`) et des bibliothèques du navigateur (`third-party.json`) : `php scripts/audit-composants.php`. |
| `release.yml` | Étiquette `v*` sur le dépôt public | Construction, signature et publication d'une version, avec la documentation en PDF. |

MySQL est plus strict que SQLite (types comparés, ordre des clés d'une colonne JSON, noms de tables) : un test qui ne passe que sur SQLite est signalé par le second passage.

## Publier une version

1. Mettez à jour la version dans `config/nova.php` (`'version' => 'X.Y.Z'`). C'est elle que l'outil de mise à jour compare à la dernière version publiée.
2. Validez le changement, puis posez l'étiquette `vX.Y.Z` et envoyez-la sur GitHub.
3. Le processus `release.yml` :
   - installe les dépendances de production ;
   - liste les fichiers supprimés depuis l'étiquette précédente, pour que la mise à jour les retire aussi des sites ;
   - construit l'archive avec `scripts/release/build.php`. Elle ne contient que les fichiers que l'outil de mise à jour accepte d'installer ;
   - la signe avec `scripts/release/sign.php` et la clé secrète `UPDATE_SIGNING_KEY` des secrets GitHub (ed25519), plus la clé `UPDATE_SIGNING_KEY_MLDSA` (ML-DSA) dès que `config/nova.php` a une clé `update_public_key_mldsa` ;
   - vérifie les signatures avec les clés publiques de `config/nova.php` (`scripts/release/verify.php`), ce qui empêche de publier avec une mauvaise clé ;
   - reconstruit cette documentation (édition générique, voir plus bas) ;
   - publie `novacreneaux-X.Y.Z.zip`, sa signature `.sig` (et `.mldsa.sig`) et `NovaCreneaux-documentation.pdf` sur la page Releases. Le bouton **Documentation** de l'administration ouvre ce PDF, celui de la version installée. Le titre et le texte de la release sont ceux du commit de la version (`Version X.Y.Z : <titre>`, puis le texte), suivis d'un lien vers la comparaison avec la version précédente. Le site ne télécharge que l'archive et ses signatures.

**Clés de signature.** `php scripts/release/keys.php` crée une paire de clés ed25519, une seule fois. La clé publique va dans `config/nova.php`, la clé secrète dans les secrets GitHub, et nulle part ailleurs. Les extensions ont leur propre paire, distincte.

**Seconde signature (ML-DSA).** Les archives du site portent aussi une signature ML-DSA-65 (norme FIPS 204), qui résisterait à un ordinateur quantique capable de casser ed25519. `php scripts/release/keys.php --mldsa` crée sa paire : clé publique dans `config/nova.php` (`update_public_key_mldsa`), clé secrète dans le secret GitHub `UPDATE_SIGNING_KEY_MLDSA`. Un site qui a cette clé n'installe une archive que si ses **deux** signatures sont valides : la bibliothèque ML-DSA, récente, ne remplace pas ed25519, elle s'y ajoute. Clé vide : signature ed25519 seule, comme avant. La signature porte sur l'empreinte SHA-512 de l'archive, avec un contexte propre aux mises à jour (`App\Services\Update\MlDsaSignature`).

## Ajouter une fonction : points d'entrée

| Besoin | Où intervenir |
|---|---|
| Nouvelle permission délégable | Constante et libellé dans `app/Support/Permission.php`, puis groupe de routes `permission:` dans `routes/web.php`. |
| Nouveau réglage | Validation et enregistrement dans `Admin/SettingController`, champ dans la vue `admin/settings/...`, description dans `docs/build/sources.py` (sinon la documentation refuse de se construire). |
| Nouvelle règle de réservation | `ReservationService::checkBookable()`, nouveau code d'échec, statut dans `ApiError`, description dans `openapi.yaml`. |
| Nouveau service de webhook | Un fichier JSON dans `resources/webhook-presets` (identifiant, nom, catégorie, hôtes autorisés, méthode, corps avec variables). |
| Nouvel événement de webhook | Constante dans `app/Support/WebhookEvent.php` et appel de `WebhookDispatcher::dispatch()`. |
| Nouvelle commande | Classe dans `app/Console/Commands`, planification éventuelle dans `routes/console.php`. |
| Nouvel e-mail ou PDF | Sa description dans `app/Documents/SiteDocuments.php` : variables, données, modèle d'origine, exemples de l'aperçu ; puis, pour un e-mail, une classe qui étend `App\Mail\DocumentMail`, et pour un PDF un appel à `App\Documents\DocumentPdf` (`download`). Il devient aussitôt personnalisable. |
| Nouveau réglage ou bloc des modèles | Sa description dans `app/Documents/Blocks.php` ou `DocumentStyle.php` (libellé, type, valeur par défaut) ; la normalisation et le panneau de l'éditeur le prennent seuls, le rendu est dans `DocumentRenderer`. |
| Rendre une page personnalisable | Ses morceaux deviennent des « blocs du site » (vues de `resources/views/pages/widgets`), sa vue se réduit à `@include('documents.page', ...)`, et sa description va dans `app/Documents/SitePageTypes.php`, avec un modèle d'origine qui reproduit l'ancienne page. |
| Nouvelle bibliothèque tierce | Sa ligne dans `THIRD-PARTY-NOTICES.md` et dans le chapitre [[n licence]], et son texte de licence livré à côté d'elle. Aucune ressource chargée depuis un autre serveur. |

## Reconstruire cette documentation

La documentation est produite à partir des chapitres en Markdown de `docs/complete/fr/` et des tableaux générés par `docs/build/sources.py`. Les chapitres sont rangés par partie : `0_intro`, `1_utilisateur`, `2_personnel` et `3_administrateur`. Ils sont numérotés dans l'ordre des noms de fichiers. Un renvoi s'écrit `chapitre [[!n cle]]`, où la clé est le nom du fichier sans son numéro (`11_regles.md` donne `regles`) : le numéro est calculé à la construction.

```
python3 -m venv docs/build/.venv
docs/build/.venv/bin/pip install pymupdf pyyaml
docs/build/.venv/bin/python docs/build/build_complete.py
```

Il faut aussi `pandoc` et un navigateur Chromium : Brave par défaut, ou un autre avec la variable `NOVA_DOC_BROWSER` (chemin de son exécutable). Les polices DejaVu de dompdf sont intégrées au PDF : il faut donc les dépendances PHP (`composer install`). À chaque release, le processus `release.yml` reconstruit l'édition générique avec Chrome et la joint à la release.

Le script produit l'**édition générique**, décrite dans la liste `EDITIONS` de `build_complete.py` : chapitres de `docs/complete/fr/`, fichier `docs/pdf/NovaCreneaux - Documentation complete.pdf`.

Un établissement peut y ajouter sa propre **édition locale** : un dossier `docs/complete/<nom>/` qui contient `edition.json` (mêmes clés qu'une entrée de `EDITIONS`), ses chapitres, et au besoin `figures/` et `images/`. Le script la trouve seul quand le dossier est présent ; rien d'autre n'est à modifier, et ce dossier peut rester hors du dépôt public.

Une édition fixe ses parties, la liste de leurs chapitres (les siens ou ceux de l'édition générique), sa couverture et son en-tête. Quand elle reprend un chapitre générique qui renvoie à un chapitre absent de l'édition, la table `alias` indique le chapitre qui le remplace. Pour ne construire qu'une édition, donnez son nom : `build_complete.py generique`.
