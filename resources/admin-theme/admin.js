/*!
 * Scripts communs du site : Bootstrap 5.3 (MIT) et SimpleBar (MIT) pour le menu lateral.
 * Licences et auteurs : THIRD-PARTY-NOTICES.md a la racine du projet.
 */
import * as bootstrap from 'bootstrap';
import SimpleBar from 'simplebar';
import './admin.scss';

// Les pages appellent bootstrap.Modal, bootstrap.Tooltip... apres DOMContentLoaded
window.bootstrap = bootstrap;

document.addEventListener('DOMContentLoaded', () => {
    // Infobulles des icones et boutons (listes des comptes, des roles...)
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((element) => new bootstrap.Tooltip(element));

    const sidebar = document.querySelector('.js-sidebar');
    const scroller = document.querySelector('.js-simplebar');
    if (scroller) {
        const bar = new SimpleBar(scroller);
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
