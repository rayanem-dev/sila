# Sila / صلة : cahier des charges

**Statut : cadrage.** Les 12 points du § 10 sont décidés par le propriétaire ; le reste est à confirmer. Aucun développement lourd avant son accord.
Les choix marqués « proposé » ne viennent pas du brief ; les décisions sont numérotées au § 10.

## 1. Objet

Gérer un dépôt de gros et la relation durable entre un grossiste et ses détaillants : catalogue et prix par client, commandes, stock, préparation et bons de livraison, suivi des commerciaux, comptes clients, crédit et recouvrement.

Sila se vend seule. L'intégration avec Madar (distribution et tournées) est facultative.

**Contraintes** (détail dans `docs/NOUVELLE-APPLICATION.md`) : PHP / MySQL multisite, FR (source) / EN / AR (RTL), PWA puis TWA Android, `https://sila.jawladev.com/`, aucune clé dans le dépôt, prix et offres saisis par le propriétaire, aucune donnée réelle dans la démo.

## 2. Vocabulaire

| Terme | Sens |
|---|---|
| Grossiste | Le client de Sila : une société avec un ou plusieurs dépôts |
| Détaillant | Le client du grossiste, avec un ou plusieurs points de vente |
| Commercial | Vendeur de terrain du grossiste |
| Tarif | Liste de prix attribuée à un ou plusieurs détaillants |
| Encours | Ce que le détaillant doit à un instant donné |

## 3. Profils et droits (proposé)

| Profil | Fait | Ne voit pas |
|---|---|---|
| Gérant | Tout : réglages, utilisateurs, prix, crédit, rapports | |
| Responsable dépôt | Réception, stock, préparation, bons de livraison, inventaire | Marges, crédit détaillé |
| Préparateur | Listes de préparation, saisie des quantités préparées | Prix, comptes clients |
| Commercial | Ses clients, visites, commandes, encaissements, objectifs | Clients des autres, prix d'achat |
| Comptable / recouvrement | Comptes, règlements, échéances, relances | Modification du catalogue |
| Détaillant | Son catalogue à ses prix, ses commandes, son solde, ses bons | Tout ce qui concerne les autres |
| Éditeur (console distincte) | Sociétés et licences | Données métier |

La livraison est faite dans Madar ou, sans Madar, confirmée dans Sila par le responsable dépôt. Pas de profil « livreur » dans Sila (décision 6).

## 4. Parcours principaux

### 4.1 Commande

`brouillon → envoyée → validée → en préparation → prête → expédiée → livrée`
Sorties possibles : `refusée`, `annulée`, `livrée partiellement`.

1. Saisie par le commercial (sur place) ou par le détaillant (lien ou QR avec code, un accès par grossiste).
2. Le prix vient du tarif du détaillant et il est **figé** dans la ligne de commande. Le commercial peut accorder une remise, dans le plafond réglé par le gérant.
3. Contrôle du crédit et du stock disponible. Dépassement du plafond : commande bloquée jusqu'au déblocage par le gérant.
4. La validation réserve le stock et, si Madar est lié, envoie la commande.
5. Préparation, puis bon de livraison. La sortie de stock a lieu à l'expédition.
6. La livraison confirmée (quantités réelles) alimente le compte client.

### 4.2 Stock

Réception fournisseur, réservation, préparation, sortie, retour, casse, inventaire avec écarts. Le stock n'est jamais modifié directement : chaque variation est un **mouvement** daté et signé par son auteur.

### 4.3 Crédit et recouvrement

Plafond et délai de paiement par détaillant, relevé de compte, échéances, encaissement par le commercial avec reçu, relances. Un règlement saisi ne se supprime pas : il se contre-passe.

### 4.4 Terrain

Portefeuille par commercial, plan de visites, compte rendu (commande, encaissement, sans suite et motif), objectifs par période. Position GPS à la visite : en option, seulement quand le commercial appuie.

### 4.5 Fidélité

Historique par détaillant et **réassort suggéré**, proposé en première version comme un calcul simple (fréquence et quantités moyennes), modifiable avant envoi.

## 5. Écrans

