# Dépannage et questions fréquentes

**Les e-mails ne partent pas.**
1. **Paramètres > E-mail** : la méthode d'envoi doit être `smtp` ou `sendmail`. Sans réglage, les e-mails sont seulement écrits dans le journal du serveur.
2. Envoyez un e-mail de test : le message d'erreur du serveur s'affiche.
3. Contrôlez le port et le chiffrement (587 avec `tls`, 465 avec `ssl`), ainsi que l'identifiant.
4. Si vous avez changé `APP_KEY`, le mot de passe SMTP est illisible : ressaisissez-le.

**Les sauvegardes automatiques ou les webhooks ne partent pas à l'heure.**
Vérifiez la tâche cron (chapitre [[n installation]]). Sans cron, ces tâches attendent la visite suivante. La page des sauvegardes affiche la dernière erreur.

**« Une sauvegarde est déjà en cours. »**
Une autre sauvegarde n'est pas terminée (le verrou dure 15 minutes au plus). Réessayez plus tard.

**La mise à jour est refusée.**
Le message en donne la raison :

- « Le dossier du site n'est pas accessible en écriture pour PHP » : donnez les droits d'écriture ou mettez à jour à la main (chapitre [[n exploitation-serveur]]) ;
- « Espace disque insuffisant » : libérez de la place, par exemple d'anciennes sauvegardes ;
- « Cette version demande PHP ... » : mettez PHP à jour d'abord ;
- signature refusée : l'archive a été modifiée ou ne vient pas du dépôt officiel. Ne contournez pas ce contrôle.

**« Une mise à jour précédente n'est pas terminée : finalisez-la d'abord. »**
Cliquez sur « Terminer la mise à jour » dans la page Mise à jour.

**Le site est resté en maintenance après une mise à jour.**
Terminez la mise à jour, ou désactivez la maintenance dans **Paramètres > Maintenance** (le personnel garde l'accès pendant la maintenance).

**Les réglages secrets semblent vides et les webhooks échouent tous.**
La clé `APP_KEY` a changé. Remettez l'ancienne depuis votre copie de `.env`. Sinon, ressaisissez chaque secret et régénérez le secret de chaque webhook.

**Le journal montre toujours la même adresse IP pour tout le monde.**
Le site est derrière un proxy non déclaré. Déclarez-le dans **Paramètres > Sécurité > Proxys de confiance**.

**La clé physique (WebAuthn) ne fonctionne pas.**
Le domaine de la clé est celui de `APP_URL` dans `.env`. Il doit correspondre exactement à l'adresse utilisée dans le navigateur, et le site doit être servi en HTTPS.

**Un webhook a été désactivé tout seul.**
Il a échoué 10 fois de suite. Consultez « Derniers envois », vérifiez l'adresse avec **Envoyer un test**, puis réactivez-le.

**« L'adresse vise le réseau interne du serveur : refusée. »**
Les webhooks vers le réseau local sont bloqués par défaut. Voir `NOVA_WEBHOOKS_ALLOW_PRIVATE` (chapitre [[n configuration-serveur]]).

**Je ne peux pas installer d'extension.**
Le message dit pourquoi. « La clé de signature des extensions n'est pas configurée » : la clé publique manque dans `config/nova.php` (fichier modifié à la main) ; une mise à jour du site la remet. « Téléchargement impossible » : le serveur ne joint pas GitHub (pare-feu, proxy sortant). « La version ... est plus ancienne que celle installée » : le catalogue lu est plus ancien que l'extension installée ; actualisez le catalogue. Une extension qui demande une version plus récente de NovaCreneaux s'installe mais ne s'active pas : mettez d'abord le site à jour.

**Les rappels, le bilan des statistiques ou les tâches d'une extension ne partent pas.**
Ces tâches ne tournent qu'avec la tâche cron du serveur (chapitre [[n installation]]) : contrairement aux sauvegardes, elles n'ont pas de repli à la visite suivante. Vérifiez aussi que l'extension est active et que l'e-mail n'est pas refusé dans le profil de la personne (ou par le choix par défaut de **Paramètres > E-mail**).

**Une page personnalisée s'affiche mal ou bloque la connexion.**
Ajoutez `?origine` à son adresse (par exemple `/login?origine`) : la page d'origine s'affiche, toujours fonctionnelle. Corrigez ensuite le modèle dans **Paramètres > E-mails, PDF et pages**, ou cliquez sur **Modèle d'origine**. Les blocs indispensables (formulaire de connexion, créneaux) ne peuvent pas être retirés d'un modèle.

**Les images des pages et des e-mails ont disparu après un changement de serveur.**
Elles sont rangées dans `storage/app/document-images`, qui n'est pas dans la sauvegarde de la base. Recopiez ce dossier depuis l'ancien serveur (avec `storage/app/logo` pour le logo).

**L'assistant d'installation ne s'ouvre plus.**
Le site est déjà installé (`APP_INSTALLED=true` et administrateur créé). L'assistant ne peut pas être relancé sur un site en service : c'est une protection.

**Un élève a deux comptes avec la même adresse en majuscules et minuscules.**
Depuis la version 1.6.9, les adresses sont enregistrées en minuscules. La mise à jour vers 1.6.9 a converti les adresses existantes, sauf quand deux comptes ne différaient que par les majuscules. Ces comptes sont laissés tels quels et signalés dans `storage/logs/laravel.log` (« Adresses e-mail en double »). Gardez l'un des deux et supprimez l'autre.

**« Aucun autre compte actif n'est administrateur : ce rôle doit le rester. »**
Le site garde toujours au moins un administrateur actif. Donnez d'abord le rôle d'administrateur à un autre compte actif, puis modifiez ce rôle ou ce compte.

**« Impossible de supprimer : ce rôle donne accès à des pages restreintes. »**
Une page restreinte sans rôle s'ouvrirait à tous les comptes connectés. Retirez le rôle des pages citées (**Pages du site**), puis supprimez-le.

**La double authentification d'un compte est demandée, mais son code est toujours refusé après un changement de `APP_KEY`.**
Le secret de l'application d'authentification est chiffré avec `APP_KEY`. S'il devient illisible, le site n'affiche pas d'erreur et demande toujours le second facteur : la personne utilise un code de récupération ou un autre moyen, ou le personnel désactive sa double authentification depuis sa fiche, puis elle la réactive. Remettre l'ancienne `APP_KEY` rend les secrets lisibles à nouveau.

**Une page de liste affiche « Un filtre de l'adresse n'est pas valide : il a été ignoré. »**
L'adresse contient un filtre mal formé (date impossible, valeur inattendue), souvent dans un favori ou un lien recopié. La page s'affiche sans ce filtre ; choisissez-le à nouveau dans le formulaire.

**Où trouver les erreurs techniques ?**
Dans `storage/logs/laravel.log` sur le serveur. Le journal d'activité de l'administration ne contient que les actions des personnes.
