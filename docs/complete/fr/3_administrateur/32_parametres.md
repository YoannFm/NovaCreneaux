# Paramètres du site

Ce chapitre décrit les réglages faits depuis l'administration, menu **Paramètres** et pages voisines. Les valeurs sont stockées en base de données (table `settings`) et s'appliquent aussitôt. Les réglages du serveur (fichier `.env`, `config/nova.php`) sont décrits au chapitre [[n configuration-serveur]].

Les tableaux de ce chapitre sont produits à partir du code : clés enregistrées par l'administration, valeurs par défaut lues dans les sources, intitulés lus dans les formulaires. La documentation couvre [[settings_count]] réglages.

**Lire les tableaux.** « Réglage » est le nom de la clé en base. « Défaut » est la valeur d'un site neuf. Pour un réglage oui / non, `1` signifie oui et `0` non. « *vide* » signifie que rien n'est saisi : le site applique alors le comportement décrit dans la colonne « Rôle ».

## Réglages secrets

Ces réglages sont **chiffrés en base** avec la clé `APP_KEY` : [[secret_keys]].

- Ils ne sont jamais réaffichés. Le formulaire indique seulement s'ils sont renseignés.
- Laisser le champ vide conserve la valeur enregistrée. Pour effacer un secret, cochez la case d'effacement prévue.
- Le journal d'activité note qu'un secret a changé, jamais sa valeur.
- Si `APP_KEY` change, ils deviennent illisibles et sont traités comme vides : ressaisissez-les.

## Général

*Paramètres > Général.* Identité du site, vocabulaire et logo.

[[settings general]]

**Vocabulaire.** Les réglages `user_term`, `user_term_plural`, `user_term_feminine` et `group_label` adaptent les textes du site : « un élève », « l'élève », « les élèves », « Classe ». Exemple pour une médiathèque : « adhérent », « adhérents », masculin, « Section ». Un champ vide reprend la valeur par défaut, affichée en grisé dans le formulaire.

**Description du site.** Texte simple (le HTML est retiré), repris dans la balise `meta description` des pages publiques : c'est le résumé affiché par les moteurs de recherche et les aperçus de liens. Vide, aucune balise n'est écrite.

**Logo.** Le fichier envoyé est gardé dans `storage/app/logo`, hors du dossier public, et servi par le site à l'adresse `/logo`. Un nouveau logo remplace l'ancien fichier ; supprimer le logo efface le fichier, et `/logo` répond alors « introuvable ». Seules les vraies images JPG, PNG, GIF ou WebP sont acceptées, quel que soit le nom du fichier.

**Fuseau horaire.** Seuls les fuseaux de la liste sont acceptés : un fuseau inconnu est refusé et ne peut pas bloquer le site.

## Accueil

*Paramètres > Accueil.*

[[settings home]]

## Authentification

*Paramètres > Authentification.* Inscription, profil et mots de passe.

[[settings auth]]

**Champs du profil.** Les trois cases « nom », « adresse e-mail » et « classe » sont cochées par défaut. Une case décochée verrouille le champ dans le profil de chacun : il reste affiché, mais n'est jamais modifié. Quand l'adresse est modifiable, le profil demande le mot de passe actuel pour la changer et prévient l'ancienne adresse par e-mail. Le personnel et les administrateurs peuvent toujours modifier ces champs depuis la fiche d'un compte.

## Sécurité

*Paramètres > Sécurité.* Vérification des adresses, double authentification, proxys et SMS.

[[settings security]]

**Proxys de confiance.** Si le site est servi derrière un proxy inverse (Nginx devant PHP, Cloudflare, répartiteur de charge), le site voit l'adresse du proxy au lieu de celle des visiteurs. Le journal et les limites de débit en sont faussés. La page **Sécurité** affiche l'adresse vue, celle annoncée par le proxy, et propose l'adresse à déclarer. Ne déclarez que des proxys que vous contrôlez.

**Blocage des adresses IP qui insistent.** Activé par défaut. Après 50 connexions refusées en 15 minutes depuis une même adresse IP, cette adresse ne peut plus ouvrir les pages de connexion, d'inscription ni de mot de passe oublié : 5 minutes la première fois, puis 30 minutes, 2 heures, 12 heures, 1 jour, 3 jours, 1 semaine, et 3 semaines au plus à chaque récidive. Un blocage n'est jamais définitif, et le compte repart du début après 3 semaines sans blocage. Les administrateurs reçoivent un e-mail (un seul par vague, réglage « Prévenir les administrateurs par e-mail en cas de panne » de Paramètres > E-mail). Le seuil est volontairement haut : une classe entière arrive avec la même adresse IP. Les adresses bloquées sont listées sous le réglage, avec le numéro du blocage, un bouton **Débloquer** (qui remet aussi le compte à zéro) et un lien vers leurs lignes du journal. Le blocage et le déblocage sont inscrits dans le journal d'activité.

