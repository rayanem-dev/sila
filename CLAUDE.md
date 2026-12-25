Lire d'abord docs/NOUVELLE-APPLICATION.md (règles du propriétaire, briques de `rayanem-dev/lib`, contrat avec la vitrine). Logo : `assets/logo-sila.webp` (chaînon bleu et vert).

# Sila / صلة : gestion de dépôt et relation grossiste ↔ détaillant (vague 2)

Répondre et écrire les commits en français. Interface FR (source) / EN / AR (RTL). PHP / MySQL multisite comme Mahd et Sijil. Dépôt privé ; la session « JawlaDev » (vitrine, session_01Gm8azKyuh7KwfEqA8TGYJD) coordonne et active la fiche à ton annonce « prête pour la vitrine ». Prix et offres : saisis par le propriétaire, jamais inventés ; aucune donnée réelle dans la démo ni les captures. Aucune clé dans le dépôt. Rien n'est publié sans l'accord du propriétaire. Android : PWA puis TWA (voir Siraj : dossier android/). Servie sur `https://sila.jawladev.com/` (sous-domaine, base, boîte `sila@` créés par le propriétaire).

## Mission
Gestion d'un dépôt de gros : **catalogue et prix par client**, **commandes** des détaillants (prises par le commercial sur le terrain ou par le détaillant lui-même, lien / QR), **stock du dépôt** (réception, préparation, bons de livraison), **suivi terrain** des commerciaux (visites, objectifs), **comptes clients, crédit et recouvrement**, relation durable grossiste ↔ détaillant (historique, réassort suggéré). **Intégration prévue avec Madar** (distribution et tournées) : une commande validée dans Sila devient un arrêt de tournée dans Madar, sans ressaisie ; les deux applications restent autonomes et vendues seules. Prévois dès le départ un échange par API signée et un format commun (commande, client, article, livraison) ; le stock suit le format d'inventaire universel de Jard (en cours de définition).

## Première tâche (cadrage, sans lourd développement)
Écris `docs/CAHIER-DES-CHARGES.md` (métiers, profils, écrans, modèle de données multisite, format d'échange avec Madar, à confirmer), puis envoie-moi un résumé court avec tes questions au propriétaire. Rien de lourd avant son accord.

## Développement
Langue, version unique (`APP_VERSION` dans `src/bootstrap.php`, `version.json`, `nouveautes.json`, `naim-kb.json`), textes dans `src/lang.php` (toujours les trois langues). Toute table métier passe par `tb()`, tout POST par `check_csrf()`, toute requête est préparée. Avant de livrer : `node tests/parcours.js` (voir `README.md`).

Accord du propriétaire (25/12/2026) : chaque livraison est fusionnée sur `main`, après des tests au vert. Cela ne publie rien : la publication reste lancée à la main.
