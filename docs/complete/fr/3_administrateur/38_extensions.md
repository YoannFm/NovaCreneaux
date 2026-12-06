# Extensions

Une extension ajoute une fonction au site (par exemple des statistiques) sans modifier son code. Ce chapitre s'adresse d'abord à l'administrateur. La dernière section décrit le format d'une extension pour les développeurs.

## Extensions du catalogue

Le catalogue officiel propose les extensions suivantes. Chacune s'installe, se règle et se retire sans toucher au site. Une extension qui demande une version plus récente de NovaCreneaux ne s'active pas, et le message donne la version nécessaire : mettez d'abord le site à jour.

| Extension | Pour qui | Ce qu'elle ajoute |
|---|---|---|
| **Rappels** | Chaque compte | Un e-mail la veille ou le jour de chaque séance réservée, avec l'heure limite pour annuler. |
| **Liste d'attente** | Chaque compte | Sur un créneau complet, une inscription en liste d'attente ; une place libérée est réservée pour la première personne, ou celle-ci est prévenue. Page « Liste d'attente » dans le menu du compte. |
| **Agenda** | Chaque compte | Une adresse d'agenda personnelle (téléphone, Google Agenda, Outlook) où les réservations apparaissent et disparaissent seules. Page « Mon agenda » dans le menu du compte. |
| **Présences** | Personnel (permission « Faire l'appel ») | L'appel de chaque séance sur une page : présent, absent ou absent justifié, avec une remarque, le bilan des absences et des exports PDF, CSV ou JSON. |
| **Statistiques** | Personnel (permissions « Voir » et « Recevoir le bilan ») | Fréquentation par ressource, jour, heure et classe, annulations, export CSV, bloc du tableau de bord et bilan par e-mail. Aucun nom n'est affiché. |
| **Écran d'affichage** | Personnel (permission « Gérer l'écran ») | Un écran plein écran pour l'entrée (télévision, borne) : places libres de chaque créneau du jour, heure, texte défilant, à une adresse secrète. |
| **Astuces** | Chaque compte et personnel (permission « Gérer les astuces ») | Des astuces « Le saviez-vous ? » sur l'accueil et le tableau de bord du personnel ; l'administration en ajoute, les modifie ou les coupe. |
| **Livres** | Personnel (permission « Gérer les livres et les prêts ») et chaque compte | Un catalogue de livres par ressource : prêts, réservations en ligne, rappels et retards par e-mail, import et export. |

Chacune est décrite en détail (mise en place, réglages, pages, données) au chapitre [[n catalogue-extensions]].

## Gérer les extensions

*Réservé aux administrateurs : **Extensions**.*

**Catalogue.** La page lit la liste des extensions publiées dans le dépôt GitHub du catalogue (`YoannFm/NovaCreneaux-plugins` par défaut). Cette liste est signée, et une liste dont la signature est fausse est refusée. Le bouton d'actualisation la relit.

[[fig extensions]]

**Page d'une extension.** Le nom d'une extension, installée ou du catalogue (lien **En savoir plus**), ouvre sa page : un carrousel de captures d'écran, ce à quoi elle sert et sa mise en route, ses notes de version (la plus récente ouverte), ses permissions et les boutons pour l'installer, l'activer ou la mettre à jour. Pour une extension pas encore installée, ou quand une version plus récente est disponible, le site télécharge son archive signée, vérifie la signature et n'en garde que la présentation, les notes et les images (`storage/app/plugins-preview`). Les images sont servies par le site : le navigateur ne charge rien depuis un autre serveur.

**Installer.** Le site télécharge l'archive, vérifie sa signature et son contenu (taille, nombre de fichiers, chemins interdits, liens symboliques refusés), puis la décompresse dans `plugins/<identifiant>/`. Seules les extensions du catalogue, signées, peuvent être activées.

**Mettre à jour.** Quand le catalogue propose une version plus récente d'une extension installée, un bouton **Mettre à jour** apparaît. L'ancienne version est gardée dans `storage/app/plugins-backup` (les deux dernières). Une extension active met à jour ses tables aussitôt, après une sauvegarde de la base. Une version **plus ancienne** que celle installée est toujours refusée (un ancien catalogue ne peut pas réinstaller une version corrigée depuis) ; réinstaller la même version reste possible.

