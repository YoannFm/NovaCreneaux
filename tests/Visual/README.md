# Test visuel du thème

Compare les pages principales du site et de l'administration (en clair et en sombre, sur ordinateur et sur téléphone, menu de l'administration déplié et replié, menu du compte, infobulle) à des captures de référence. À lancer avant de publier une version qui touche au thème (`resources/admin-theme`, `resources/css`, gabarits).

Les polices et le rendu du texte diffèrent d'un système à l'autre : les captures de référence ne sont pas dans le dépôt. On les prend sur sa machine, à partir de la version qui fonctionne, puis on compare après les modifications.

## Une seule fois

Le test fait tourner le site : il lui faut les dépendances PHP et JavaScript, un `.env` avec sa clé (`APP_KEY`, ce fichier reste local) et le navigateur de Playwright.

```bash
composer install
npm install
[ -f .env ] || cp .env.example .env
grep -q "^APP_KEY=base64" .env || php artisan key:generate
npx playwright install chromium
```

## Avant de modifier le thème

Sur la version actuelle (qui fonctionne), compiler puis prendre les captures de référence :

```bash
npm run build
npm run test:visual:reference
```

## Après les modifications

```bash
npm run build
npm run test:visual
```

Chaque différence fait échouer le test. Le rapport (`tests/Visual/report/index.html`) montre, pour chaque page, la capture de référence, la nouvelle capture et les différences. Une différence voulue : reprendre les captures de référence (`npm run test:visual:reference`).

## Comment ça marche

- `prepare.php` crée une base SQLite neuve (`storage/framework/visual/visual.sqlite`) avec les mêmes comptes et données à chaque passage : `admin@exemple.fr`, `perso@exemple.fr` (personnel délégué), `eleve@exemple.fr`, mot de passe `motdepasse1`.
- `server.php` sert le site (`php -S`) avec l'heure figée au 25 novembre 2026 à 10 h : les dates affichées ne changent pas d'un jour à l'autre. Le code du site n'est pas modifié.
- Le fichier `.env` de la copie de travail fournit `APP_KEY` ; le reste de la configuration vient de `playwright.config.js`.
- En complément, sans navigateur : `tests/Unit/ThemeClassesTest` vérifie à chaque suite de tests que chaque classe CSS des gabarits a un style ou sert à un script.