| Profil | Écrans |
|---|---|
| Commun | Connexion (avec lien discret « Essayer gratuitement » vers la vitrine), mot de passe oublié, langue et thème, aide Naïm |
| Gérant | Tableau de bord, commandes, catalogue, tarifs, détaillants, utilisateurs, objectifs, rapports, réglages, liaison Madar |
| Dépôt | Réceptions, stock, mouvements, inventaire, préparations, bons de livraison, retours |
| Commercial (mobile) | Ma journée, mes clients, fiche client, nouvelle commande, encaissement, compte rendu, mes objectifs |
| Comptable | Comptes clients, règlements, échéancier, relances |
| Détaillant (mobile) | Catalogue, panier, réassort, mes commandes, mon solde, mes bons |
| Éditeur | Sociétés, licences, évaluations |

## 6. Modèle de données multisite (proposé)

Isolation : **des tables par société** (préfixe), comme le permet la règle « ses propres tables ou sa base ». À aligner sur ce que font Mahd et Sijil.

**Tables de l'éditeur (communes)** : `societes`, `licences`, `cles_api`, `journal_admin`.

**Tables de chaque société** :

| Domaine | Tables |
|---|---|
| Accès | `utilisateurs`, `invitations_detaillant`, `journal` |
| Catalogue | `categories`, `articles`, `conditionnements`, `tarifs`, `tarif_lignes` |
| Clients | `detaillants`, `points_vente`, `affectations_commercial` |
| Commandes | `commandes`, `commande_lignes`, `bons_livraison`, `bl_lignes` |
| Stock | `depots`, `fournisseurs`, `receptions`, `reception_lignes`, `mouvements_stock`, `inventaires`, `inventaire_lignes` |
| Crédit | `ecritures_client`, `reglements`, `relances` |
| Terrain | `visites`, `objectifs` |
| Échanges | `echanges_sortants`, `echanges_recus`, `correspondances` |

Règles :
- Chaque objet échangé porte un identifiant stable (UUID) en plus de sa clé interne.
- Montants en décimal exact, jamais en virgule flottante. Devise réglée par société.
- Quantités rattachées à un conditionnement (pièce, carton, palette) avec son coefficient.
- Stock disponible = somme des mouvements moins les réservations.
- Encours = somme des écritures du compte client.

## 7. Échange avec Madar (`jawladev.echange/1`)

Format arbitré par JawlaDev, provisoire jusqu'à confirmation du propriétaire ; nom et version ne changent pas sans son accord. Recopié de `rayanem-dev/madar`, `docs/ECHANGE-SILA.md`, commit `a248343` : toute évolution se fait d'abord là-bas. Sans liaison, Sila fonctionne entièrement seule.

### Transport et signature

`POST /api/echange/v1/messages` chez le destinataire, HTTPS, JSON UTF-8. Une clé par paire (client Sila ↔ client Madar), jamais dans le dépôt.

En-têtes : `X-JD-Cle` (identifiant de la clé), `X-JD-Heure` (secondes Unix, tolérance 300), `X-JD-Idem` (égal à `id`), `X-JD-Signature`.

`X-JD-Signature` = hexadécimal de HMAC-SHA256(clé, `POST\n<chemin>\n<heure>\n<idem>\n<sha256 hex du corps>`). À aligner sur `docs/API-ADMIN-APPS.md` de la vitrine si elle diffère.

Réponses : `200` accepté (ou déjà reçu), `401` signature ou heure, `409` même `id` avec un corps différent, `422` message invalide. Sur erreur réseau ou `5xx`, l'émetteur réessaie avec le même `id`, le même `X-JD-Idem` et le même corps ; seuls `X-JD-Heure` et la signature sont renouvelés.

### Enveloppe

| Champ | Type | |
|---|---|---|
| `format` | `"jawladev.echange/1"` | requis |
| `type` | `commande.validee`, `commande.annulee`, `livraison.planifiee`, `livraison.faite`, `livraison.echec` | requis |
| `id` | UUID du message | requis |
| `emis_le` | date ISO 8601 UTC | requis |
| `commande` | objet commande | requis |
| `livraison` | objet livraison | messages `livraison.*` |

Un champ inconnu est ignoré. Ajouter un champ facultatif garde la version 1 ; tout autre changement passe à la version 2.

### Objets

