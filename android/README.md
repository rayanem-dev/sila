# Sila pour Android (TWA)

L'application Android n'est que l'habillage du site https://sila.jawladev.com/ (Bubblewrap). Paquet : `com.jawladev.sila`. Connexion Internet nécessaire. Modèle : Pompa (`docs/reference/pompa-android/`). La configuration a été essayée le 24/12 (compilation avec une clé jetable, non conservée) ; **aucun APK diffusable n'existe** : le site doit d'abord être en ligne et la clé créée par le propriétaire.

## À faire par le propriétaire
1. Créer le compte développeur Google Play.
2. Générer la clé chez lui et la sauvegarder (sa perte empêche les mises à jour) :
   `keytool -genkeypair -v -keystore sila-android.keystore -alias sila -keyalg RSA -keysize 2048 -validity 10000`
3. Créer les 4 secrets GitHub : `ANDROID_KEYSTORE_B64` (`base64 -w0 sila-android.keystore`), `ANDROID_KEYSTORE_PASSWORD`, `ANDROID_KEY_ALIAS`, `ANDROID_KEY_PASSWORD`, puis lancer le workflow « Android (paquet signé) » (APK de test et AAB).
4. Mettre les empreintes SHA-256 (clé de téléversement et Play App Signing) dans `empreintes.txt`, lancer `node dev/gen-assetlinks.js`, puis publier le site.
5. Fiche Play et politique de confidentialité. La publication reste sa décision.

Le workflow force `minifyEnabled false` après `bubblewrap update` (sinon plantage au lancement) ; à refaire pour toute compilation à la main.

Jamais de clé ni de mot de passe dans le dépôt ou dans une conversation. À chaque version du site : `appVersion` et `appVersionCode` (date et numéro, `AAAAMMJJnn`) dans `twa-manifest.json`.
