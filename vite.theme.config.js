import { defineConfig } from 'vite';
import { fileURLToPath } from 'node:url';
import { readFileSync, writeFileSync } from 'node:fs';

// Mentions des auteurs et licences en tete des fichiers produits : le minificateur retire tous les commentaires,
// or les licences MIT demandent de garder la mention de copyright avec le code. Detail : THIRD-PARTY-NOTICES.md.
const BANNER = `/*!
 * NovaCreneaux - theme commun (MIT). Contient :
 * AdminKit v3.5.0 - Copyright (c) 2020-2024 AdminKit Authors - MIT - https://adminkit.io/
 * Bootstrap v5.3.8 - Copyright (c) 2011-2025 The Bootstrap Authors - MIT - https://getbootstrap.com/
 * Popper v2.11.8 - Copyright (c) 2019 Federico Zivolo - MIT - https://popper.js.org/
 * SimpleBar v5.3.9 - Copyright (c) 2015 Jonathan Nicol - MIT - https://github.com/Grsmto/simplebar
 *   et ses dependances : lodash.debounce, lodash.memoize, lodash.throttle (jQuery Foundation and other contributors, MIT),
 *   can-use-dom (Kiran Abburi, MIT), core-js (Denis Pushkarev, MIT), @juggle/resize-observer (Juggle, Apache-2.0)
 * Textes complets des licences : dossier licenses/ a cote de ce fichier, et THIRD-PARTY-NOTICES.md.
 */
`;

const licenseBanner = () => ({
    name: 'nova-license-banner',
    // Apres l'ecriture : le CSS est produit par Vite apres les greffons de generateBundle
    writeBundle(options, bundle) {
        for (const fileName of Object.keys(bundle).filter((name) => /\.(css|js)$/.test(name))) {
            const path = `${options.dir}/${fileName}`;
            writeFileSync(path, BANNER + readFileSync(path, 'utf8'));
        }
    },
});

// Theme commun (AdminKit + Bootstrap + SimpleBar), compile vers public/assets/vendor/admin.css et admin.js :
// adresses fixes, chargees par les gabarits sans passer par le manifeste de Vite. Script classique (defer), pas un module.
export default defineConfig({
    publicDir: false,
    plugins: [licenseBanner()],
    css: { preprocessorOptions: { scss: { quietDeps: true, silenceDeprecations: ['import', 'global-builtin', 'color-functions'] } } },
    build: {
        outDir: 'public/assets/vendor',
        emptyOutDir: false,
        cssCodeSplit: false,
        sourcemap: false,
        lib: {
            entry: fileURLToPath(new URL('resources/admin-theme/admin.js', import.meta.url)),
            name: 'NovaAdminTheme',
            formats: ['iife'],
            fileName: () => 'admin.js',
            cssFileName: 'admin',
        },
    },
});
