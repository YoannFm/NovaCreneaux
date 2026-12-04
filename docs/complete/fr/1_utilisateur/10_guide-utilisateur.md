# Guide de l'utilisateur

Ce chapitre s'adresse aux personnes qui réservent. Les noms des menus et la présentation des pages sont ceux de la configuration d'origine : l'établissement peut les avoir renommés, et peut avoir réorganisé les pages (textes, images, couleurs, ordre des parties). Les boutons et les règles restent les mêmes.

## Se connecter

Ouvrez l'adresse du site et saisissez votre adresse e-mail et votre mot de passe. La case « Se souvenir de moi » garde la session ouverte sur cet appareil.

- L'adresse e-mail ne tient pas compte des majuscules : `Lea.Martin@...` et `lea.martin@...` désignent le même compte.
- Après **5 essais** de connexion manqués pour une même adresse, le formulaire bloque les tentatives pendant un court moment. La limite porte sur chaque adresse : une classe entière qui se connecte en même temps depuis le réseau de l'établissement n'est pas bloquée.
- Un compte désactivé par l'administration ne peut plus se connecter : le site affiche « Votre compte est désactivé. »
- Si l'établissement l'a activé, un bouton « Se connecter avec le compte de l'établissement » permet d'entrer avec le compte de l'ENT ou de la messagerie de l'établissement, sans mot de passe propre au site.

[[fig connexion]]

## Créer un compte

Le lien « Créer un compte » n'apparaît que si l'établissement a ouvert l'inscription. Sinon, votre compte est créé par le personnel.

Le formulaire demande le nom complet, l'adresse e-mail, la classe (100 caractères au plus) et un mot de passe (8 caractères au moins par défaut, selon le réglage du site). L'établissement peut aussi :

- limiter l'inscription à certains domaines d'adresse (ex. seulement les adresses `@lycee.fr`) ;
- demander d'accepter des conditions d'utilisation ;
- exiger la vérification de l'adresse e-mail. Un lien vous est alors envoyé, et le site reste inaccessible tant que vous ne l'avez pas ouvert.

## Mot de passe oublié

Sur la page de connexion, « Mot de passe oublié ? » envoie un lien de réinitialisation à votre adresse. Le lien est valable **60 minutes**. Le formulaire limite le nombre de demandes pour éviter les abus.

Si votre compte a été créé par un import, vous n'avez pas de mot de passe connu : utilisez ce lien pour en choisir un.

## La page d'accueil

Après connexion, l'accueil affiche :

- le nombre de créneaux encore libres aujourd'hui ;
- vos prochaines réservations ;
- des raccourcis vers « Réserver un créneau », « Mes réservations » et « Mon profil » ;
- un raccourci vers l'administration, si votre rôle y donne accès.

Un message de l'établissement peut s'afficher en haut de la page de réservation.

## Réserver un créneau

1. Ouvrez **Réserver**.
2. Choisissez la date : aujourd'hui, demain, puis les jours suivants jusqu'à la limite de votre rôle.
3. Pour chaque ressource ouverte ce jour-là, les créneaux s'affichent avec le nombre de places restantes.
4. Cliquez sur le bouton **Réserver** du créneau voulu. Le message « Réservation confirmée ! » s'affiche et un e-mail de confirmation vous est envoyé.

[[fig reservation]]

> **Exemple : Léa Martin veut travailler en salle de lecture aujourd'hui de 10 h à 11 h.**
>
> 1. Elle ouvre **Réserver** ; la carte **25 Aujourd'hui** est sélectionnée.
> 2. Dans « Salle de lecture », le créneau « Matin 2 » (10:00-11:00) affiche « 21 libres / 24 ».
> 3. Elle clique sur **Réserver** : « Réservation confirmée ! » s'affiche et l'e-mail de confirmation arrive.
> 4. Elle ne peut finalement pas venir : dans **Mes réservations**, elle annule avant l'heure limite indiquée sur la ligne. La place repasse à « 22 libres ».