**Réglages.** **Extensions > Réglages** (administrateurs, extension active) affiche le formulaire des réglages de l'extension. Un champ vide reprend la valeur par défaut. Chaque modification est inscrite au journal d'activité (« Réglages d'extension modifiés », avec l'avant et l'après).

**Permissions et menu.** Une extension peut déclarer ses permissions : elles apparaissent dans le formulaire des rôles (**Rôles**), sous le nom de l'extension, et se donnent au personnel comme celles du site. Son entrée de menu n'est visible que pour qui a la permission. Une extension destinée à chaque compte ajoute plutôt un lien dans le menu du compte (à côté de « Mon profil ») et ses e-mails facultatifs dans **Mon profil > E-mails**.

**Activer.** Le site vérifie que l'extension est compatible : version de l'API des extensions acceptée (de 1 à [[plugin_api]] pour ce site : une extension écrite pour une API plus ancienne fonctionne toujours) et version minimale de NovaCreneaux. Si l'extension crée des tables, **le site sauvegarde d'abord la base**. Si cette sauvegarde échoue, rien n'est modifié. Les permissions et les entrées de menu de l'extension apparaissent alors dans l'administration.

**Désactiver.** L'extension cesse d'être chargée. Ses permissions n'accordent plus rien, mais restent enregistrées dans les rôles.

**Supprimer.** Possible seulement pour une extension désactivée. Ses fichiers sont supprimés. **Ses tables restent en base**, pour que ses données ne soient pas perdues par erreur.

**Sécurité de fonctionnement.** L'état des extensions (actives, en échec) est un fichier, `storage/app/plugins.json`, lu avant la base de données. Une extension qui plante au chargement est désactivée automatiquement et le site continue de fonctionner. Une extension qui rendrait la base inutilisable peut toujours être désactivée en ligne de commande :

```
php artisan plugin:manage list
php artisan plugin:manage disable <identifiant>
```

## Format d'une extension (développeurs)

Une extension est un dossier qui contient au minimum un fichier `plugin.json`. Exemple tiré de `app/Plugins/Manifest.php` :

```
{
[[manifest]]
}
```

| Clé | Règle de validation |
|---|---|
| `id` | Lettres minuscules, chiffres et tirets, 3 à 40 caractères, commence par une lettre. |
| `name`, `description` | 80 et 300 caractères au plus. |
| `version` | Forme `1.2.3`. |
| `api` | Numéro entier de l'API des extensions visée ([[plugin_api]]). |
| `requires_nova` | Version minimale de NovaCreneaux, forme `1.6.0`. |
| `url` | Commence par `https://`. |
| `authors` | Liste de noms (100 caractères au plus chacun). |
| `autoload` | Espaces de noms PHP vers dossiers. L'espace de noms commence par `NovaPlugin\` : une extension ne peut pas se faire passer pour le code du site. |
| `providers` | Classes de démarrage, prises dans les espaces de noms déclarés. Chacune étend `App\Plugins\PluginProvider`. |
| `permissions` | Clé en minuscules vers libellé (100 caractères au plus). Elles deviennent `id.cle` dans les rôles. |
| `menu` | Entrées du menu de l'administration : libellé, icône, route, permission (ou `admin`). |
| `settings` (API 2) | Réglages modifiables dans Extensions > Réglages : libellé, type (`text`, `number` avec `min` et `max`, `boolean`, `select` avec `options`), aide et valeur par défaut. Le site construit le formulaire, le valide et note chaque modification au journal. |
| `mails` (API 3) | E-mails facultatifs de l'extension : libellé, précision, `default` (envoyé ou non tant que la personne n'a pas choisi) et `permission` facultative (l'e-mail n'est proposé qu'aux comptes qui l'ont, depuis NovaCreneaux 1.8.1). Ils apparaissent dans Mon profil > E-mails et dans les choix par défaut de Paramètres > E-mail. |
| `account_menu` (API 3) | Liens du menu du compte (à côté de « Mon profil ») vers les pages de l'extension : libellé, icône, route `plugin.<id>....`. |

**Ce que fournit `PluginProvider` :**

