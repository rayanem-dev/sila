# Sila : plan Android (PWA puis TWA)

**Plan seulement, rien n'est construit.** Identifiant de l'application : `com.jawladev.sila`.

Le schéma suit le dossier `android/` de Siraj (§ 6), d'après le compte rendu transmis par JawlaDev : le code lui-même n'a pas été lu depuis cette session.

## 1. Principe

Une seule application : la version web PHP. L'application Android est une TWA (*Trusted Web Activity*) qui ouvre `https://sila.jawladev.com/` en plein écran. Une livraison web met à jour l'application sans nouvel APK, sauf si l'enveloppe Android change (nom, icônes, autorisations).

## 2. Étapes

| Étape | Contenu | Attend |
|---|---|---|
| 1. PWA | `manifest.json` complet, `sw.js` avec `fetch` à la racine, icônes 192 et 512 (dont « maskable ») tirées de `assets/logo-sila.webp`, bouton « Installer » (`boutoninstaller`) | Lot 1 en ligne |
| 2. Enveloppe | Dossier `android/` généré avec Bubblewrap, `packageId` = `com.jawladev.sila` | PWA validée sur téléphone |
| 3. Liaison au site | `/.well-known/assetlinks.json` avec l'empreinte SHA-256 de la clé de signature ; vérifier que `.htaccess` le laisse passer | Clé de signature |
| 4. Construction | Action GitHub à déclenchement manuel produisant l'APK et l'AAB | Secrets GitHub |
| 5. Essais | Installation sur un vrai téléphone : plein écran sans barre d'adresse, retour arrière, trois langues, RTL, réseau coupé | APK |
| 6. Diffusion | Selon la décision du propriétaire | Question A |

## 3. Clé de signature

Créée une seule fois, sauvegardée par le propriétaire hors du dépôt, puis donnée à la construction par des secrets GitHub. Ni la clé ni son mot de passe ne vont dans le dépôt ou dans une conversation. La perdre empêche de mettre à jour une application diffusée hors Play Store.

## 4. Points propres à Sila

- **Scan du QR détaillant** : appareil photo, demandé au moment du scan seulement.
- **Position à la visite** : seulement si la question 8 du cahier est acceptée.
- **Hors connexion** : page d'attente claire en première version ; la prise de commande sans réseau dépend de la question 2.
- **Liens** : un lien ou QR `sila.jawladev.com` doit ouvrir l'application si elle est installée.

## 5. Questions au propriétaire

- **A.** Diffusion : Play Store, APK téléchargé depuis le site, ou les deux ? Le Play Store demande un compte développeur au nom du propriétaire et une politique de confidentialité.
- **B.** Notifications (commande à valider, livraison) : utiles dès la première version Android ?

## 6. Schéma repris de Siraj

| Fichier | Contenu |
|---|---|
| `android/twa-manifest.json` | Bubblewrap : `com.jawladev.sila`, hôte `sila.jawladev.com`, mêmes icônes et couleurs que la PWA, notifications désactivées (voir question B), aucun secret |
| `android/README.md` | Pas à pas pour le propriétaire : compte Play, keystore, secrets GitHub, variable `ANDROID_SHA256` |
| `.github/workflows/android.yml` | Manuel seulement ; secrets `ANDROID_KEYSTORE_BASE64`, `ANDROID_KEYSTORE_PASSWORD`, `ANDROID_KEY_PASSWORD` ; échec clair s'ils manquent ; APK et AAB en artefacts pendant 14 jours ; rien n'est publié sur le Play Store ; clé effacée en fin d'exécution |
| `/.well-known/assetlinks.json` | Servi en `application/json` ; `[]` tant que l'empreinte manque ; rempli au déploiement depuis la variable publique `ANDROID_SHA256`, au format vérifié (refus si invalide) |
| `.htaccess` | Règle dédiée pour ce fichier |
| `.gitignore` | Bloque `*.keystore`, `*.jks`, `*.aab`, `*.apk` |
| Test | Cohérence avec le manifest de la PWA ; aucune clé suivie par git |