**Fournisseurs SMS.** Les codes SMS de double authentification passent par l'un de ces fournisseurs : [[sms_drivers]]. `disabled` retire la méthode SMS des profils. Les adresses des services (ntfy, passerelle Android, webhook) doivent commencer par `http://` ou `https://`.

## E-mail

*Paramètres > E-mail.* Envoi des e-mails : confirmations, annulations, mots de passe, codes, avis de suppression.

[[settings mail]]

**Choix par défaut des e-mails facultatifs.** Pour chaque e-mail facultatif (ceux du site et ceux des extensions actives), une case dit s'il est envoyé aux personnes qui n'ont pas encore fait leurs choix dans **Mon profil > E-mails**. Dès qu'une personne enregistre ses choix, ce sont les siens qui comptent, même si le choix par défaut change ensuite.

Après chaque modification, utilisez **E-mail de test** pour envoyer un message à une adresse de votre choix. En cas d'échec, l'erreur du serveur s'affiche.

Exemple pour une messagerie Gmail : hôte `smtp.gmail.com`, port `587`, chiffrement `tls`, identifiant = adresse complète, mot de passe = mot de passe d'application créé dans le compte Google.

## Modèles des e-mails, des PDF et des pages

*Paramètres > E-mails, PDF et pages.* Chaque e-mail du site (réservation confirmée, annulée, horaire modifié, mot de passe oublié, code de vérification...), chaque PDF (planning des réservations, et ceux des extensions actives) et chaque page du site (connexion, inscription, mot de passe oublié, double authentification, accueil, Réserver, Mes réservations, Mon profil, et l'écran d'affichage) a son modèle. Un modèle jamais modifié garde sa présentation d'origine.

