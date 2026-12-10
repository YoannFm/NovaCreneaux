/*!
 * Scripts communs du site : Bootstrap 5.3 (MIT) et SimpleBar (MIT) pour le menu lateral.
 * Licences et auteurs : THIRD-PARTY-NOTICES.md a la racine du projet.
 */
import * as bootstrap from 'bootstrap';
import SimpleBar from 'simplebar';
import './admin.scss';

// Les pages appellent bootstrap.Modal, bootstrap.Tooltip... apres DOMContentLoaded
window.bootstrap = bootstrap;

/**
 * Tableaux lisibles sur telephone (style dans _tables.scss) : chaque cellule recoit le titre de sa colonne.
 * Tous les tableaux .table-responsive du site et des extensions, sans rien ecrire dans les gabarits.
 */
function stackTables() {
    document.querySelectorAll('.table-responsive > .table').forEach((table) => {
        const titles = [...table.querySelectorAll(':scope > thead > tr:last-child > th')].map((th) => th.textContent.trim());
        if (!titles.length) {
            return;
        }
        table.classList.add('nc-stack');
        table.querySelectorAll(':scope > tbody > tr').forEach((row) => {
            [...row.children].forEach((cell, index) => {
                if (titles[index] && cell.colSpan === 1) {
                    cell.dataset.label = titles[index];
                }
            });
        });
    });
}

/**
 * Garder la position du menu lateral d'une page a l'autre : sans cela il remontait en haut
 * a chaque rafraichissement. Memorisee pour l'onglet (sessionStorage), restauree a l'ouverture.
 */
function keepSidebarScroll(content) {
    if (!content) {
        return;
    }
    const KEY = 'nc-sidebar-scroll';
    let store;
    try {
        store = window.sessionStorage;
    } catch (error) {
        return; // navigation privee ou stockage refuse : on laisse le menu en haut
    }
    const saved = parseInt(store.getItem(KEY) ?? '', 10);
    // SimpleBar calcule la hauteur a faire defiler apres la mise en page : tant qu'elle vaut 0,
    // scrollTop est ramene a 0. On restaure donc aussi au frame suivant et au chargement complet.
    const restore = () => {
        if (saved > 0 && content.scrollTop !== saved) {
            content.scrollTop = saved;
        }
    };
    restore();
    requestAnimationFrame(restore);
    window.addEventListener('load', restore, { once: true });
    content.addEventListener('scroll', () => store.setItem(KEY, String(content.scrollTop)));
}

document.addEventListener('DOMContentLoaded', () => {
    stackTables();

    // Infobulles des icones et boutons (listes des comptes, des roles...)
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((element) => new bootstrap.Tooltip(element));

    const sidebar = document.querySelector('.js-sidebar');
    const scroller = document.querySelector('.js-simplebar');
    if (scroller) {
        const bar = new SimpleBar(scroller);
        keepSidebarScroll(bar.getScrollElement());
        // Une rubrique du menu qui s'ouvre ou se ferme change la hauteur a faire defiler
        document.querySelectorAll('.js-sidebar [data-bs-parent]').forEach((group) => {
            group.addEventListener('shown.bs.collapse', () => bar.recalculate());
            group.addEventListener('hidden.bs.collapse', () => bar.recalculate());
        });
    }

    const toggle = document.querySelector('.js-sidebar-toggle');
    if (sidebar && toggle) {
        toggle.addEventListener('click', () => {
            sidebar.classList.toggle('collapsed');
            // Les elements qui dependent de la largeur (graphiques, tableaux) se recalculent
            sidebar.addEventListener('transitionend', () => window.dispatchEvent(new Event('resize')), { once: true });
        });
    }
});
