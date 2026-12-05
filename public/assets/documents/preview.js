/*
 * Charge dans le cadre de l'editeur de modeles, en construction comme en apercu : le rendu n'est qu'un visuel.
 * Aucun lien ne quitte la page et aucun formulaire ne part (sinon l'apercu de la connexion connectait vraiment).
 */
document.addEventListener('click', (event) => {
    if (event.target.closest('a[href]')) event.preventDefault();
}, true);
document.addEventListener('submit', (event) => event.preventDefault(), true);