**Construire un document.** L'éditeur montre le document tel qu'il sera reçu ou imprimé. Le bouton **Comment ça marche ?** (ouvert d'office à la première visite) résume les étapes ; chaque bloc de la palette dit à quoi il sert au survol, et chaque groupe de réglages explique ce qu'il règle :

- à gauche, les **blocs** à ajouter : titre, texte, bouton, bandeau de couleur, séparateur, espace, logo, deux colonnes, liste de détails, tableau de données, saut de page (PDF). Glissez-en un dans le document, ou cliquez pour l'ajouter sous le bloc choisi ;
- au milieu, le **document** : cliquez sur un texte pour l'écrire, sélectionnez des mots pour les mettre en **gras**, *italique*, souligné, barré, en couleur ou en lien. La poignée d'un bloc (en haut à droite) le déplace ; les flèches, la copie et la croix le montent, le descendent, le dupliquent ou le suppriment ;
- à droite, les **réglages** du bloc choisi (alignement, police, taille, couleurs, fond, bordure, côtés de la bordure, angles arrondis, marges, colonnes d'un tableau et leur ordre, lignes alternées...) ou, sans bloc choisi, ceux du document entier (fond, largeur, police, couleur principale ; format, orientation, marges et pied de page d'un PDF).

[[fig editeur-email]]

**Variables.** « Insérer une variable » place dans le texte, l'objet ou un champ une valeur remplie à l'envoi, écrite entre accolades, par exemple `{{ eleve }}` ou `{{ date }}`. Un lien peut aussi viser une variable (`{{ lien }}`). Un bloc peut n'être affiché que si une variable est renseignée (ou vide) : le motif d'une annulation n'apparaît que s'il y en a un.

**Pages du site.** Une page garde ses parties qui fonctionnent (formulaire de connexion, créneaux, cartes du profil...) : ce sont des « blocs du site », que l'on déplace, règle et met en forme ; les indispensables ne peuvent pas être retirés. Autour, on ajoute textes, titres, images, boutons, colonnes. Chaque bloc a une largeur (toute la largeur, trois quarts, deux tiers, moitié, tiers, quart) : sur ordinateur, les blocs plus étroits se placent côte à côte ; sur téléphone, ils passent l'un sous l'autre. Les blocs cochés « dans la carte » sont réunis dans une carte. Les couleurs laissées vides suivent le thème clair ou sombre de chacun. Les boutons au-dessus du document montrent la page sur ordinateur ou sur téléphone, en clair ou en sombre.

**Images et fond de page.** Les images s'envoient depuis les réglages (JPG, PNG, GIF ou WebP, 5 Mo au plus) et servent au bloc Image ou au fond d'une page : une image fixe (le contenu défile dessus), une image qui défile avec la page, ou plusieurs images en diaporama, avec un voile de couleur pour garder le texte lisible. Elles sont rangées dans `storage/app/document-images` : sauvegardez ce dossier avec le reste du site.

**Exporter et importer un modèle.** Dans l'éditeur, menu **Plus** : « Exporter ce modèle » télécharge un fichier avec le modèle tel qu'il est à l'écran (même pas encore enregistré) et les images qu'il utilise. « Importer un modèle » charge un tel fichier dans l'éditeur, sur ce site ou sur un autre : les images sont ajoutées à la bibliothèque (une image déjà présente est reprise), et rien n'est enregistré avant **Enregistrer** ; la flèche d'annulation revient au modèle d'avant. Un modèle s'importe dans un document du même genre (un e-mail dans un e-mail, un PDF dans un PDF, une page dans une page) ; venant d'un autre document, ce qui lui est propre est retiré.

**Une page personnalisée pose problème ?** Ajoutez `?origine` à son adresse (par exemple `/login?origine`) : la page d'origine s'affiche, le temps de corriger le modèle.

**Aperçu, essai, thèmes.** « Aperçu » remplit le document avec des exemples ; ce n'est qu'un visuel : ses boutons et ses liens ne font rien (le « Se connecter » d'une page de connexion ne connecte pas). « Plus » envoie un e-mail d'essai à votre adresse, ou ouvre le PDF d'exemple. « Thèmes » applique un style prêt (classique, épuré, moderne arrondi, contraste, lettre) ou un style enregistré ; « Donner ce style à tous les e-mails » l'applique d'un coup à tous les modèles du même genre, sans toucher à leur contenu. Rien n'est enregistré avant **Enregistrer** ; « Modèle d'origine » annule toutes les modifications d'un modèle.

## Maintenance

*Paramètres > Maintenance.*

[[settings maintenance]]

Le message de maintenance est du texte simple (500 caractères au plus) : il est affiché sur la page de maintenance et renvoyé tel quel par l'API.

Pendant la maintenance, la connexion, la déconnexion, la double authentification, le mot de passe oublié et l'assistant d'installation restent accessibles. Le personnel et les administrateurs continuent d'utiliser tout le site. Une mise à jour active elle-même la maintenance pendant l'installation, puis remet l'état précédent.

## Réservations

*Paramètres > Réservations.* Les quatre limites de chaque rôle. Elles sont décrites au chapitre [[n regles]].

## Compte de l'établissement

*Paramètres > Compte de l'établissement.* Permet de se connecter avec le compte de l'établissement (ENT, Google Workspace, Microsoft 365...) au lieu du mot de passe du site. Deux protocoles sont pris en charge : **OpenID Connect** (OIDC) et **CAS**. La connexion par mot de passe reste toujours possible.

[[settings sso]]

**Mise en place.**

1. Choisissez la méthode, puis déclarez le site auprès du service de l'établissement avec l'**adresse de retour** affichée sur la page (`https://<votre-site>/login/etablissement/retour`).
2. Recopiez l'émetteur, l'identifiant et le secret fournis (OIDC), ou l'adresse du serveur (CAS). Enregistrez.
3. Un bouton « Se connecter avec le compte de l'établissement » (texte modifiable) apparaît sur la page de connexion.

**Comment le compte est retrouvé.** Le site reconnaît la personne à son **adresse e-mail** fournie par l'établissement. Un compte existant avec cette adresse se connecte ; un compte désactivé est refusé ; un compte qui a activé la double authentification doit encore saisir son code. Une adresse inconnue est refusée, avec le message « Aucun compte ne correspond à l'adresse ... », sauf si « Créer le compte d'une adresse inconnue » est coché : le compte est alors créé avec le rôle par défaut, si le domaine de l'adresse est autorisé (**Paramètres > Authentification**).

> **Exemple.** Un lycée utilise l'ENT de l'académie en CAS. L'administrateur choisit « CAS », saisit l'adresse du serveur CAS de l'ENT et garde l'attribut `mail`. Les élèves dont le compte a été importé avec leur adresse de l'ENT cliquent sur le bouton de l'établissement et entrent sans mot de passe propre au site.

## Connexions externes

*Paramètres > Connexions externes.* Permet de se connecter et de s'inscrire avec un compte **Google**, **Microsoft**, **Discord** ou **GitHub**, en plus du mot de passe et du compte de l'établissement. Chaque fournisseur est désactivé par défaut et s'active séparément.

[[settings social]]

**Mise en place (par fournisseur).**

1. Créez une application OAuth chez le fournisseur et déclarez-y l'**adresse de retour** affichée sur la page (`https://<votre-site>/login/externe/<fournisseur>/retour`).
2. Recopiez l'identifiant et le secret du client, puis cochez « Activer ». Enregistrez.
3. Un bouton « Continuer avec ... » apparaît sur les pages de connexion et d'inscription.

**Comment le compte est retrouvé.** La personne est reliée de façon durable au premier compte reconnu (même si son adresse change ensuite). À la première fois, le site rapproche par l'**adresse e-mail**, mais seulement si le fournisseur l'a **vérifiée** : sinon la connexion est refusée. Une adresse inconnue ne crée un compte que si les inscriptions sont ouvertes (**Paramètres > Authentification**) et si son domaine est autorisé. Un compte désactivé est refusé ; un compte avec double authentification doit encore saisir son code.

> **Remarque.** Si vous avez personnalisé la page de connexion ou d'inscription (Paramètres > E-mails et PDF), ajoutez-y le bloc « Boutons fournisseurs externes » pour que les boutons apparaissent.

## Pied de page

*Paramètres > Pied de page.* Ajoute vos propres lignes au bas des pages de l'**administration**, au-dessus de la ligne de copyright, qui ne change pas.

[[settings footer]]

Chaque ligne est un **lien** ou un **texte**, avec sa **couleur** (vide : couleur du thème), son **alignement** (gauche, centre, droite), sa **taille** et sa **mise en forme** (gras, italique). Les boutons de la liste permettent d'ajouter, de monter, de descendre ou de supprimer une ligne (dix au maximum). Une ligne vide ne s'affiche pas. L'adresse d'un lien doit commencer par `https://`, `http://`, `mailto:`, `tel:` ou `/`.

> **Exemple.** Une médiathèque ajoute une ligne de texte « Service informatique - poste 4512 » en petit et en gris, puis un lien « Signaler un problème » vers son adresse d'assistance.

## Configuration : export, import et modèles

*Paramètres > Configuration.* Un **fichier de configuration** (JSON) transporte le réglage d'un site vers un autre, ou sert de sauvegarde du paramétrage.

| Contenu du fichier | Jamais dans le fichier |
|---|---|
| Ressources et leurs créneaux, rôles non administrateurs (limites, permissions, accès à l'API), textes de l'établissement (vocabulaire, qui contacter...), couleurs | Mots de passe et secrets, comptes, réservations, adresse du site, proxys, réglages de sécurité |

- **Exporter** télécharge la configuration actuelle.
- **Importer** applique un fichier. L'import **fusionne** : un rôle est retrouvé par son nom interne, une ressource par son nom, un créneau par ses horaires dans sa ressource. Ce qui existe est mis à jour, ce qui manque est créé, **rien n'est supprimé** : aucune réservation ne peut être perdue. Un rôle administrateur n'est jamais modifié. En cas d'erreur, rien n'est appliqué. Si l'import donne des permissions à un rôle qui a déjà des comptes, le bilan avertit que ces comptes entrent maintenant dans l'administration (« le rôle ... donne maintenant accès à l'administration à ... compte(s) »).
- **Modèles prêts à importer** : configurations de départ, à ajuster ensuite.

Ces actions demandent votre mot de passe administrateur.

[[config_templates]]

> **Exemple.** Un établissement ouvre un deuxième site pour son annexe. Sur le premier site : **Exporter**. Sur le nouveau : **Importer** ce fichier. Les ressources, créneaux, rôles et textes sont repris ; il reste à créer les comptes et à saisir les réglages propres au site (e-mail, sécurité).

## Intégrations API et sauvegardes

Ces réglages ont leur propre page (chapitres [[n exploitation-site]] et [[n integrations]]) :

[[settings api]]

[[settings backup]]

## Couleurs du site

*Paramètres > Apparence.* Voir le chapitre [[n guide-personnel]], section Apparence.
