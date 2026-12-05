# Premiers pas de l'administrateur

L'assistant d'installation est terminé et vous êtes connecté avec le compte administrateur. Cette liste vous mène, dans l'ordre, jusqu'à un site prêt à ouvrir aux élèves. Comptez une heure. Chaque étape renvoie au chapitre qui la détaille.

## 1. Le serveur

- [ ] **Tâche cron** en place (chapitre [[n installation]]) : si le tableau de bord affiche « La tâche planifiée du serveur ne tourne pas », cliquez sur **Mettre en place**. Sans elle, les sauvegardes et les webhooks attendent la visite suivante, et les tâches des extensions (rappels, bilans) ne partent jamais.
- [ ] **`APP_KEY`** : copiez le fichier `.env` dans un endroit sûr. Sans cette clé, les réglages secrets et les clés de double authentification deviennent illisibles.
- [ ] **Adresse du site** : `APP_URL` du `.env` est l'adresse réelle, en `https://`. Les liens des e-mails l'utilisent.

## 2. L'identité du site

*Paramètres > Général* (chapitre [[n parametres]]).

- [ ] Nom du site, logo, fuseau horaire.
- [ ] Vocabulaire si vos usagers ne sont pas des « élèves » (adhérents, agents...), nom du champ « Classe ».
- [ ] « Qui contacter » : la personne ou le service qu'un élève doit joindre en cas de problème.
- [ ] *Paramètres > Apparence* : les couleurs de l'établissement (en clair et en sombre).

## 3. Les e-mails

*Paramètres > E-mail.*

- [ ] Serveur d'envoi (hôte, port, chiffrement, identifiant, mot de passe) et adresse d'expéditeur.
- [ ] **Envoyer un e-mail de test** à votre adresse : sans e-mail, pas de mot de passe oublié ni de confirmation.
- [ ] Choix par défaut des e-mails facultatifs, et signature des e-mails.

## 4. La sécurité

*Paramètres > Sécurité* et *Mon profil*.

- [ ] Activez la **double authentification** sur votre propre compte (application d'authentification de préférence), et gardez les codes de récupération.
- [ ] Cochez « Double authentification obligatoire pour les administrateurs ».
- [ ] Si le site est derrière un proxy inverse : déclarez-le (**Proxys de confiance**), sinon tout le monde a la même adresse IP dans le journal.
- [ ] *Paramètres > Authentification* : inscription ouverte ou non, domaines d'adresse autorisés, longueur minimale des mots de passe, champs du profil modifiables.

## 5. Les sauvegardes

*Mise à jour > Sauvegardes de la base de données* (chapitre [[n exploitation-site]]).

- [ ] Sauvegardes automatiques actives (chaque jour à 3 h par défaut).
- [ ] **Sauvegarder maintenant**, puis vérifiez que la sauvegarde apparaît dans la liste.
- [ ] Prévoyez aussi la copie des dossiers `storage/app/logo` et `storage/app/document-images` (logo et images des modèles), qui ne sont pas dans la base.

## 6. Les ressources et les créneaux

*Ressources* (chapitre [[n guide-personnel]]).

- [ ] Créez chaque lieu ou équipement réservable : nom, capacité, jours de fermeture, heures d'ouverture et de fermeture des réservations.
- [ ] Ajoutez ses créneaux (horaires et places).
- [ ] Un **modèle prêt à importer** (*Paramètres > Configuration*) peut créer tout cela d'un coup pour un usage courant (CDI, salle informatique, prêt de matériel), à ajuster ensuite.

## 7. Les règles et les rôles

*Paramètres > Réservations* et *Rôles* (chapitres [[n regles]] et [[n roles]]).

- [ ] Limites du rôle des élèves : réservations par jour et par semaine, jours à l'avance, délai d'annulation.
- [ ] Un rôle pour le personnel (documentalistes, surveillants) avec seulement les permissions utiles : réservations, comptes, sanctions...

## 8. Les comptes

*Utilisateurs.*

- [ ] Créez les comptes du personnel et donnez-leur leur rôle.
- [ ] **Importer** les élèves depuis un fichier CSV (colonnes Nom, Prénom, Classe, Email), ou ouvrez l'inscription, ou activez la connexion avec le compte de l'établissement (*Paramètres > Compte de l'établissement*).
- [ ] Les comptes importés n'ont pas de mot de passe connu : l'action groupée **Réinitialiser MDP** leur envoie un e-mail pour en choisir un, ou la connexion par l'établissement les en dispense.

## 9. Les pages et les e-mails

*Paramètres > E-mails, PDF et pages*, *Pages*, *Navigation*.

- [ ] Relisez les e-mails envoyés aux élèves (confirmation, annulation) et adaptez-les si besoin : ajoutez le logo, une consigne (« venez avec votre carte »).
- [ ] Une page « Règlement » ou « Horaires » (*Pages*) et son lien dans la barre de navigation.
- [ ] Le message d'accueil (*Paramètres > Accueil*).

## 10. Les extensions utiles

*Extensions* (chapitre [[n catalogue-extensions]]).

- [ ] **Rappels** pour limiter les places réservées puis oubliées ; **Présences** si vous faites l'appel ; **Liste d'attente** si les créneaux sont souvent complets ; **Écran d'affichage** pour une borne à l'entrée.
- [ ] Après l'activation : leurs réglages (*Extensions > Réglages*) et leurs permissions dans les rôles du personnel.

## 11. L'essai avant l'ouverture

- [ ] Connectez-vous avec un compte d'élève de test : réservez, annulez, vérifiez les e-mails reçus.
- [ ] Avec un compte du personnel : ouvrez le planning du jour, réservez pour l'élève de test, exportez le PDF.
- [ ] Supprimez le compte de test, puis annoncez l'adresse du site aux élèves.

> **Exemple.** Un CDI ouvre le service à la rentrée. Le lundi, la documentaliste importe le modèle « CDI », ajuste les créneaux du midi, importe les 900 élèves depuis le fichier de la vie scolaire et active la connexion par l'ENT. Le mardi, elle fait l'essai avec un compte de test et une collègue. Le mercredi, l'adresse est affichée au CDI et envoyée aux professeurs principaux.
