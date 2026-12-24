# Sila / صلة : gestion de dépôt

Application de l'écosystème JawlaDev. Voir `CLAUDE.md` et `docs/`.

## Lot 1 (version 2026.12.24.1)

Console de l'éditeur (sociétés), utilisateurs et rôles, catalogue, tarifs par client, détaillants avec accès par lien / QR et code, commandes (commercial, gérant ou détaillant) avec validation, remise plafonnée et prix figé. Trois langues.

Pas encore faits : stock et bons de livraison (lot 2), crédit (lot 3), terrain (lot 4), Madar (lot 5), Android, démo, route `/jawla-admin/v1/…`, sauvegardes, déploiement et kit commercial (lot 6).

## Installer

1. Base MySQL / MariaDB vide ; copier `config.sample.php` en `config.php` (hors dépôt) avec une clé d'installation d'au moins 16 caractères.
2. Racine web = `public/` ; `src/`, `views/` et `config.php` restent hors du web.
3. Ouvrir `install.php` une fois (compte éditeur), puis créer les sociétés.

## Organisation

- `public/` : routeur, fichiers de l'application installable, briques de `rayanem-dev/lib` (copiées sans modification dans `public/assets/` ; `qrcode.js` vient de Mahd).
- `src/` : base (tables `s<id>_…` par société), connexion, traductions, commandes. `views/` : un écran par fichier.
- Écart avec le modèle du cahier : la catégorie est un champ de l'article et chaque article a une seule unité de vente avec son coefficient.

## Tester

`SILA_CONFIG=<config d'une base de test VIDE> node tests/parcours.js` (PHP, MySQL, Playwright). Le parcours couvre les rôles, l'isolation entre sociétés, les trois langues, clair / sombre, 390 px et ordinateur, et les chevauchements de boutons flottants.
