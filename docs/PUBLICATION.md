# Sila : liste avant publication (version 2026.12.25.1)

Rien n'est encore publié. Aucune clé ni aucun mot de passe ne va dans le dépôt ni dans une conversation.

## Chez le propriétaire, dans l'ordre
0. **GitHub Actions** : le dépôt est public depuis le 25/12 et Actions fonctionne. Si la facturation (« payments failed / spending limit ») n’est pas réglée, lancer la publication **avant** de repasser en privé ; ensuite, **repasser le dépôt en privé**.
1. **Branche** : fait le 25/12, le code est sur `main`.
2. **Sous-domaine** `sila.jawladev.com`, avec son certificat HTTPS ; noter son dossier sur le serveur. PHP 8.2 ou plus (essayé en 8.3), extensions `pdo_mysql`, `mbstring`, `openssl`, `iconv`, `zip`, `simplexml`.
3. **Base MySQL** vide, son utilisateur et son mot de passe.
4. **Boîte** `sila@jawladev.com` (expéditeur des invitations, adresse du kit).
5. **GitHub → Settings → Secrets and variables → Actions**

| Secret | Contenu |
|---|---|
| `FTP_USERNAME`, `FTP_PASSWORD` | compte FTP |
| `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` | base |
| `INSTALL_KEY` | au moins 16 caractères |
| `DEPLOY_TOKEN`, `JAWLA_ADMIN_KEY`, `BACKUP_KEY` | au moins 32 caractères chacun, différents |

   Variable (onglet « Variables ») : `FTP_DIR` = dossier du sous-domaine, terminé par `/`.
   Pour fabriquer une clé : `openssl rand -hex 32`. Garder une copie de `BACKUP_KEY` : sans elle, les sauvegardes sont illisibles.
6. **Actions → « Publier sur sila.jawladev.com » → Run workflow.** À la toute première publication, l'étape « Sauvegarde avant publication » échoue : c'est normal, la suite continue.
7. Ouvrir `https://sila.jawladev.com/install.php` **une seule fois** et créer le compte éditeur avec `INSTALL_KEY`.
8. **Console JawlaDev** : carte Sila → « Connecter », coller `JAWLA_ADMIN_KEY`.

## Ensuite, vérifications faites par la session Sila ou JawlaDev
- `version.json` (avec l'en-tête CORS) et `icon-512.png` répondent ; HTTPS forcé.
- Démonstration : code société `demo`, identifiant `demo`, mot de passe `demo`.
- `jawla-admin/v1/ping` signé répond ; `_prive/` est refusé (403).
- Une évaluation créée depuis la console envoie bien son e-mail d'invitation.
- Une sauvegarde lancée depuis la console se télécharge.
- Annonce « prête pour la vitrine » (adresse, version, captures de `kit/captures/`).

## Android (plus tard, sur décision)
Essai du 24/12 : la configuration de `android/` compile (APK et AAB, `com.jawladev.sila`) avec une clé jetable, non conservée. Restent au propriétaire : Play Store, APK direct ou les deux ; la clé de signature et les 4 secrets `ANDROID_*` (`android/README.md`) ; les empreintes dans `android/empreintes.txt` ; une politique de confidentialité pour le Play Store ; l'essai sur un vrai téléphone.

## Décisions encore ouvertes
- Format d'échange avec Madar (lot 5) et format d'inventaire Jard (encore « projet »).
- Notifications dans la première version Android.
- Relecture des textes arabes par un arabophone (conseillée).

## Si « Mettre les tables à niveau » échoue
Le journal donne un code. Corriger le secret indiqué, puis relancer la publication.
| Code | À vérifier |
|---|---|
| `base_hote_inconnu`, `base_hote_injoignable` | `DB_HOST` : le serveur MySQL indiqué par l'hébergeur (souvent différent de `localhost`) |
| `base_acces_refuse` | `DB_USER` et `DB_PASS` |
| `base_inconnue` | `DB_NAME` (nom complet, avec le préfixe de l'hébergeur) |
| `base_droits` | l'utilisateur n'est pas rattaché à la base avec tous les droits |
| `php_pilote_mysql_absent` | version de PHP du sous-domaine sans `pdo_mysql` |
| `base_sql`, `php : …` | à transmettre à la session Sila |