Quand un créneau n'est pas réservable, son bouton le dit déjà (« Complet », « Réservé », « Limite atteinte », « Suspendu »...) et le survol du créneau donne la raison complète. Si la réservation est refusée au moment du clic, un message en donne la raison. Le chapitre [[n regles]] détaille chaque cas.

**Quand une journée s'ouvre-t-elle ?** Chaque ressource a une heure d'ouverture des réservations. Le jour le plus lointain que vous pouvez réserver s'ouvre à cette heure-là. Exemple : avec une limite d'un jour à l'avance et une ouverture à 17:00, les réservations pour demain ouvrent aujourd'hui à 17:00. Avant cette heure, le site affiche « Ouverture des réservations aujourd'hui à 17:00. »

## Mes réservations

**Mes réservations** liste toutes vos réservations, des plus récentes aux plus anciennes : date, ressource, créneau, date de la réservation. Une séance commencée mais pas terminée est marquée « En cours », une séance terminée « Passée » : toutes deux restent dans la liste, même si le créneau a été supprimé depuis.

Pour annuler, utilisez le bouton de la ligne. L'annulation est possible :

- avant le début du créneau ;
- et, si votre rôle a un délai d'annulation, jusqu'à ce délai avant le début. Exemple : avec 60 minutes, un créneau de 10:00 s'annule jusqu'à 9:00. L'heure limite est indiquée sur la ligne.

Une annulation envoie un e-mail. Si le personnel annule une de vos réservations, vous recevez aussi une notification sur le site, avec le motif s'il en a donné un. Il en va de même si un créneau que vous avez réservé est supprimé, et si son horaire change : l'e-mail et la notification « Horaire modifié » donnent l'ancien et le nouvel horaire.

## Notifications

La cloche de l'en-tête signale les notifications non lues : messages du personnel, réservations annulées par l'administration, horaires modifiés. La page **Notifications** permet de les marquer comme lues, une par une ou toutes à la fois, et de les supprimer.

## Mon profil

**Mon profil** regroupe :

- **Informations personnelles** : nom complet, adresse e-mail et classe. L'établissement peut verrouiller chacun de ces champs : un champ verrouillé reste affiché mais ne se modifie pas. Pour changer d'adresse e-mail, le mot de passe actuel est demandé ; l'ancienne adresse reçoit un e-mail qui signale le changement, et le changement est inscrit au journal d'activité.
- **E-mails** : choisissez les e-mails que vous recevez. Quatre sont facultatifs : confirmation de vos réservations, confirmation de vos annulations, annulation par l'établissement (réservation retirée par le personnel, créneau supprimé, compte désactivé) et changement d'horaire. Les fonctions ajoutées par l'établissement peuvent en ajouter d'autres (rappel avant chaque séance, place libérée en liste d'attente). Tant que vous n'avez pas enregistré vos choix, l'établissement décide lesquels partent ; dès que vous les enregistrez, ce sont les vôtres qui comptent. La notification de la cloche reste toujours affichée, et les e-mails de sécurité (mot de passe, code de vérification, changement d'adresse) partent toujours.
- **Mot de passe** : saisissez le mot de passe actuel, puis le nouveau deux fois. Après un changement de mot de passe, les autres sessions ouvertes sont fermées.
- **Préférences de thème** : clair, sombre ou celui de l'appareil, et une couleur principale personnelle si vous le souhaitez. Le bouton soleil ou lune de l'en-tête change aussi le thème.
- **Double authentification** : voir plus bas.
- **Jetons d'API** : seulement si votre rôle a accès à l'API (chapitre [[n integrations]]).
- **Zone de danger** : suppression du compte, si l'établissement l'autorise. Votre mot de passe est demandé, et la suppression est définitive. Vos réservations à venir sont libérées (le message en donne le nombre) et vos jetons d'API supprimés. Un e-mail la confirme. Un administrateur ne peut pas supprimer son propre compte.

[[fig profil-emails]]

## Fonctions ajoutées par l'établissement

