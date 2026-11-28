# Guide des documentalistes

Ce chapitre décrit le travail courant dans l'administration : planning du jour, comptes des élèves, sanctions, communication et journal d'activité. La configuration du CDI est au chapitre [[n configurer-cdi]].

## Planning du jour

**Réservations** affiche le planning d'une date : pour chaque créneau du CDI, la liste des élèves inscrits.

[[fig rascol-planning]]

- **Réserver pour un élève** : bouton **Ajouter** (ou **+** sur la ligne d'un créneau), cherchez le compte par son nom, son e-mail ou sa classe, choisissez le créneau, validez. L'élève reçoit l'e-mail de confirmation.
- **Supprimer la réservation** (icône corbeille) : un motif facultatif (« Absent », « CDI fermé pour réunion ») est transmis à l'élève par e-mail et par notification. Aucun délai ne s'applique, mais une séance terminée ne se supprime plus : elle reste dans l'historique.
- **Exporter** le planning de la date : en **CSV** (`reservations_AAAA-MM-JJ.csv`, séparateur point-virgule, colonnes Nom, Email, Classe, Ressource, Créneau, Date, Réservé le) ou en **PDF** (`reservations_AAAA-MM-JJ.pdf`), à imprimer pour l'accueil du CDI.

  Le bouton **PDF** propose trois mises en page : **Une seule liste** (tous les inscrits, classés par créneau puis par nom), **Un bloc par créneau**, ou **Une page par créneau** : une feuille d'appel par créneau, avec une case de présence à cocher à la main.

**Ce qui s'applique quand un documentaliste réserve pour un élève.** Seuls ces contrôles restent :

- créneau et CDI actifs ;
- date non passée ;
- pour le jour même, créneau non terminé (il peut avoir commencé) ;
- l'élève n'est pas déjà inscrit sur ce créneau ;
- une place libre ;
- un compte actif (pas de réservation pour un compte désactivé).

Les horaires d'ouverture (17 h la veille, 11 h 30 le jour même), les jours fermés, les limites du rôle de l'élève et sa suspension **ne s'appliquent pas**. Un documentaliste peut donc inscrire un élève à 12 h 30 pour le créneau de 12 h 50, ou un mercredi si besoin.

> **Exemple.** Jeudi à 12 h 05, Hugo Durand (1re 5) arrive au CDI sans réservation ; il est trop tard pour qu'il réserve lui-même (après 11 h 30). Le documentaliste ouvre **Réservations**, vérifie que le créneau « 11h55 - 12h50 » affiche « 7 / 40 », clique sur le **+** de ce créneau, tape « Durand », choisit Hugo et valide. Le créneau a commencé mais n'est pas terminé : la réservation est acceptée. Hugo reçoit l'e-mail de confirmation.

## Comptes des élèves

**Utilisateurs** liste les comptes, avec une recherche par nom, e-mail ou classe et un filtre par rôle. L'inscription libre étant désactivée au lycée, c'est ici que se créent tous les comptes, avec l'adresse de l'élève au format `prenom.nom@e.rascol.net`. En début d'année, la méthode la plus rapide est l'import CSV ci-dessous.

**Créer un compte** : nom, e-mail, classe, rôle, mot de passe et état actif. Un compte créé ici a son adresse considérée comme vérifiée. Si le mot de passe est laissé vide, un mot de passe aléatoire est choisi : la personne utilisera « Mot de passe oublié ».

**Fiche d'un compte** : modifier les informations et le rôle ; activer ou désactiver le compte ; marquer l'adresse e-mail comme vérifiée ; désactiver la double authentification de la personne (perte de téléphone) ; donner un avertissement ou suspendre ; supprimer.

- **Désactiver** un compte annule ses réservations à venir et prévient l'élève ; ses réservations passées restent dans l'historique. À la connexion, l'élève lit « Votre compte est désactivé. »
- **Supprimer** un compte libère aussi ses places à venir (le message en donne le nombre).
- Vous ne pouvez pas désactiver votre propre compte, et le dernier administrateur actif ne peut ni perdre son rôle, ni être désactivé.
- La classe fait 100 caractères au plus.

**Importer des comptes** (bouton **Import CSV**). Le fichier a quatre colonnes, dans cet ordre : nom, prénom, classe, e-mail. Une première ligne commençant par « nom » est ignorée.

```
nom,prenom,classe,email
Martin,Léa,2nde 3,lea.martin@e.rascol.net
Durand,Hugo,1re 5,hugo.durand@e.rascol.net
```

- Le fichier fait 2 Mo au plus. Un fichier enregistré depuis Excel convient : séparateur virgule, point-virgule ou tabulation, encodage UTF-8 ou Windows-1252 (les accents sont gardés). Les lignes vides ne comptent pas.
- Une ligne sans adresse, avec une adresse invalide ou déjà utilisée est ignorée. Le bilan affiche le nombre de comptes créés et ignorés, et cite les premières lignes ignorées avec leur motif ; la liste complète est dans le journal d'activité.
- Une classe de plus de 100 caractères est raccourcie.
- L'import est tout ou rien : si une erreur survient au milieu du fichier, aucun compte n'est créé.
- Les comptes importés reçoivent le rôle par défaut des utilisateurs et un mot de passe aléatoire. Envoyez-leur ensuite un lien de réinitialisation avec l'action groupée ci-dessous.

**Actions groupées.** Cochez des comptes dans la liste (500 au plus) puis choisissez :

| Action | Effet |
|---|---|
| `activate` | Active les comptes. |
| `deactivate` | Désactive les comptes : ils ne peuvent plus se connecter, et leurs réservations à venir sont annulées (les élèves sont prévenus). |
| `reset_password` | Envoie à chacun un lien de réinitialisation du mot de passe (comptes actifs seulement). Les e-mails partent après l'affichage de la page ; le bilan est inscrit dans le journal d'activité. |
| `export` | Télécharge les comptes sélectionnés en CSV. |
| `delete` | Supprime les comptes. |

Votre propre compte n'est jamais touché par une action groupée.

**Exporter tous les comptes** (bouton **Exporter ZIP**) : archive ZIP contenant `utilisateurs.csv` (Nom, Email, Classe, Rôle, Actif, Réservations, Inscrit le).

## Avertissements et suspensions

Depuis la liste des comptes ou une fiche, deux sanctions sont possibles :

- **Avertissement** : remarque consignée avec sa raison. Elle n'empêche pas de réserver.
- **Suspension** : interdit de réserver jusqu'à une date ou définitivement. Elle demande une raison (1000 caractères au plus) et une gravité :

[[sanctions]]

Un compte ne peut avoir qu'une suspension en cours. La raison est montrée à la personne quand elle tente de réserver. Personne ne peut se sanctionner soi-même.

> **Exemple.** Un élève a été absent sans prévenir à trois réservations en deux semaines. Le documentaliste lui donne d'abord un **avertissement** (raison : « 3 absences sans annulation »). À la récidive, il le **suspend** jusqu'au vendredi suivant, gravité « Moyenne ». Quand l'élève tente de réserver, il lit : « Votre accès aux réservations est suspendu jusqu'au ... Motif : 3 absences sans annulation. Pour toute question, contactez les documentalistes du CDI. »

La page **Sanctions** liste l'historique : qui, quand, par qui, pourquoi. Lever une suspension ou retirer un avertissement se fait depuis cette liste. Une sanction reste en place même si le compte de la personne qui l'a donnée est supprimé.

## Notifications

**Envoyer une notification** : titre, contenu (5000 caractères au plus), niveau (info, succès, attention, danger) et destinataires : tous les comptes, certains comptes ou tous les comptes de certains rôles. La notification s'affiche sous la cloche de chaque destinataire.

## Pages du site

Une page est un contenu libre, publié à l'adresse `/p/<adresse>` : règlement du CDI, horaires, aide à la réservation.

| Champ | Sens |
|---|---|
| Titre, description | Titre affiché (200 caractères au plus) et résumé (500 caractères au plus). |
| Adresse (slug) | Partie finale de l'adresse, transformée en minuscules et tirets avant l'enregistrement (« Règlement du CDI » devient `reglement-du-cdi`). Elle doit contenir une lettre ou un chiffre et être unique. |
| Contenu | Éditeur de texte. Le HTML est nettoyé : les scripts et attributs dangereux sont retirés. |
| Publiée | Une page non publiée répond « introuvable ». |
| Accès restreint | Réserve la page aux comptes connectés et, si des rôles sont cochés, à ces rôles seulement. Les documentalistes la voient toujours. |

## Barre de navigation

Chaque lien a un libellé, un type, une icône (nom Bootstrap Icons, ex. `bi-house`), une cible (même onglet ou nouvel onglet), un état actif, et peut être réservé à l'administration. L'ordre se change par glisser-déposer. Les modifications de la barre et des couleurs sont inscrites au journal d'activité.

[[nav_types]]

## Apparence

**Paramètres > Apparence** règle les couleurs du site, pour le thème sombre et pour le thème clair. Les couleurs sont au format `#RRGGBB`.

[[theme]]

Chaque personne peut en plus choisir sa propre couleur principale dans son profil.

## Journal d'activité

**Activité** (menu Système) enregistre les actions importantes : connexions et déconnexions, créations, modifications et suppressions (ressources, créneaux, comptes, rôles, réglages, barre de navigation, couleurs), réservations, sanctions, exports, changements de sécurité d'un compte (mot de passe, adresse e-mail, double authentification), appels d'API refusés, webhooks abandonnés, mises à jour, sauvegardes, purges du journal.

Chaque ligne indique qui, quand, depuis quelle adresse IP, et pour une modification les valeurs **avant et après**. Les réglages secrets n'apparaissent jamais en clair : seul le fait qu'ils ont changé est noté.

Filtres : nom de la personne, période (du ... au ...), type d'action. 50 lignes par page. Un filtre invalide dans l'adresse est ignoré, avec l'avertissement « Un filtre de l'adresse n'est pas valide : il a été ignoré. »

[[fig rascol-journal]]

Les lignes de plus de **90 jours** sont supprimées chaque jour par la tâche planifiée. L'administrateur peut aussi lancer cette purge depuis la page.
