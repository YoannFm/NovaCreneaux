# Guide du personnel

Ce chapitre décrit l'administration, section par section. Un membre du personnel ne voit que les sections de ses permissions (chapitre [[n droits-personnel]]). L'administrateur les voit toutes.

## Entrer dans l'administration

Le lien « Panel administrateur » de l'accueil, ou l'adresse `/admin`, ouvre le tableau de bord. Il affiche des compteurs (comptes, ressources, créneaux, réservations du jour et total) et les dernières réservations. Chaque compteur ne s'affiche qu'avec la permission correspondante : Utilisateurs pour les comptes, Ressources et créneaux pour les ressources et les créneaux, Réservations pour les réservations et la liste des dernières réservations. Les extensions installées peuvent ajouter leurs propres blocs (statistiques, par exemple), eux aussi visibles seulement avec leur permission. Le menu de gauche ne montre que les sections permises. Un compte sans permission est renvoyé vers l'accueil.

[[fig tableau-de-bord]]

## Ressources et créneaux

*Permission : Ressources et créneaux.*

**Créer une ressource.** Dans **Ressources**, choisissez « Nouvelle ressource » et renseignez :

| Champ | Sens |
|---|---|
| Nom | 100 caractères au plus (ex. « CDI - salle de travail »). |
| Description | Texte libre, 500 caractères au plus. |
| Ouverture d'un nouveau jour | Heure à laquelle s'ouvre chaque jour la journée la plus lointaine réservable (chapitre [[n regles]]). |
| Heure fermeture (jour J) | Heure à laquelle les réservations du jour même ferment. |
| Jours fermés | Jours de la semaine sans réservation (ex. samedi, dimanche). |
| Ressource active | Une ressource inactive disparaît de la page de réservation, sans rien annuler. |

Désactiver une ressource, ou cocher un nouveau jour fermé, n'annule aucune réservation : un avertissement indique combien de réservations à venir sont concernées, et les personnes ne sont pas prévenues. Retirez-les depuis le planning si besoin.

**Ajouter des créneaux.** Depuis la ressource, ouvrez ses créneaux et ajoutez-en autant que nécessaire :

| Champ | Sens |
|---|---|
| Nom | 50 caractères au plus (ex. « M1 », « Midi »). |
| Heure début, Heure fin | Heures au format HH:MM ; la fin doit suivre le début. |
| Capacité maximale | Nombre de places, de 1 à 500. |
| Créneau actif | Un créneau inactif n'est plus réservable. Les réservations à venir sont gardées, avec un avertissement qui en donne le nombre. |

**Modifier un créneau.** Un changement d'heure de début ou de fin prévient chaque personne qui a réservé une séance à venir : e-mail « Horaire modifié » et notification sur le site, avec l'ancien et le nouvel horaire. Les autres changements (nom, capacité) ne préviennent personne. Si la nouvelle capacité est inférieure aux réservations déjà faites un jour à venir, rien n'est annulé : un avertissement liste les jours en surnombre, et c'est au personnel de choisir qui retirer.

**Supprimer.** La suppression d'un créneau ou d'une ressource annule les réservations des séances à venir et prévient les personnes concernées. Les séances passées restent dans l'historique (« Mes réservations », planning des jours passés) : le créneau supprimé n'est plus réservable, mais il n'est pas effacé de la base. Désactivez plutôt pour une fermeture temporaire.

## Planning du jour

*Permission : Réservations de tous les comptes.*

**Réservations** affiche le planning d'une date : pour chaque ressource et chaque créneau, la liste des personnes inscrites. Un filtre limite l'affichage à une ressource. Une ressource supprimée n'apparaît que pour les jours où elle a encore des réservations dans l'historique.

[[fig planning]]

> **Exemple.** À 10 h 05, Inès Robert (Tle G2) arrive aux postes informatiques sans réservation. La surveillante ouvre **Réservations**, voit « 3 / 12 » sur le créneau Récréation 10:00-10:15, clique sur le **+** de ce créneau, tape « Robert » et valide. Le créneau a commencé, mais il n'est pas terminé : la réservation est acceptée, Inès reçoit l'e-mail et apparaît dans la liste.