L'établissement peut installer des extensions. Celles qui vous concernent ajoutent un lien dans le menu de votre compte (à côté de « Mon profil ») ou un e-mail dans **Mon profil > E-mails**. Si un de ces liens n'apparaît pas, l'extension n'est pas installée sur votre site.

- **Liste d'attente** : la page montre les créneaux complets des jours que vous pouvez réserver. Inscrivez-vous sur l'un d'eux : quand une place se libère, elle est réservée pour la première personne inscrite (ou celle-ci est prévenue par e-mail, selon le choix de l'établissement). Une réservation faite ainsi suit les règles habituelles (limites de votre rôle, suspension). Le nombre de créneaux sur lesquels attendre en même temps est limité ; vous pouvez quitter une liste à tout moment.

[[fig liste-attente]]
- **Mon agenda** : la page donne une adresse personnelle à ajouter dans l'agenda de votre téléphone, Google Agenda ou Outlook (« s'abonner à un agenda par son adresse »). Vos réservations y apparaissent, et disparaissent quand vous les annulez, à la mise à jour suivante de l'agenda. Cette adresse vaut un accès à votre planning : ne la donnez pas. Si elle a circulé, **Renouveler l'adresse** coupe l'ancienne ; il faut alors ajouter la nouvelle dans l'agenda.
- **Rappels** : un e-mail vous rappelle chaque séance réservée, la veille ou le jour même, avec l'heure limite pour annuler. Vous pouvez le refuser dans **Mon profil > E-mails**.

> **Exemple.** Le créneau de 13 h du CDI est complet. Léa ouvre **Liste d'attente** et s'inscrit sur ce créneau. À 11 h, un élève annule : la place est aussitôt réservée pour Léa, qui reçoit la confirmation de réservation habituelle et une notification « Place obtenue grâce à la liste d'attente ».

## Double authentification

La double authentification ajoute une vérification après le mot de passe. Même si quelqu'un connaît votre mot de passe, il ne peut pas se connecter sans ce second élément. Elle est facultative, sauf pour les administrateurs si le site l'impose.

Quatre méthodes peuvent être activées dans **Mon profil**, seules ou ensemble :

| Méthode | Fonctionnement |
|---|---|
| Application d'authentification | Une application (Google Authenticator, Aegis, Authy...) affiche un code à [[mfa digits]] chiffres qui change toutes les [[mfa period]] secondes. Pour l'activer, scannez le QR code puis saisissez un code. |
| Code par e-mail | Un code est envoyé à votre adresse. Il est valable [[mfa otp_minutes]] minutes, et un nouvel envoi est possible au bout de [[mfa resend]] secondes. |
| Code par SMS | Un code est envoyé à votre téléphone. Cette méthode n'est proposée que si l'établissement a configuré un fournisseur SMS. |
| Clé physique | Clé de sécurité (YubiKey...) ou capteur de l'appareil (Touch ID, Windows Hello, Face ID). Demande un navigateur compatible. |

Ajouter une méthode (application, téléphone ou clé) demande de confirmer votre mot de passe. Une application d'authentification déjà active ne se remplace pas directement : désactivez-la d'abord, puis activez la nouvelle.

À la connexion, après le mot de passe, choisissez la méthode et saisissez le code (ou touchez la clé). Après **[[mfa max]] codes faux**, il faut attendre [[mfa decay]] minutes avant de réessayer. Un code de l'application ne sert qu'une fois : le même code, même encore affiché, est refusé à la connexion suivante.

**Codes de récupération.** À l'activation de l'application d'authentification, le site affiche [[mfa recovery]] codes de récupération. Chacun sert une seule fois, si vous n'avez plus accès à votre téléphone : un code déjà utilisé, ou qui appartient à une ancienne liste, est refusé. Notez-les ou imprimez-les : ils ne seront plus affichés. Le profil permet d'en produire de nouveaux, ce qui annule les anciens.

**Perte de tous les moyens.** Sans téléphone, sans clé et sans code de récupération, demandez à un administrateur ou au personnel chargé des comptes : il peut désactiver votre double authentification depuis votre fiche.