- `loadViews()` : vues du dossier `resources/views`, utilisables avec le préfixe de l'extension (`view('stats::index')`) ;
- `adminRoutes($fichier, $permission)` : routes servies sous `/admin/p/<id>/...`, nommées `admin.plugin.<id>....`, réservées au personnel qui a la permission donnée (déclarée dans `plugin.json`), ou aux administrateurs avec `admin` ;
- `listen(Evenement::class, $fonction)` (API 2) : réagir à une réservation créée ou annulée, à un compte créé ou supprimé ;
- `dashboardWidget($titre, $vue, $permission, $donnees)` (API 2) : un bloc du tableau de bord, visible seulement avec la permission (sans permission, `null` : tout le personnel, depuis l'API 6) ;
- `daily($nom, $fonction, 'HH:MM')` et `hourly($nom, $fonction)` (API 2) : tâches lancées par le planificateur (tâche cron du serveur) ;
- `setting($cle)` (API 2) : valeur d'un réglage déclaré dans `plugin.json` ;
- `userRoutes($fichier)` et `publicRoutes($fichier)` (API 3) : pages des comptes connectés et pages publiques, sous `/ext/<id>/...`, nommées `plugin.<id>....` ; les pages publiques sont limitées à 120 requêtes par minute et ne montrent rien de personnel sans jeton secret dans l'adresse ;
- `document($nom, $genre, $libelle, $description, $variables, $donnees, $modele, $exemples)` (API 4, NovaCreneaux 1.9.0) : un e-mail ou un PDF personnalisable dans Paramètres > E-mails, PDF et pages, rangé sous le nom de l'extension. L'e-mail s'envoie avec une classe qui étend `App\Mail\DocumentMail`, le PDF avec `App\Documents\DocumentPdf` ;
- `page($nom, $libelle, $description, $vue, $blocs, $modele, ...)` (API 5, NovaCreneaux 1.9.2) : une page de l'extension personnalisable de la même façon ; sa vue inclut `documents.page` là où le contenu personnalisable s'affiche, et ses « blocs du site » sont des vues de l'extension ;
- `homeWidget($titre, $vue, $donnees)` et `profileWidget($titre, $vue, $donnees)` (API 6, NovaCreneaux 1.10.0) : un bloc de la page d'accueil ou une carte de la page Mon profil, pour chaque compte connecté. Ils s'affichent à l'emplacement « Blocs des extensions » de ces pages, que l'on peut déplacer dans Paramètres > E-mails, PDF et pages. Une vue qui n'affiche rien ne laisse pas de carte vide ;
- `tip($cle, $texte, $endroit, $route, $permission, $condition)` (API 6, NovaCreneaux 1.10.0) : une astuce « Le saviez-vous ? » pour l'accueil (`home`) ou le tableau de bord du personnel (`admin`). Le texte entre crochets devient le lien vers la route. La condition masque une astuce sans objet (par exemple, une fois la double authentification activée). Le site garde la liste ; une extension d'affichage les montre. Sans elle, rien ne s'affiche.

Le code de l'extension appelé par le site (écouteur, bloc, tâche) est isolé : s'il échoue, l'erreur est inscrite dans le journal du serveur avec le nom de l'extension, et la réservation, le tableau de bord ou les autres tâches continuent.

Les migrations du dossier `database/migrations` de l'extension sont lancées par le site à l'activation, et à chaque mise à jour de l'extension active. Une mise à jour du site ne les lance jamais.

**Page de présentation.** Facultative, dans le dossier `docs/` de l'extension : `presentation.md` (Markdown, ce à quoi sert l'extension), `changelog.json` (liste de `{"version", "title", "notes"}`, notes en Markdown) et `images/` (8 images PNG, JPEG, WebP ou GIF au plus, 3 Mo chacune, affichées par ordre de nom ; le format est reconnu au contenu du fichier). Le HTML écrit dans le Markdown est affiché tel quel, jamais interprété. Sans ces fichiers, la page reprend la description de `plugin.json`.

**Publier une extension.** Les scripts `scripts/plugins/pack.php` (construire l'archive) et `scripts/plugins/catalog.php` (produire l'index du catalogue) servent à l'éditeur du catalogue, qui signe archives et index avec sa clé secrète.
