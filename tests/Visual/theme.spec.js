// Pages principales du site et de l'administration, en clair et en sombre (projets « ordinateur » et « telephone » :
// playwright.config.js). Chaque capture est comparee a celle de reference : voir README.md.
import { test, expect } from '@playwright/test';

const PASSWORD = 'motdepasse1';

const PAGES = {
    visiteur: { email: null, pages: ['login', 'forgot-password'] },
    eleve: { email: 'eleve@exemple.fr', pages: ['', 'reserver', 'mes-reservations', 'profile'] },
    personnel: { email: 'perso@exemple.fr', pages: ['admin'] },
    // Mise a jour et Extensions interrogent GitHub : pas dans le test (resultat variable, reseau)
    admin: {
        email: 'admin@exemple.fr',
        pages: ['admin', 'admin/settings', 'admin/users', 'admin/roles', 'admin/resources', 'admin/reservations', 'admin/documents', 'admin/pages'],
    },
};

async function login(page, email) {
    await page.goto('/login');
    await page.fill('input[name=email]', email);
    await page.fill('input[name=password]', PASSWORD);
    await Promise.all([page.waitForURL((url) => !url.pathname.startsWith('/login')), page.click('button[type=submit]')]);
}

/** Nom de fichier lisible : « admin-settings », « eleve-accueil »... */
const shotName = (account, path) => `${account}-${path.replace(/\//g, '-') || 'accueil'}`;

for (const theme of ['light', 'dark']) {
    test.describe(`theme ${theme}`, () => {
        test.beforeEach(async ({ page }) => {
            await page.addInitScript((value) => window.localStorage.setItem('nc-theme', value), theme);
        });

        for (const [account, { email, pages }] of Object.entries(PAGES)) {
            test(`${account} : pages`, async ({ page }, info) => {
                const errors = [];
                page.on('pageerror', (error) => errors.push(String(error)));
                if (email) {
                    await login(page, email);
                }
                for (const path of pages) {
                    const response = await page.goto('/' + path);
                    expect(response.status(), path).toBe(200);
                    await expect(page).toHaveScreenshot(`${info.project.name}-${theme}-${shotName(account, path)}.png`, { fullPage: true });
                }
                expect(errors, 'erreurs JavaScript').toEqual([]);
            });
        }

        test('admin : menu, compte, infobulle', async ({ page }, info) => {
            const shot = (name) => `${info.project.name}-${theme}-admin-${name}.png`;
            await login(page, 'admin@exemple.fr');
            await page.goto('/admin/users');
            // Sans transition : le menu est a sa place finale tout de suite (sinon son bord bougeait d'un pixel selon le moment)
            await page.addStyleTag({ content: '*, *::before, *::after { transition: none !important; }' });

            await page.locator('.js-sidebar-toggle').click();
            await expect(page).toHaveScreenshot(shot('menu-bascule'));

            // Sur telephone, le menu ouvert recouvre la page (on le ferme par le voile) : le test s'arrete la
            if (info.project.name === 'ordinateur') {
                await page.locator('.js-sidebar-toggle').click();

                await page.locator('.navbar [data-bs-toggle=dropdown]').last().click();
                await expect(page).toHaveScreenshot(shot('menu-compte'));
                await page.keyboard.press('Escape');

                await page.locator('[data-bs-toggle=tooltip][title=Modifier], [data-bs-toggle=tooltip][data-bs-original-title=Modifier]').first().hover();
                await expect(page.locator('.tooltip.show')).toBeVisible();
                await expect(page).toHaveScreenshot(shot('infobulle'));
            }
        });
    });
}
