# Les extensions du catalogue

Ce chapitre décrit en détail chaque extension du catalogue officiel : à quoi elle sert, comment la mettre en place, chacun de ses réglages, ce qu'elle ajoute pour les élèves et pour le personnel, et les données qu'elle garde. L'installation, l'activation et la mise à jour sont communes à toutes (chapitre [[n extensions]]).

**Ce qui est commun à toutes.**

- Les réglages sont dans **Extensions > Réglages** (administrateurs, extension active). Un champ vide reprend la valeur par défaut, et chaque modification est inscrite au journal d'activité.
- Les permissions d'une extension apparaissent dans **Rôles**, sous son nom. Le personnel ne voit sa page qu'avec la permission ; les administrateurs la voient toujours.
- Ses e-mails sont facultatifs : chacun les accepte ou les refuse dans **Mon profil > E-mails**, et l'administrateur choisit s'ils partent par défaut dans **Paramètres > E-mail**.
- Ses e-mails, PDF et pages se personnalisent dans **Paramètres > E-mails, PDF et pages**, rangés sous le nom de l'extension, comme ceux du site.
- Les tâches automatiques (rappels, bilans, nettoyages) demandent la **tâche cron** du serveur (chapitre [[n installation]]).
- Désactiver une extension garde ses données et ses réglages ; la supprimer garde ses tables.

| Extension | Version minimale du site | Permissions | Page | E-mails, PDF, pages |
|---|---|---|---|---|
| Rappels | 1.9.0 | aucune | aucune | E-mail « Rappel de réservation » |
| Liste d'attente | 1.9.0 | aucune | « Liste d'attente » (menu du compte) | E-mail « Place libérée » |
| Agenda | 1.8.0 | aucune | « Mon agenda » (menu du compte) | aucun |
| Présences | 1.9.0 | Faire l'appel et voir les absences | « Appel » (administration) | 4 PDF de l'appel |
| Statistiques | 1.9.0 | Voir les statistiques ; Recevoir le bilan par e-mail | « Statistiques » (administration) | E-mail « Bilan des statistiques » |
| Écran d'affichage | 1.9.2 | Gérer l'écran d'affichage | « Écran d'affichage » (administration) | Page de l'écran |

## Rappels

*Pour : chaque compte. Objectif : moins de places réservées puis oubliées.*

Un e-mail rappelle chaque séance réservée, avec la ressource, le créneau, l'horaire et **l'heure limite pour annuler** : la personne qui ne viendra pas libère sa place à temps.

**Mise en place.** Activez l'extension, puis choisissez le moment de l'envoi. Rien d'autre : chaque compte reçoit le rappel tant qu'il ne l'a pas refusé.

| Réglage | Défaut | Rôle |
|---|---|---|
| Envoyer le rappel | La veille de la séance | Ou « Le jour de la séance ». |
| Heure d'envoi | 18 | Heure à partir de laquelle les rappels partent (vérifié chaque heure par le planificateur). Pour un rappel le jour même, choisissez une heure matinale (7 h). |

