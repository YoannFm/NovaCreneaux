# Données personnelles

Ce chapitre aide l'établissement, responsable du traitement, à remplir sa fiche du registre des traitements (RGPD) et à répondre aux questions des familles. Il décrit ce que le site enregistre, combien de temps, qui le voit et ce qui sort du serveur. Il ne remplace pas l'avis du délégué à la protection des données de l'établissement.

## Ce que le site enregistre

| Donnée | Pourquoi | Durée |
|---|---|---|
| Compte : nom, adresse e-mail, classe, rôle, mot de passe (empreinte, jamais le mot de passe lui-même) | Se connecter, réserver, recevoir les e-mails | Jusqu'à la suppression du compte |
| Dernière connexion et dernière adresse IP du compte | Sécurité, fiche du compte | Remplacées à chaque connexion |
| Réservations : date, créneau, date de la réservation | Le service lui-même, planning, historique | Jusqu'à la suppression du compte ; les réservations passées restent sinon dans l'historique |
| Avertissements et suspensions : motif, durée, auteur | Règles de l'établissement | Jusqu'à la suppression du compte concerné |
| Notifications du site | Prévenir d'une annulation, d'un changement d'horaire | Jusqu'à leur suppression par la personne, ou celle du compte |
| Choix des e-mails, thème choisi | Préférences de la personne | Jusqu'à la suppression du compte |
| Double authentification : clé de l'application (chiffrée), numéro de téléphone, clés physiques, codes de récupération (empreintes) | Sécurité du compte | Jusqu'à la désactivation de la méthode |
| Journal d'activité : qui, quoi, quand, adresse IP, page appelée, navigateur, valeurs avant et après | Sécurité, traçabilité des actions du personnel, enquête après une attaque | **180 jours**, puis effacé chaque nuit |
| Sessions ouvertes : adresse IP, navigateur | Rester connecté | Fin de la session |
| Jetons d'API | Accès des applications autorisées | Jusqu'à leur expiration ou révocation |
| Historique des envois de webhooks | Suivi technique | **30 jours** |
| Sauvegardes de la base (tout ce qui précède) | Restauration en cas de panne | Selon le réglage des sauvegardes (7 automatiques par défaut) ; les sauvegardes manuelles jusqu'à leur suppression |

Le site ne pose **aucun cookie de mesure d'audience ni de publicité**. Il utilise seulement le cookie de session (rester connecté), le jeton de sécurité des formulaires et, si la case est cochée, le cookie « Se souvenir de moi ». Le thème clair ou sombre est gardé dans le navigateur. Ces cookies sont strictement nécessaires au service et ne demandent pas de consentement.

**Données des extensions.** Une extension n'enregistre que ce dont elle a besoin, dans ses propres tables :

| Extension | Données | Durée |
|---|---|---|
| Présences | Pour chaque réservation pointée : présent, absent ou absent justifié, remarque, qui a pointé | Jusqu'à la suppression du compte ou l'annulation de la réservation |
| Liste d'attente | Inscription sur un créneau complet | Jusqu'à l'obtention de la place, au départ de la liste ou au passage du créneau |
| Agenda | Clé secrète de l'adresse d'agenda | Jusqu'au renouvellement ou à la suppression du compte |
| Rappels | Rappels déjà envoyés (pour ne pas les envoyer deux fois) | 7 jours |
| Statistiques | Annulations **sans nom** (date, ressource, auteur : personne ou établissement) ; destinataires du bilan | Annulations : 365 jours (réglable) ; destinataires : jusqu'à leur retrait |

Toutes effacent les données d'un compte quand il est supprimé.

## Qui voit quoi

- **Chaque personne** voit ses propres réservations, notifications, jetons et réglages, jamais ceux d'un autre compte.
- **Le personnel** ne voit que les sections de ses permissions (chapitre [[n droits-personnel]]), et jamais les comptes des administrateurs ou des autres membres du personnel.
- **Les administrateurs** voient tout, y compris le journal d'activité.
- **Les statistiques** n'affichent aucun nom. La répartition par classe peut être masquée si une classe peut se reconnaître à un petit nombre de réservations.