**commande** : `ref` (UUID stable de Sila, requis), `revision` (entier croissant, facultatif), `date_souhaitee` (AAAA-MM-JJ ou null), `client`, `lignes`, `devise` (`DZD`), `a_encaisser` (booléen), `montant_a_encaisser` (chaîne décimale ou null), `note`.
Pour `commande.annulee` et les messages `livraison.*`, seul `ref` est requis (l'annulation porte aussi `revision`).

**client** : `ref` (requis), `nom` (requis), `adresse`, `tel`, `gps` (`{"lat","lon"}` ou null).

**article** : `ref` (requis), `code_barres`, `nom` (requis). L'identification de stock suivra le format d'inventaire de Jard.

**ligne** : `ligne` (numéro dans la commande, requis), `article`, `quantite` (chaîne décimale), `unite`, `coefficient` (chaîne décimale, facultatif : pièces par unité), `prix_unitaire` (chaîne décimale ; obligatoire sur chaque ligne si `montant_a_encaisser` > 0, sinon facultatif ou null).

**livraison** : `ref` (chez Madar), `date_prevue`, `faite_le`, `statut` (`planifiee`, `livree`, `partielle`, `echec`), `motif` (requis si `echec`), `lignes` (`ligne`, `quantite_livree`, `quantite_rendue`), `encaissement` (`{"montant","mode"}` ou null), `preuve` (`{"signataire","heure","gps"}` ou null ; les images ne sont pas envoyées en v1).

### Règles

- Quantités et montants en chaînes décimales, jamais en nombres à virgule flottante.
- Une commande (`ref`) donne un seul arrêt. Un nouveau `commande.validee` sur la même `ref` la remplace (si elle porte `revision`, seulement avec une révision supérieure) tant que le chargement n'a pas commencé ; ensuite `409`.
- `commande.annulee` après livraison : `409`.
- Clients et articles rapprochés par `ref` ; un inconnu est mis en attente de rapprochement.

### Stock et Jard

Le format d'inventaire universel de Jard est en cours de définition. Jard le rédige (`docs/FORMAT-INVENTAIRE.md` de son dépôt) ; `mouvements_stock` visera ce format ; aucun format concurrent n'est figé ici.

## 8. Exigences communes

- Trois langues sans traduction manquante, RTL, clair / sombre, mobile 390 px.
- Briques de `rayanem-dev/lib` copiées telles quelles : `basdepage`, `boutoninstaller`, `naim`, `themedynamique`.
- Aucun chevauchement de boutons flottants, contrôlé par mesure des rectangles.
- Contrat avec la vitrine : `version.json`, `nouveautes.json`, `naim-kb.json`, `icon-512.png`, en-têtes, route `/jawla-admin/v1/…`, démo fictive remise à zéro chaque nuit.
- Sauvegardes multisites et sauvegarde avant chaque déploiement.
- Kit commercial propre à Sila.

## 9. Lotissement

| Lot | Contenu |
|---|---|
| 1 | Socle multisite, profils, catalogue et tarifs, détaillants, commandes (commercial et détaillant) |
| 2 | Stock, réceptions, préparation, bons de livraison |
| 3 | Comptes clients, crédit, recouvrement |
| 4 | Terrain, objectifs, réassort suggéré |
| 5 | Liaison Madar (format à figer dès le lot 1) |
| 6 | TWA Android, kit commercial, annonce « prête pour la vitrine » |

**Hors périmètre proposé** : comptabilité générale, facturation fiscale, paiement en ligne, mode hors connexion complet, achats fournisseurs au-delà de la réception.

## 10. Décisions du propriétaire (conseils acceptés le 24/12/2026)

1. **Facturation** : bon de livraison au départ ; factures plus tard.
2. **Hors connexion** : pas de prise de commande sans réseau dans la première version.
3. **Détaillant** : lien / QR avec code ; un accès par grossiste.
4. **Dépôts** : un seul à l'écran, base prête pour plusieurs.
5. **Lots et péremption** : plus tard, sauf si les métiers visés (alimentaire, parapharmacie) l'exigent dès le départ.
6. **Livraison sans Madar** : pas de profil livreur ; le responsable dépôt confirme.
7. **Crédit dépassé** : commande bloquée, déblocage possible par le gérant.
8. **GPS** : en option, seulement quand le commercial appuie.
9. **Remises** : permises au commercial, avec un plafond réglé par le gérant.
10. **Devise** : DZD seul au départ.
11. **Ordre des lots** : celui du § 9 (commandes, stock, crédit, terrain, Madar, Android).
12. **Créance avec Madar** : Sila tient le compte client ; Madar remonte seulement l'encaissement.

**Encore ouverts** : confirmation du format d'échange (§ 7), questions Android A et B (`docs/ANDROID.md`), feu vert pour développer le lot 1.
