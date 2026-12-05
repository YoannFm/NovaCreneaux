# Composants tiers

NovaCreneaux est distribué sous licence MIT (fichier `LICENSE`). Il livre aussi des composants écrits par d'autres auteurs, chacun sous sa propre licence, listés ci-dessous. Le texte complet de chaque licence accompagne le composant à l'endroit indiqué.

## Interface (navigateur)

| Composant | Version | Auteurs | Licence | Fichiers livrés | Texte de la licence |
|---|---|---|---|---|---|
| AdminKit | 3.5.0 | AdminKit Authors (Paul Laros) | MIT | sources SCSS dans `resources/admin-theme/adminkit`, compilées dans `public/assets/vendor/admin.css` | `resources/admin-theme/adminkit/LICENSE`, `public/assets/vendor/licenses/adminkit.txt` |
| Bootstrap | 5.3.8 | The Bootstrap Authors | MIT | `public/assets/vendor/admin.css`, `public/assets/vendor/admin.js` | `public/assets/vendor/licenses/bootstrap.txt` |
| Popper | 2.11.8 | Federico Zivolo | MIT | `public/assets/vendor/admin.js` | `public/assets/vendor/licenses/popper.txt` |
| SimpleBar | 5.3.9 | Jonathan Nicol | MIT | `public/assets/vendor/admin.css`, `public/assets/vendor/admin.js` | `public/assets/vendor/licenses/simplebar.txt` |
| lodash.debounce, lodash.memoize, lodash.throttle | 4.0.8, 4.1.2, 4.1.1 | jQuery Foundation and other contributors | MIT | `public/assets/vendor/admin.js` (dépendances de SimpleBar) | `public/assets/vendor/licenses/lodash.*.txt` |
| can-use-dom | 0.1.0 | Kiran Abburi | MIT | `public/assets/vendor/admin.js` (dépendance de SimpleBar) | `public/assets/vendor/licenses/can-use-dom.txt` |
| core-js | 3.51.0 | Denis Pushkarev | MIT | `public/assets/vendor/admin.js` (dépendance de SimpleBar) | `public/assets/vendor/licenses/core-js.txt` |
| @juggle/resize-observer | 3.4.0 | Juggle Ltd | Apache-2.0 | `public/assets/vendor/admin.js` (dépendance de SimpleBar) | `public/assets/vendor/licenses/juggle-resize-observer.txt` |
| Alpine.js | 3.15.12 | Caleb Porzio and contributors | MIT | `public/build/assets/app-*.js` | `public/assets/vendor/licenses/alpinejs.txt` |
| Bootstrap Icons (feuille de style et police) | 1.13.1 | The Bootstrap Authors | MIT | `public/vendor/bootstrap-icons` | `public/vendor/bootstrap-icons/LICENSE` |
| TinyMCE | 8.11.1 | Ephox Corporation DBA Tiny Technologies, Inc. | GPL-2.0 ou ultérieure | `public/vendor/tinymce` (éditeur de texte de l'administration, utilisé sans modification) | `public/vendor/tinymce/license.md` |
| DOMPurify (inclus dans TinyMCE) | 3.5.0 | Cure53 and other contributors | Apache-2.0 ou MPL-2.0 | `public/vendor/tinymce/tinymce.min.js` | en-tête de `tinymce.min.js` |
| SortableJS | 1.15.6 | All contributors to Sortable | MIT | `public/vendor/sortablejs` | `public/vendor/sortablejs/LICENSE` |
| Swagger UI | 5.36.0 | SmartBear Software Inc. | Apache-2.0 | `public/vendor/swagger-ui` (documentation de l'API) | `public/vendor/swagger-ui/LICENSE` et `NOTICE` |
| DOMPurify (inclus dans Swagger UI) | 3.4.17 | Cure53 and other contributors | Apache-2.0 ou MPL-2.0 | `public/vendor/swagger-ui/swagger-ui-bundle.js` | `public/vendor/swagger-ui/swagger-ui-bundle.js.LICENSE.txt` |

Les sources de TinyMCE sont publiées par leur auteur : https://github.com/tinymce/tinymce. Le site les livre telles quelles, sans modification, à côté du reste du logiciel : elles restent sous leur propre licence.

Le thème (`public/assets/vendor/admin.css` et `admin.js`) se reconstruit avec `npm run build:theme` à partir de `resources/admin-theme`. Ses réglages propres (`_variables.scss`, `_surfaces.scss`, `admin.js`) sont écrits pour NovaCreneaux.

## Polices des PDF

| Composant | Auteurs | Licence | Emplacement |
|---|---|---|---|
| DejaVu Sans (et variantes) | DejaVu fonts team, d'après Bitstream Vera | licence Bitstream Vera et domaine public | `vendor/dompdf/dompdf/lib/fonts` (fichier `mustRead.html`) |

## Bibliothèques PHP (dossier `vendor`)

Installées par Composer (`composer.lock`). Chaque paquet garde son fichier de licence dans son dossier `vendor/<auteur>/<paquet>`.

| Paquet | Version | Licence |
|---|---|---|
| `bacon/bacon-qr-code` | v3.1.1 | BSD-2-Clause |
| `brick/math` | 1.0.0 | MIT |
| `carbonphp/carbon-doctrine-types` | 3.2.1 | MIT |
| `dasprid/enum` | 1.0.7 | BSD-2-Clause |
| `dflydev/dot-access-data` | v3.0.3 | MIT |
| `doctrine/inflector` | 2.1.1 | MIT |
| `doctrine/lexer` | 3.0.3 | MIT |
| `dompdf/dompdf` | v3.1.6 | LGPL-2.1 |
| `dompdf/php-font-lib` | 1.0.2 | LGPL-2.1-or-later |
| `dompdf/php-svg-lib` | 1.0.2 | LGPL-3.0-or-later |
| `dragonmantank/cron-expression` | v3.6.1 | MIT |
| `egulias/email-validator` | 4.0.5 | MIT |
| `fruitcake/php-cors` | v1.4.0 | MIT |
| `graham-campbell/result-type` | v1.2.0 | MIT |
| `guzzlehttp/guzzle` | 8.6.2 | MIT |
| `guzzlehttp/promises` | 3.2.0 | MIT |
| `guzzlehttp/psr7` | 3.6.0 | MIT |
| `guzzlehttp/uri-template` | v2.0.1 | MIT |
| `laravel/framework` | v13.45.0 | MIT |
| `laravel/prompts` | v0.3.28 | MIT |
| `laravel/sanctum` | v4.3.3 | MIT |
| `laravel/serializable-closure` | v2.2.0 | MIT |
| `laravel/tinker` | v3.0.2 | MIT |
| `league/commonmark` | 2.10.11 | BSD-3-Clause |
| `league/config` | v1.2.0 | BSD-3-Clause |
| `league/flysystem` | 3.36.0 | MIT |
| `league/flysystem-local` | 3.35.3 | MIT |
| `league/mime-type-detection` | 1.17.0 | MIT |
| `league/uri` | 7.10.1 | MIT |
| `league/uri-interfaces` | 7.10.1 | MIT |
| `masterminds/html5` | 2.12.0 | MIT |
| `monolog/monolog` | 3.13.0 | MIT |
| `nesbot/carbon` | 3.15.2 | MIT |
| `nette/schema` | v1.4.0 | BSD-3-Clause ou GPL-2.0-only ou GPL-3.0-only |
| `nette/utils` | v4.1.6 | BSD-3-Clause ou GPL-2.0-only ou GPL-3.0-only |
| `nikic/php-parser` | v5.7.0 | BSD-3-Clause |
| `nunomaduro/termwind` | v2.4.1 | MIT |
| `paragonie/pqcrypto_compat` | v0.3.4 | ISC |
| `paragonie/sodium_compat` | v2.6.1 | ISC |
| `phpoption/phpoption` | 1.10.0 | Apache-2.0 |
| `psr/clock` | 1.0.0 | MIT |
| `psr/container` | 2.0.2 | MIT |
| `psr/event-dispatcher` | 1.0.0 | MIT |
| `psr/http-client` | 1.0.3 | MIT |
| `psr/http-factory` | 1.1.0 | MIT |
| `psr/http-message` | 2.0 | MIT |
| `psr/log` | 3.0.2 | MIT |
| `psr/simple-cache` | 3.0.0 | MIT |
| `psy/psysh` | v0.12.24 | MIT |
| `ramsey/collection` | 2.1.1 | MIT |
| `ramsey/uuid` | 4.10.0 | MIT |
| `sabberworm/php-css-parser` | v9.5.0 | MIT |
| `symfony/clock` | v7.4.21 | MIT |
| `symfony/console` | v7.4.24 | MIT |
| `symfony/css-selector` | v7.4.22 | MIT |
| `symfony/deprecation-contracts` | v3.8.1 | MIT |
| `symfony/error-handler` | v7.4.22 | MIT |
| `symfony/event-dispatcher` | v7.4.17 | MIT |
| `symfony/event-dispatcher-contracts` | v3.8.1 | MIT |
| `symfony/finder` | v7.4.25 | MIT |
| `symfony/html-sanitizer` | v7.4.24 | MIT |
| `symfony/http-foundation` | v7.4.25 | MIT |
| `symfony/http-kernel` | v7.4.25 | MIT |
| `symfony/mailer` | v7.4.24 | MIT |
| `symfony/mime` | v7.4.24 | MIT |
| `symfony/polyfill-ctype` | v1.37.0 | MIT |
| `symfony/polyfill-intl-grapheme` | v1.43.3 | MIT |
| `symfony/polyfill-intl-idn` | v1.43.0 | MIT |
| `symfony/polyfill-intl-normalizer` | v1.43.0 | MIT |
| `symfony/polyfill-mbstring` | v1.43.3 | MIT |
| `symfony/polyfill-php80` | v1.43.0 | MIT |
| `symfony/polyfill-php82` | v1.43.0 | MIT |
| `symfony/polyfill-php83` | v1.43.0 | MIT |
| `symfony/polyfill-php84` | v1.43.0 | MIT |
| `symfony/polyfill-php85` | v1.44.0 | MIT |
| `symfony/polyfill-php86` | v1.43.0 | MIT |
| `symfony/polyfill-time` | v1.42.0 | MIT |
| `symfony/polyfill-uuid` | v1.43.0 | MIT |
| `symfony/process` | v7.4.24 | MIT |
| `symfony/routing` | v7.4.24 | MIT |
| `symfony/service-contracts` | v3.8.1 | MIT |
| `symfony/string` | v7.4.25 | MIT |
| `symfony/translation` | v7.4.24 | MIT |
| `symfony/translation-contracts` | v3.8.1 | MIT |
| `symfony/uid` | v7.4.21 | MIT |
| `symfony/var-dumper` | v7.4.24 | MIT |
| `tijsverkoyen/css-to-inline-styles` | v2.4.0 | BSD-3-Clause |
| `vlucas/phpdotenv` | v5.8.1 | BSD-3-Clause |
| `voku/portable-ascii` | 2.1.1 | MIT |
