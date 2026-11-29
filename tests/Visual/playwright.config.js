// Test visuel du theme : captures des pages principales comparees a des captures de reference prises sur la
// version precedente, sur la meme machine (les polices different d'un systeme a l'autre). Mode d'emploi : README.md.
import { defineConfig, devices } from '@playwright/test';
import { fileURLToPath } from 'node:url';

const root = fileURLToPath(new URL('../..', import.meta.url));
const port = 8791;
const env = {
    APP_ENV: 'local', APP_DEBUG: 'false', APP_INSTALLED: 'true', APP_URL: `http://127.0.0.1:${port}`,
    DB_CONNECTION: 'sqlite', DB_DATABASE: `${root}storage/framework/visual/visual.sqlite`,
    VISUAL_DATABASE: `${root}storage/framework/visual/visual.sqlite`, VISUAL_NOW: '2026-11-25 10:00:00',
    // Session tres longue : avec l'heure figee dans le passe, un cookie de 2 h serait deja expire (erreur 419)
    CACHE_STORE: 'array', SESSION_DRIVER: 'file', SESSION_LIFETIME: '5256000', MAIL_MAILER: 'array', QUEUE_CONNECTION: 'sync', LOG_CHANNEL: 'null',
    NOVA_BACKUPS_ON_REQUEST: 'false', NOVA_WEBHOOKS_ON_REQUEST: 'false', PHP_CLI_SERVER_WORKERS: '4',
};

export default defineConfig({
    testDir: '.',
    snapshotPathTemplate: '{testDir}/snapshots/{arg}{ext}',
    fullyParallel: false,
    workers: 1,
    reporter: [['list'], ['html', { outputFolder: 'report', open: 'never' }]],
    outputDir: 'results',
    expect: { toHaveScreenshot: { maxDiffPixels: 30, animations: 'disabled', caret: 'hide', stylePath: './screenshot.css' } },
    use: { baseURL: `http://127.0.0.1:${port}`, trace: 'off' },
    projects: [
        { name: 'ordinateur', use: { viewport: { width: 1366, height: 900 } } },
        // Dimensions et ecran tactile d'un iPhone, avec Chromium (un seul navigateur a installer)
        { name: 'telephone', use: { ...devices['iPhone 13'], browserName: 'chromium' } },
    ],
    webServer: {
        command: `php tests/Visual/prepare.php && php -S 127.0.0.1:${port} -t public tests/Visual/server.php`,
        cwd: root,
        env,
        url: `http://127.0.0.1:${port}/login`,
        reuseExistingServer: false,
        timeout: 120_000,
    },
});
