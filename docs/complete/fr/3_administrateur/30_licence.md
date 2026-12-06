# Licence et distribution

## Licence de NovaCreneaux

NovaCreneaux est distribué sous **licence MIT** (fichier `LICENSE` à la racine du projet, copyright 2026 LE BORGNE Yoann). Le lien « Licence MIT » du pied de page en affiche le texte, livré avec chaque version dans `public/assets/vendor/licenses/novacreneaux.txt`.

En pratique, la licence MIT permet d'utiliser, de copier, de modifier et de redistribuer le logiciel, y compris dans un cadre commercial. Une seule condition : conserver la mention de copyright et le texte de la licence dans toutes les copies. Le logiciel est fourni « tel quel », sans garantie.

## Composants fournis avec le logiciel

L'archive contient des composants d'autres auteurs. Chacun garde sa propre licence.

| Composant | Version | Usage dans NovaCreneaux | Licence |
|---|---|---|---|
| Laravel | 13 | Cadriciel de l'application | MIT |
| Laravel Sanctum | 4 | Jetons de l'API | MIT |
| Dompdf | 3 | Export PDF (planning, modèles PDF) | LGPL 2.1 |
| Polices DejaVu | - | Police d'origine des PDF (livrée avec Dompdf) | Bitstream Vera, domaine public |
| Bacon QR Code | 3 | QR code de la double authentification, produit sur le serveur | BSD 2 clauses |
| Symfony HTML Sanitizer | 7 | Nettoyage des contenus HTML saisis | MIT |
| PQCrypto Compat | 0.3 | Seconde signature des mises à jour (ML-DSA), résistante à un ordinateur quantique | ISC |
| AdminKit | 3.5.0 | Thème de l'administration et du site | MIT |
| Bootstrap | 5.3.8 | Mise en page, formulaires, fenêtres | MIT |
| Popper | 2.11.8 | Placement des menus et bulles (avec Bootstrap) | MIT |
| SimpleBar | 5.3.9 | Défilement du menu de l'administration | MIT (ses dépendances : MIT, et Apache 2.0 pour `@juggle/resize-observer`) |
| Alpine.js | 3.15 | Petits comportements des pages publiques | MIT |
| TinyMCE | 8.11.1 | Éditeur de texte des pages, messages et conditions | GPL 2 ou plus (clé `gpl`) |
| Swagger UI | 5.36.0 | Page `/api/docs` | Apache 2.0 |
| SortableJS | 1.15.6 | Glisser-déposer (navigation, rôles, modèles) | MIT |
| Bootstrap Icons | 1.13.1 | Icônes | MIT |

La liste complète, avec les auteurs et l'emplacement de chaque texte de licence, est dans le fichier `THIRD-PARTY-NOTICES.md` du dépôt du projet. Les textes des licences sont livrés à côté des fichiers : `public/assets/vendor/licenses/` (thème), `public/vendor/` (TinyMCE, Swagger UI, SortableJS, Bootstrap Icons) et `vendor/` (paquets PHP). TinyMCE est chargé avec la clé `gpl`, qui correspond à sa distribution sous licence GPL.

Le site ne charge aucune ressource d'un autre serveur (ni CDN, ni police en ligne), assistant d'installation compris : l'adresse IP des visiteurs n'est transmise à aucun tiers.

## Distribution

- Chaque version est publiée sur la page « Releases » du dépôt GitHub `YoannFm/NovaCreneaux`, sous forme d'archive `novacreneaux-X.Y.Z.zip` accompagnée de sa signature `novacreneaux-X.Y.Z.zip.sig` (et, depuis 1.9.6, de sa seconde signature `novacreneaux-X.Y.Z.zip.mldsa.sig`).
- L'archive contient les dépendances PHP de production et les fichiers compilés. Il n'y a donc rien à compiler, et Composer comme Node.js sont inutiles sur le serveur.
- La signature est vérifiée par l'outil de mise à jour intégré (chapitre [[n exploitation-site]]). Une archive non signée ou modifiée est refusée.