- **Réserver pour une personne** : bouton **Ajouter** (ou **+** sur la ligne d'un créneau), cherchez le compte par son nom, son e-mail ou sa classe, choisissez le créneau, validez. Les limites du rôle et la fenêtre d'ouverture ne s'appliquent pas (chapitre [[n droits-personnel]]). Un compte désactivé ne peut pas recevoir de réservation.
- **Supprimer la réservation** (icône corbeille) : un motif facultatif est transmis à la personne par e-mail et par notification. Une séance terminée ne se supprime plus : elle reste dans l'historique. Un membre du personnel ne voit pas la corbeille sur la réservation d'un administrateur ou d'un autre membre du personnel.
- **Exporter** le planning de la date : en **CSV** (`reservations_AAAA-MM-JJ.csv`, séparateur point-virgule, colonnes Nom, Email, Classe, Ressource, Créneau, Date, Réservé le) ou en **PDF** (`reservations_AAAA-MM-JJ.pdf`), à imprimer pour l'accueil.

  Le bouton **PDF** propose trois mises en page : **Une seule liste** (tous les inscrits, classés par créneau puis par nom), **Un bloc par créneau**, ou **Une page par créneau** : une feuille d'appel par créneau, avec une case de présence à cocher à la main.

## Comptes

*Permission : Utilisateurs (comptes non administrateurs).*

**Utilisateurs** liste les comptes, avec une recherche par nom, e-mail ou classe et un filtre par rôle. Un membre du personnel ne voit dans la liste et dans les exports que les comptes qu'il gère.

**Créer un compte** : nom, e-mail, classe, rôle, mot de passe et état actif. Un compte créé ici a son adresse considérée comme vérifiée. Si le mot de passe est laissé vide, un mot de passe aléatoire est choisi : la personne utilisera « Mot de passe oublié ».

**Fiche d'un compte** : modifier les informations et le rôle ; activer ou désactiver le compte ; marquer l'adresse e-mail comme vérifiée ; désactiver la double authentification de la personne (perte de téléphone) ; donner un avertissement ou suspendre ; supprimer.

- **Désactiver** un compte annule ses réservations à venir et prévient la personne (motif « Votre compte a été désactivé. ») ; ses réservations passées restent dans l'historique. À la connexion, la personne lit « Votre compte est désactivé. »
- **Supprimer** un compte libère aussi ses places à venir (le message en donne le nombre) ; ses jetons d'API sont supprimés avec lui.
- Vous ne pouvez pas désactiver votre propre compte, et le dernier administrateur actif ne peut ni perdre son rôle d'administrateur, ni être désactivé.
- La classe fait 100 caractères au plus.

**Importer des comptes** (bouton **Import CSV**). Le fichier a quatre colonnes, dans cet ordre : nom, prénom, classe, e-mail. Une première ligne commençant par « nom » est ignorée.

```
nom,prenom,classe,email
Martin,Léa,2nde B,lea.martin@lycee.fr
Durand,Hugo,1re A,hugo.durand@lycee.fr
```

- Le fichier fait 2 Mo au plus. Le séparateur peut être la virgule, le point-virgule (Excel en français) ou la tabulation, et l'encodage UTF-8 (avec ou sans BOM) ou Windows-1252 : un fichier enregistré depuis Excel garde ses accents. Les lignes vides ne comptent pas.
- Une ligne sans adresse, avec une adresse invalide ou déjà utilisée est ignorée. Le bilan affiche le nombre de comptes créés et ignorés, et cite les premières lignes ignorées avec leur motif (« ligne 4 : adresse déjà utilisée (...) ») ; la liste complète est dans le journal d'activité.
- Une classe de plus de 100 caractères est raccourcie.
- L'import est tout ou rien : si une erreur survient au milieu du fichier, aucun compte n'est créé.
- Les comptes importés reçoivent le rôle par défaut des utilisateurs et un mot de passe aléatoire. Envoyez-leur ensuite un lien de réinitialisation avec l'action groupée ci-dessous.

**Actions groupées.** Cochez des comptes dans la liste (500 au plus) puis choisissez :

| Action | Effet |
|---|---|
| `activate` | Active les comptes. |
| `deactivate` | Désactive les comptes : ils ne peuvent plus se connecter, et leurs réservations à venir sont annulées (les personnes sont prévenues). |
| `reset_password` | Envoie à chacun un lien de réinitialisation du mot de passe (comptes actifs seulement). Les e-mails partent après l'affichage de la page ; le bilan (envoyés, échecs) est inscrit dans le journal d'activité. |
| `export` | Télécharge les comptes sélectionnés en CSV. |
| `delete` | Supprime les comptes. |

Votre propre compte n'est jamais touché par une action groupée.

**Exporter tous les comptes** (bouton **Exporter ZIP**) : archive ZIP contenant `utilisateurs.csv` (Nom, Email, Classe, Rôle, Actif, Réservations, Inscrit le).

**Limite du personnel.** Un membre du personnel ne gère que les comptes ordinaires : il ne peut ni modifier, ni sanctionner, ni supprimer un administrateur ou un autre membre du personnel, ni attribuer un rôle qui donne accès à l'administration. Ces comptes n'apparaissent pas dans sa liste, ses exports ni ses destinataires de notifications.

## Avertissements et suspensions

*Permission : Sanctions.*

Depuis la liste des comptes ou une fiche, deux sanctions sont possibles :

- **Avertissement** : remarque consignée avec sa raison. Elle n'empêche pas de réserver.
- **Suspension** : interdit de réserver jusqu'à une date ou définitivement. Elle demande une raison (1000 caractères au plus) et une gravité :

[[sanctions]]

Un compte ne peut avoir qu'une suspension en cours. La raison est montrée à la personne quand elle tente de réserver. Personne ne peut se sanctionner soi-même.

> **Exemple.** Un élève réserve tous les jours sans venir. Premier temps : **avertissement**, raison « Absences répétées sans annulation ». Deuxième temps : **suspension** jusqu'au vendredi suivant, gravité « Moyenne ». Quand il tente de réserver, il lit le motif et la date de fin, suivis de « Pour toute question, contactez ... » (réglage « Qui contacter »).

La page **Sanctions** liste l'historique : qui, quand, par qui, pourquoi. Lever une suspension ou retirer un avertissement se fait depuis cette liste. Une sanction reste en place même si le compte du membre du personnel qui l'a donnée est supprimé.

## Notifications

*Permission : Notifications aux utilisateurs.*

**Envoyer une notification** : titre, contenu (5000 caractères au plus), niveau (info, succès, attention, danger) et destinataires : tous les comptes, certains comptes ou tous les comptes de certains rôles. Pour un membre du personnel, « tous les comptes » veut dire tous les comptes qu'il gère. La notification s'affiche sous la cloche de chaque destinataire.

## Pages du site

*Permission : Pages du site.*

Une page est un contenu libre (règlement intérieur, horaires, aide), publié à l'adresse `/p/<adresse>`.

| Champ | Sens |
|---|---|
| Titre, description | Titre affiché (200 caractères au plus) et résumé (500 caractères au plus). |
| Adresse (slug) | Partie finale de l'adresse, transformée en minuscules et tirets avant l'enregistrement (« Règlement intérieur » devient `reglement-interieur`). Elle doit contenir au moins une lettre ou un chiffre et être unique : « Règlement » et « reglement » sont la même adresse. |
| Contenu | Éditeur de texte. Le HTML est nettoyé : les scripts et attributs dangereux sont retirés. |
| Publiée | Une page non publiée répond « introuvable ». |
| Accès restreint | Réserve la page aux comptes connectés et, si des rôles sont cochés, à ces rôles seulement. Le personnel qui a la permission Pages et les administrateurs la voient toujours. |

## Barre de navigation

*Permission : Barre de navigation du site.*

Chaque lien a un libellé, un type, une icône (nom Bootstrap Icons, ex. `bi-house`), une cible (même onglet ou nouvel onglet), un état actif, et peut être réservé à l'administration. L'ordre se change par glisser-déposer. Les modifications de la barre et des couleurs sont inscrites au journal d'activité.

[[nav_types]]

## Apparence

*Permission : Apparence (couleurs).*

**Paramètres > Apparence** règle les couleurs du site, pour le thème sombre et pour le thème clair. Les couleurs sont au format `#RRGGBB`.

[[theme]]

Chaque personne peut en plus choisir sa propre couleur principale dans son profil.

## Journal d'activité

*Permission : Journal d'activité (lecture).*

**Activité** (menu Système) enregistre les actions importantes : connexions et déconnexions, créations, modifications et suppressions (ressources, créneaux, comptes, rôles, réglages, barre de navigation, couleurs), réservations, sanctions, exports, modèles des e-mails, PDF et pages modifiés ou remis à l'origine, réglages des extensions, changements de sécurité d'un compte (mot de passe, adresse e-mail, méthodes de double authentification), appels d'API refusés, webhooks abandonnés, mises à jour, sauvegardes, purges du journal.

Chaque ligne indique qui, quand, depuis quelle adresse IP, et pour une modification les valeurs **avant et après**. Le détail (l'œil) donne aussi la page appelée et le navigateur utilisé. Les réglages secrets n'apparaissent jamais en clair : seul le fait qu'ils ont changé est noté.

Les connexions refusées (avec l'adresse e-mail saisie), les blocages après trop d'essais et les pages refusées faute de droit (une fois par personne et par page toutes les 10 minutes) sont aussi inscrits : en cas d'attaque, ils montrent par où la personne est passée. Le nom d'une personne ouvre sa fiche si vous pouvez gérer son compte ; une adresse IP n'affiche que les lignes de cette adresse.

Filtres : nom de la personne, adresse IP, période (du ... au ...), type d'action. 50 lignes par page. Un filtre invalide dans l'adresse (date mal écrite, par exemple) est ignoré : la page s'affiche avec l'avertissement « Un filtre de l'adresse n'est pas valide : il a été ignoré. » Il en va de même pour les filtres de la liste des comptes et du planning.

[[fig journal]]

Les lignes de plus de **180 jours** sont supprimées chaque jour par la tâche planifiée. L'administrateur peut aussi lancer cette purge depuis la page.

## Sections ajoutées par les extensions

Les extensions installées par l'administrateur (chapitre [[n extensions]]) peuvent ajouter une section au menu. Elle n'apparaît qu'avec sa permission, donnée par l'administrateur dans le rôle, comme celles du site.

**Appel** (extension Présences, permission « Faire l'appel et voir les absences »).

1. Choisissez le jour (aujourd'hui par défaut) : les créneaux de ce jour s'affichent avec leurs inscrits.
2. Pour chaque inscrit, cochez **présent**, **absent** ou **absent justifié**, et ajoutez une remarque si besoin (motif d'une absence, retard). **Enregistrer l'appel** ; une ligne laissée « Non pointé » est effacée, remarque comprise.
3. Sous l'appel, le **bilan des absences** de la période (30 jours par défaut) donne, pour chaque personne, ses séances pointées, ses absences et celles qui sont justifiées.
4. **Exporter** le jour ou une période : PDF (une seule liste, un bloc par créneau, une page par créneau ou un jour par page), CSV pour un tableur, ou JSON.

[[fig appel]]

Si l'administrateur l'a activée, une sanction (avertissement ou suspension des réservations) est donnée automatiquement après un nombre d'absences non justifiées sur la période ; elle apparaît dans **Sanctions** comme les autres.

**Statistiques** (extension Statistiques, permission « Voir les statistiques »). Fréquentation de la période choisie par ressource, jour, heure et classe, jour le plus chargé et annulations, sans aucun nom. **Export CSV** pour retravailler les chiffres. La permission « Recevoir le bilan par e-mail » propose en plus le bilan périodique dans **Mon profil > E-mails**.

**Écran d'affichage** (extension Écran d'affichage, permission « Gérer l'écran d'affichage »). La page donne l'adresse de l'écran, à ouvrir en plein écran sur la télévision ou la borne de l'entrée : places libres de chaque créneau du jour, heure, texte défilant. L'écran se met à jour seul. L'adresse ne demande pas de connexion : elle contient une clé secrète, et **Renouveler** coupe l'ancienne adresse si elle a circulé.

> **Exemple.** À 14 h, la surveillante ouvre **Appel**, choisit le créneau « 14:00 - 15:00 » de la salle de lecture, coche présents et absents, puis enregistre. En fin de mois, elle exporte le PDF « Un jour par page » du mois pour le classer.