Une sauvegarde de la base contient toutes ces données : elle se télécharge seulement avec le mot de passe d'un administrateur, et doit être rangée dans un endroit sûr.

## Ce qui sort du serveur

Les pages ne chargent rien depuis un autre serveur (polices, scripts et styles sont livrés avec le site) : l'adresse IP des visiteurs ne part chez aucun tiers. Le site ne transmet de données qu'aux services que l'administrateur a lui-même configurés :

| Service | Ce qui part | Quand |
|---|---|---|
| Serveur d'e-mail (SMTP) | Adresse e-mail et contenu de l'e-mail | Chaque e-mail |
| Fournisseur SMS | Numéro de téléphone et code | Double authentification par SMS |
| Compte de l'établissement (OIDC, CAS) | Rien : le site reçoit l'adresse e-mail de la personne | À la connexion par l'établissement |
| Webhooks | Réservations et comptes, **sans adresse e-mail** ; nom et classe seulement si la case est cochée | À chaque événement choisi |
| GitHub (mises à jour, catalogue des extensions) | Aucune donnée personnelle : le serveur télécharge des fichiers publics | Quand un administrateur vérifie les mises à jour ou ouvre le catalogue |

**Agenda.** Avec l'extension Agenda, l'application d'agenda de la personne (Google Agenda, Outlook, téléphone) lit elle-même son adresse personnelle : les réservations partent alors chez le fournisseur d'agenda choisi par la personne. La page Mon agenda le rappelle.

## Répondre à une demande

**Droit d'accès.** La personne voit elle-même l'essentiel : **Mon profil** (informations, choix, méthodes de double authentification) et **Mes réservations** (tout son historique). Côté administration, la fiche du compte (**Utilisateurs**) montre ses informations, son nombre de réservations et ses sanctions ; l'action groupée **Exporter** produit un fichier CSV (nom, adresse, classe, rôle, état, nombre de réservations, date d'inscription) des comptes cochés ; le journal d'activité, filtré sur son nom, donne ses actions des 90 derniers jours. Il n'y a pas d'export complet de toutes les données d'une personne en un fichier.

**Rectification.** La personne corrige son nom, son adresse ou sa classe dans **Mon profil**, si l'établissement le permet ; sinon, le personnel le fait depuis la fiche du compte.

**Effacement.** **Supprimer** le compte (fiche ou action groupée), ou la personne elle-même depuis **Mon profil > Zone de danger** si l'établissement l'autorise. Sont effacés : le compte, ses réservations, notifications, jetons, méthodes de double authentification, et ses données dans les extensions. Ses réservations à venir sont libérées. Restent : les lignes du journal d'activité qui le citent (effacées au bout de 180 jours) et les sauvegardes déjà faites (effacées à leur tour selon le réglage des sauvegardes).

**Fin d'année scolaire.** Supprimez les comptes des personnes parties (chapitre [[n exploitation-site]], « Fin d'année scolaire ») : le site ne supprime aucun compte tout seul.

## Fiche pour le registre des traitements

À adapter par l'établissement :

| Rubrique | Contenu |
|---|---|
| Finalité | Réservation de places et d'équipements (CDI, salles, matériel) ; suivi de la fréquentation |
| Base légale | Mission d'intérêt public de l'établissement |
| Personnes concernées | Élèves, personnel de l'établissement |
| Données | Identité (nom, classe), adresse e-mail, réservations, sanctions liées au service, journal technique (adresse IP) ; présences si l'extension est active |
| Destinataires | Personnel habilité selon ses permissions ; administrateurs du site |
| Sous-traitants | Hébergeur du site ; fournisseur d'e-mail et, s'ils sont utilisés, de SMS et d'agenda |
| Durées | Compte et réservations : durée de la scolarité ; journal : 180 jours ; sauvegardes : selon le réglage |
| Transferts hors UE | Aucun par le site lui-même ; dépend des fournisseurs d'e-mail, de SMS et d'agenda choisis |
| Sécurité | Mots de passe hachés, double authentification, secrets chiffrés, permissions par rôle, journal des actions, sauvegardes protégées par mot de passe |