**Ce que voit l'élève.** L'e-mail « Rappel de réservation » (personnalisable, variables : nom, ressource, créneau, date, horaire, « aujourd'hui » ou « demain », heure limite pour annuler, liens vers Mes réservations et Mon profil). Il le refuse dans **Mon profil > E-mails** (« Rappel de mes réservations »).

**Bon à savoir.** Le planificateur vérifie chaque heure, de l'heure d'envoi jusqu'à minuit : une réservation faite après l'heure d'envoi reçoit son rappel au passage suivant. Avec « La veille », une réservation faite le jour même pour le jour même n'a pas de rappel ; avec « Le jour de la séance », une séance déjà commencée non plus. Une séance annulée, ou un compte désactivé, n'a pas de rappel. Chaque rappel part une seule fois.

**Données.** La liste des rappels déjà envoyés, gardée 7 jours pour ne jamais envoyer deux fois le même.

## Liste d'attente

*Pour : chaque compte. Objectif : ne plus perdre une place libérée au dernier moment.*

**Mise en place.** Activez l'extension et choisissez ce qui se passe quand une place se libère. Le lien **Liste d'attente** apparaît dans le menu du compte de chacun.

| Réglage | Défaut | Rôle |
|---|---|---|
| Quand une place se libère | La réserver pour la première personne de la liste | Ou « Prévenir la première personne de la liste par e-mail ». La réservation suit les règles habituelles (limites du rôle, suspension) : une personne qui ne peut plus réserver est passée. |
| Inscriptions en attente par personne | 3 | Nombre de créneaux sur lesquels une personne peut attendre en même temps. |

**Ce que voit l'élève.** La page **Liste d'attente** a deux parties :

- **Mes inscriptions** : les créneaux où il attend, avec un bouton pour quitter la liste ;
- **Créneaux complets** : les créneaux complets des jours qu'il peut réserver, avec un bouton pour s'inscrire.

L'ordre est celui des inscriptions.

**Quand une place se libère** (annulation par l'élève, réservation retirée par le personnel) :

- en mode **« réserver »**, l'extension réserve la place pour la première personne qui peut l'avoir. Elle reçoit la confirmation de réservation habituelle et une notification « Place obtenue grâce à la liste d'attente ». Son inscription en attente disparaît ;
- en mode **« prévenir »**, la première personne reçoit l'e-mail « Place libérée » (personnalisable) avec le lien pour réserver. La place reste libre pour tous : premier arrivé, premier servi.

Une personne qui réserve elle-même le créneau sort de la liste. Un créneau supprimé ou désactivé ne donne aucune place.

**Données.** Les inscriptions en attente, effacées dès qu'elles ne servent plus (place obtenue, liste quittée, créneau passé) et avec le compte.

> **Exemple.** Le créneau de 12 h du CDI est complet ce jeudi. Trois élèves s'inscrivent en attente. À 10 h, un élève annule : la place est réservée pour le premier inscrit, qui reçoit la confirmation. Les deux autres restent en attente pour une prochaine annulation.

## Agenda

*Pour : chaque compte. Objectif : retrouver ses réservations dans l'agenda de son téléphone.*

**Mise en place.** Activez l'extension. Le lien **Mon agenda** apparaît dans le menu du compte de chacun.

| Réglage | Défaut | Rôle |
|---|---|---|
| Séances passées gardées dans l'agenda (jours) | 30 | Au-delà, les séances passées disparaissent de l'agenda. |

**Ce que voit l'élève.** La page **Mon agenda** donne une adresse personnelle et explique comment l'ajouter :

- **Google Agenda** : « Autres agendas », « + », « À partir de l'URL » ;
- **Outlook** : « Ajouter un calendrier », « S'abonner à partir du web » ;
- **iPhone** : Réglages, Calendrier, Comptes, Ajouter un compte, Autre, « Ajouter un calendrier avec abonnement ».

Chaque réservation y apparaît (« CDI - Midi », lieu : la ressource), et disparaît quand elle est annulée. Les applications d'agenda relisent l'adresse à leur rythme : de quelques minutes à quelques heures.

**Sécurité.** L'adresse contient une clé secrète de 40 caractères : elle suffit pour lire le planning de la personne, sans mot de passe. **Renouveler l'adresse** coupe l'ancienne ; il faut alors ajouter la nouvelle dans l'agenda. L'adresse publique est limitée à 120 lectures par minute.

**Données.** La clé de l'adresse de chaque compte qui l'a créée. Les réservations partent chez le fournisseur d'agenda choisi par la personne (chapitre [[n donnees-personnelles]]).

## Présences

*Pour : le personnel (permission « Faire l'appel et voir les absences »). Objectif : faire l'appel et suivre les absences.*

**Mise en place.** Activez l'extension, puis donnez la permission au rôle des personnes qui font l'appel (*Rôles*). Le menu **Appel** apparaît dans leur administration.

| Réglage | Défaut | Rôle |
|---|---|---|
| Après plusieurs absences non justifiées | Rien : les absences sont seulement notées | Ou « Donner un avertissement », ou « Suspendre les réservations ». |
| Nombre d'absences non justifiées avant la sanction | 3 | Les absences justifiées et celles déjà sanctionnées ne comptent pas. |
| Absences comptées sur (jours) | 30 | Période de comptage ; aussi la période du bilan affiché sous l'appel. |
| Durée de la suspension (jours) | 7 | Pour le choix « Suspendre les réservations ». |

**Faire l'appel.**

1. Ouvrez **Appel**. Le jour affiché est aujourd'hui ; les flèches et le choix de la date mènent à un autre jour passé.
2. Chaque créneau du jour liste ses inscrits. Pour chacun, choisissez **Présent**, **Absent**, **Absent justifié**, ou laissez **Non pointé**, et ajoutez une remarque si besoin.
3. **Enregistrer l'appel**. Une ligne laissée « Non pointé » est effacée, remarque comprise.

Une réservation annulée perd son pointage.

**Bilan des absences.** Sous l'appel, pour la période réglée : chaque personne qui a au moins une absence (justifiée ou non), avec ses séances pointées, ses absences et celles qui sont justifiées, les plus absents en premier. Un membre du personnel n'y voit que les comptes qu'il gère.

**Sanction automatique.** Si elle est réglée, l'enregistrement de l'appel qui fait atteindre le seuil donne l'avertissement ou la suspension, avec un motif qui cite les absences (« 3 absences non justifiées en 30 jours (appel des présences). »). L'élève est prévenu par une notification du site. La sanction apparaît dans **Sanctions** comme les autres, et le personnel peut la lever. Les absences ainsi comptées ne comptent plus pour la suivante.

**Exporter.** Un jour ou une période (400 jours au plus) :

| Format | Contenu |
|---|---|
| PDF « Une seule liste » | Toutes les séances de la période, à la suite. |
| PDF « Un bloc par créneau » | Un tableau par créneau. |
| PDF « Une page par créneau » | Chaque créneau sur sa page, pour le classer ou le faire signer. |
| PDF « Un jour par page » | Chaque jour sur sa page. |
| CSV | Pour un tableur : date, créneau, horaire, nom, classe, présence, remarque. |
| JSON | Les mêmes données, pour un autre logiciel. |

Chaque mise en page PDF est un modèle personnalisable (« Appel : une seule liste »...). Un PDF trop long pour le serveur est refusé avec un message qui conseille le CSV ou une période plus courte.

**Données.** Pour chaque réservation pointée : l'état, la remarque, qui a pointé et quand. Effacées avec le compte, ou avec la réservation si elle est annulée.

> **Exemple.** La surveillante fait l'appel du créneau de 14 h chaque jour. L'établissement a réglé « Donner un avertissement » après 3 absences non justifiées sur 30 jours. Le jour de la troisième absence de Tom, l'avertissement est donné à l'enregistrement de l'appel ; la CPE le voit dans **Sanctions**.

## Statistiques

*Pour : le personnel (permissions « Voir les statistiques » et « Recevoir le bilan par e-mail »). Objectif : connaître la fréquentation, sans nom.*

**Mise en place.** Activez l'extension, puis donnez « Voir les statistiques » au rôle des personnes concernées. Le menu **Statistiques** apparaît dans leur administration, et le bloc « Fréquentation de la semaine » sur leur tableau de bord.

| Réglage | Défaut | Rôle |
|---|---|---|
| Période affichée par défaut (jours) | 30 | Période de la page à l'ouverture. |
| Afficher la répartition par classe | oui | À décocher si une classe peut se reconnaître à un petit nombre de réservations. |
| Conservation de l'historique des annulations (jours) | 365 | Les annulations plus anciennes sont effacées chaque nuit. Les réservations ne sont jamais touchées. |
| Envoyer le bilan par e-mail | oui | Active le bilan périodique. |
| Rythme du bilan | Chaque semaine | Ou « Chaque mois, le premier jour choisi du mois ». |
| Jour d'envoi | Lundi | |
| Heure d'envoi | 7 | |
| Période couverte | La semaine (ou le mois) précédent, complet | Ou « Les 7 (ou 30) jours qui précèdent l'envoi ». |

**La page Statistiques.** Pour la période choisie : nombre de réservations et d'annulations (par l'élève ou par l'établissement), jour et semaine les plus chargés, puis des barres par jour ou par semaine, par ressource, par jour de la semaine, par heure de début et par classe. **Export CSV** des chiffres. Aucun nom n'apparaît nulle part.

[[fig statistiques]]

**Le bilan par e-mail.** Il reprend les chiffres de la période (total, par ressource, par jour). Il part au rythme réglé à ses destinataires, réglés en bas de la page Statistiques (administrateurs) :

- les comptes qui ont la permission « Recevoir le bilan par e-mail » et ne l'ont pas refusé dans leur profil. Pour chacun : **À son adresse**, **À une autre adresse** (un secrétariat, par exemple) ou **Ne rien envoyer** ;
- des adresses ajoutées à la main (la direction, par exemple).

**Envoyer maintenant** envoie tout de suite le bilan des N derniers jours (N au choix) à ces destinataires, pour essayer ou pour une réunion.

Un bilan manqué (serveur arrêté) est rattrapé au retour s'il date de moins de 2 jours. L'e-mail « Bilan des statistiques » est personnalisable.

**Données.** Les annulations, sans nom (date, ressource, auteur : élève ou établissement), gardées selon le réglage ; les bilans envoyés ; les adresses ajoutées à la main. Les chiffres des réservations sont lus dans les réservations du site.

## Écran d'affichage

*Pour : le personnel (permission « Gérer l'écran d'affichage »). Objectif : montrer les places libres à l'entrée, sur une télévision ou une borne.*

**Mise en place.**

1. Activez l'extension et donnez la permission au rôle concerné.
2. Ouvrez **Écran d'affichage** : la page donne l'adresse de l'écran.
3. Sur l'appareil d'affichage (télévision connectée, ordinateur, tablette), ouvrez cette adresse dans le navigateur et passez en plein écran (touche F11 sur un ordinateur). Aucune connexion n'est demandée.

| Réglage | Défaut | Rôle |
|---|---|---|
| Couleurs de l'écran | Fond sombre | Ou « Fond clair ». |
| Mise à jour de l'écran (secondes) | 60 | L'écran se recharge seul à ce rythme. |

**Ce qu'affiche l'écran.** L'heure, les créneaux du jour de chaque ressource ouverte avec leurs places libres (« Complet » sinon), et un texte défilant. Sa présentation se construit dans **Paramètres > E-mails, PDF et pages**, page « Écran d'affichage » : titre, textes, logo, couleurs, image de fond ou diaporama, ordre des blocs, texte du bandeau défilant.

[[fig ecran]]

**Sécurité.** L'adresse contient une clé secrète : elle ne montre que des places libres, jamais un nom, mais **Renouveler l'adresse** la coupe si elle a circulé (il faut alors la recopier sur l'appareil). Elle est limitée à 120 lectures par minute.

**Données.** Aucune donnée personnelle ; seulement la clé de l'adresse.
