# Sila / صلة : gestion de dépôt

Application de l'écosystème JawlaDev. Voir `CLAUDE.md` et `docs/`.

## Lots 1 et 2 (version 2026.12.24.10)

Console de l'éditeur (sociétés), utilisateurs et rôles, catalogue, tarifs par client, détaillants avec accès par lien / QR et code, commandes (commercial, gérant ou détaillant) avec validation, remise plafonnée et prix figé. Stock par mouvements : réceptions, préparation, bons de livraison imprimables sans prix, retours, casse, inventaire. Import des articles et export au format `jard.inventaire` 1.0 (format encore en projet chez Jard, non validé par le propriétaire ; JSON et CSV ; ni Excel, ni API signée, ni import de mouvements pour l’instant). Trois langues.

Lot 3 : comptes clients, plafond avec déblocage par le gérant, règlements avec reçu (contre-passation, jamais d’effacement), échéancier, journal des règlements, relevé de compte imprimable et relances.

Vitrine : licences (lecture seule à l’échéance), API `/jawla-admin/v1/…` (clients, évaluation, licence, sauvegardes), sauvegardes chiffrées (brique `lib` copiée telle quelle), démonstration `demo` / `demo`, publication manuelle (`.github/workflows/hebergement.yml`, secrets listés en tête du fichier ; puis `install.php` une fois).

Inventaire : export et import `jard.inventaire` en JSON, CSV et Excel ; API signée `GET` / `POST /api/v1/inventaire` (clés créées par le gérant, écran Échanges). Extensions PHP `zip` et `SimpleXML` nécessaires.

Kit commercial : dossier `kit/` (voir `kit/LISEZMOI.md`).

Lot 4 : visites et comptes rendus, position en option (seulement sur un geste), objectifs mensuels, réassort suggéré.

Pas encore fait : liaison Madar (lot 5). Publication : voir `docs/PUBLICATION.md`. Essai sur téléphone émulé : `node tests/pwa.js` sur un site local installé.

## Installer

1. Extensions PHP : `pdo_mysql`, `mbstring`, `openssl`, `iconv`. Base MySQL / MariaDB vide ; copier `config.sample.php` en `config.php` (hors dépôt) avec une clé d'installation d'au moins 16 caractères.
2. Racine web = `public/` ; `src/`, `views/` et `config.php` restent hors du web.
3. Ouvrir `install.php` une fois (compte éditeur), puis créer les sociétés.

Après une mise à jour d’une installation existante : `php dev/migrer.php`.

## Organisation

- `public/` : routeur, fichiers de l'application installable, briques de `rayanem-dev/lib` (copiées sans modification dans `public/assets/` ; `qrcode.js` vient de Mahd).
- `src/` : base (tables `s<id>_…` par société), connexion, traductions, commandes. `views/` : un écran par fichier.
- Écart avec le modèle du cahier : la catégorie est un champ de l'article et chaque article a une seule unité de vente avec son coefficient.

## Tester

`SILA_CONFIG=<config d'une base de test VIDE> node tests/parcours.js` (PHP, MySQL, Playwright). Le parcours couvre les rôles, l'isolation entre sociétés, les trois langues, clair / sombre, 390 px et ordinateur, et les chevauchements de boutons flottants.
