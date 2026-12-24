<?php
declare(strict_types=1);
// Base : tables de l'éditeur (communes) et tables propres à chaque société (préfixe s<id>_).

function db(): PDO {
    static $pdo;
    if (!$pdo) {
        $c = $GLOBALS['cfg'];
        $pdo = new PDO("mysql:host={$c['db_host']};dbname={$c['db_name']};charset=utf8mb4", $c['db_user'], $c['db_pass'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]);
        $pdo->exec("SET time_zone = '" . date('P') . "'");
    }
    return $pdo;
}
function q(string $sql, array $p = []): PDOStatement { $st = db()->prepare($sql); $st->execute($p); return $st; }
function row(string $sql, array $p = []): ?array { return q($sql, $p)->fetch() ?: null; }
function rows(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function val(string $sql, array $p = []) { $v = q($sql, $p)->fetchColumn(); return $v === false ? null : $v; }

/** Nom de table de la société courante. Le préfixe vient d'un entier : jamais d'une saisie. */
function tb(string $nom, ?int $societe = null): string {
    $id = $societe ?? (int)($_SESSION['societe'] ?? $GLOBALS['societe_id'] ?? 0);   // API : société de la clé
    if ($id < 1) throw new RuntimeException('Aucune société en session');
    return "s{$id}_{$nom}";
}

/** Toutes les tables d'une société (sauvegardes et remise à zéro de la démonstration). */
const TABLES_SOCIETE = ['utilisateurs', 'tarifs', 'articles', 'tarif_lignes', 'detaillants', 'commandes', 'commande_lignes', 'depots', 'mouvements_stock', 'receptions', 'bons_livraison', 'bl_lignes', 'credit', 'reglements', 'ecritures_client', 'relances', 'deblocages', 'mouvements_externes', 'visites', 'objectifs'];

function mettre_a_niveau(): void {
    creer_tables_editeur();
    foreach (rows('SELECT id FROM societes') as $s) creer_tables_societe((int)$s['id']);
}

function creer_tables_editeur(): void {
    $o = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';
    db()->exec("CREATE TABLE IF NOT EXISTS editeurs (id INT AUTO_INCREMENT PRIMARY KEY, identifiant VARCHAR(60) NOT NULL UNIQUE, mot_de_passe VARCHAR(255) NOT NULL) $o");
    db()->exec("CREATE TABLE IF NOT EXISTS societes (id INT AUTO_INCREMENT PRIMARY KEY, code VARCHAR(30) NOT NULL UNIQUE, nom VARCHAR(120) NOT NULL, active TINYINT NOT NULL DEFAULT 1, remise_max DECIMAL(5,2) NOT NULL DEFAULT 0, creee_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP) $o");
    // Colonnes ajoutées après la première version (mise à niveau sans perte).
    $presentes = array_column(rows('SELECT COLUMN_NAME AS c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?', ['societes']), 'c');
    foreach (['contact_email' => 'VARCHAR(160) NULL', 'licence_type' => "VARCHAR(10) NOT NULL DEFAULT 'autre'", 'licence_debut' => 'DATE NULL', 'licence_fin' => 'DATE NULL', 'limite_utilisateurs' => 'INT NULL', 'derniere_connexion' => 'DATETIME NULL'] as $c => $type)
        if (!in_array($c, $presentes, true)) db()->exec("ALTER TABLE societes ADD COLUMN $c $type");
    db()->exec("CREATE TABLE IF NOT EXISTS cles_api (cle_id CHAR(16) PRIMARY KEY, societe_id INT NOT NULL, nom VARCHAR(60) NOT NULL, secret CHAR(64) NOT NULL, active TINYINT NOT NULL DEFAULT 1, creee_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP) $o");
    db()->exec("CREATE TABLE IF NOT EXISTS api_nonces (cle_id CHAR(16) NOT NULL, nonce VARCHAR(64) NOT NULL, le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (cle_id, nonce)) $o");
    db()->exec("CREATE TABLE IF NOT EXISTS api_idem (cle_id CHAR(16) NOT NULL, idem VARCHAR(64) NOT NULL, reponse MEDIUMTEXT NOT NULL, PRIMARY KEY (cle_id, idem)) $o");
    db()->exec("CREATE TABLE IF NOT EXISTS invitations (jeton_hash CHAR(64) PRIMARY KEY, societe_id INT NOT NULL, utilisateur_id INT NOT NULL, expire_le DATETIME NOT NULL) $o");
    db()->exec("CREATE TABLE IF NOT EXISTS reglages_editeur (cle VARCHAR(40) PRIMARY KEY, valeur VARCHAR(200) NOT NULL) $o");
    db()->exec("CREATE TABLE IF NOT EXISTS essais_connexion (cle CHAR(64) NOT NULL, le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX (cle, le)) $o");
}

function creer_tables_societe(int $id): void {
    $s = fn(string $n) => tb($n, $id);
    $o = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';
    $sql = [
        "CREATE TABLE IF NOT EXISTS {$s('utilisateurs')} (id INT AUTO_INCREMENT PRIMARY KEY, identifiant VARCHAR(60) NOT NULL UNIQUE, nom VARCHAR(120) NOT NULL, role VARCHAR(20) NOT NULL, mot_de_passe VARCHAR(255) NOT NULL, actif TINYINT NOT NULL DEFAULT 1) $o",
        "CREATE TABLE IF NOT EXISTS {$s('tarifs')} (id INT AUTO_INCREMENT PRIMARY KEY, nom VARCHAR(80) NOT NULL) $o",
        "CREATE TABLE IF NOT EXISTS {$s('articles')} (id INT AUTO_INCREMENT PRIMARY KEY, uuid CHAR(36) NOT NULL UNIQUE, reference VARCHAR(40) NOT NULL UNIQUE, designation VARCHAR(160) NOT NULL, categorie VARCHAR(80) NOT NULL DEFAULT '', unite VARCHAR(30) NOT NULL, coefficient DECIMAL(12,3) NOT NULL DEFAULT 1, code_barres VARCHAR(40) NOT NULL DEFAULT '', actif TINYINT NOT NULL DEFAULT 1) $o",
        "CREATE TABLE IF NOT EXISTS {$s('tarif_lignes')} (tarif_id INT NOT NULL, article_id INT NOT NULL, prix DECIMAL(12,2) NOT NULL, PRIMARY KEY (tarif_id, article_id)) $o",
        "CREATE TABLE IF NOT EXISTS {$s('detaillants')} (id INT AUTO_INCREMENT PRIMARY KEY, uuid CHAR(36) NOT NULL UNIQUE, nom VARCHAR(120) NOT NULL, telephone VARCHAR(30) NOT NULL DEFAULT '', adresse VARCHAR(200) NOT NULL DEFAULT '', tarif_id INT NULL, commercial_id INT NULL, jeton CHAR(48) NULL UNIQUE, code_hash VARCHAR(255) NULL, actif TINYINT NOT NULL DEFAULT 1) $o",
        "CREATE TABLE IF NOT EXISTS {$s('commandes')} (id INT AUTO_INCREMENT PRIMARY KEY, uuid CHAR(36) NOT NULL UNIQUE, detaillant_id INT NOT NULL, saisie_par INT NULL, statut VARCHAR(20) NOT NULL DEFAULT 'envoyee', date_souhaitee DATE NULL, note VARCHAR(300) NOT NULL DEFAULT '', motif VARCHAR(200) NOT NULL DEFAULT '', revision INT NOT NULL DEFAULT 1, creee_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX (detaillant_id), INDEX (statut)) $o",
        "CREATE TABLE IF NOT EXISTS {$s('commande_lignes')} (id INT AUTO_INCREMENT PRIMARY KEY, commande_id INT NOT NULL, article_id INT NOT NULL, designation VARCHAR(160) NOT NULL, unite VARCHAR(30) NOT NULL, coefficient DECIMAL(12,3) NOT NULL, quantite DECIMAL(12,3) NOT NULL, prix_unitaire DECIMAL(12,2) NOT NULL, remise DECIMAL(5,2) NOT NULL DEFAULT 0, INDEX (commande_id)) $o",
        "CREATE TABLE IF NOT EXISTS {$s('depots')} (id INT AUTO_INCREMENT PRIMARY KEY, nom VARCHAR(80) NOT NULL) $o",
        "CREATE TABLE IF NOT EXISTS {$s('mouvements_stock')} (id INT AUTO_INCREMENT PRIMARY KEY, depot_id INT NOT NULL DEFAULT 1, article_id INT NOT NULL, quantite DECIMAL(12,3) NOT NULL, type VARCHAR(20) NOT NULL, origine_id INT NULL, motif VARCHAR(200) NOT NULL DEFAULT '', par INT NOT NULL, le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX (article_id), INDEX (le)) $o",
        "CREATE TABLE IF NOT EXISTS {$s('receptions')} (id INT AUTO_INCREMENT PRIMARY KEY, depot_id INT NOT NULL DEFAULT 1, fournisseur VARCHAR(120) NOT NULL DEFAULT '', piece VARCHAR(60) NOT NULL DEFAULT '', par INT NOT NULL, le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP) $o",
        "CREATE TABLE IF NOT EXISTS {$s('bons_livraison')} (id INT AUTO_INCREMENT PRIMARY KEY, uuid CHAR(36) NOT NULL UNIQUE, commande_id INT NOT NULL, statut VARCHAR(20) NOT NULL DEFAULT 'prepare', prepare_par INT NOT NULL, prepare_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, expedie_le DATETIME NULL, livre_le DATETIME NULL, receptionnaire VARCHAR(120) NOT NULL DEFAULT '', INDEX (commande_id)) $o",
        "CREATE TABLE IF NOT EXISTS {$s('bl_lignes')} (id INT AUTO_INCREMENT PRIMARY KEY, bl_id INT NOT NULL, commande_ligne_id INT NOT NULL, quantite DECIMAL(12,3) NOT NULL, quantite_livree DECIMAL(12,3) NULL, INDEX (bl_id)) $o",
        "CREATE TABLE IF NOT EXISTS {$s('credit')} (detaillant_id INT PRIMARY KEY, plafond DECIMAL(12,2) NULL, delai_jours INT NULL) $o",
        "CREATE TABLE IF NOT EXISTS {$s('reglements')} (id INT AUTO_INCREMENT PRIMARY KEY, detaillant_id INT NOT NULL, montant DECIMAL(12,2) NOT NULL, mode VARCHAR(20) NOT NULL, reference VARCHAR(60) NOT NULL DEFAULT '', contre INT NULL UNIQUE, par INT NOT NULL, le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX (detaillant_id)) $o",
        "CREATE TABLE IF NOT EXISTS {$s('ecritures_client')} (id INT AUTO_INCREMENT PRIMARY KEY, detaillant_id INT NOT NULL, type VARCHAR(20) NOT NULL, montant DECIMAL(12,2) NOT NULL, commande_id INT NULL UNIQUE, reglement_id INT NULL UNIQUE, echeance DATE NULL, le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX (detaillant_id)) $o",
        "CREATE TABLE IF NOT EXISTS {$s('relances')} (id INT AUTO_INCREMENT PRIMARY KEY, detaillant_id INT NOT NULL, note VARCHAR(200) NOT NULL, par INT NOT NULL, le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX (detaillant_id)) $o",
        "CREATE TABLE IF NOT EXISTS {$s('mouvements_externes')} (ref VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY, empreinte CHAR(64) NOT NULL, mouvement_id INT NOT NULL UNIQUE, annule VARCHAR(64) NULL) $o",
        "CREATE TABLE IF NOT EXISTS {$s('visites')} (id INT AUTO_INCREMENT PRIMARY KEY, detaillant_id INT NOT NULL, commercial_id INT NOT NULL, prevue DATE NOT NULL, faite_le DATETIME NULL, resultat VARCHAR(20) NULL, motif VARCHAR(200) NOT NULL DEFAULT '', lat DECIMAL(9,6) NULL, lng DECIMAL(9,6) NULL, precision_m INT NULL, INDEX (commercial_id, prevue)) $o",
        "CREATE TABLE IF NOT EXISTS {$s('objectifs')} (commercial_id INT NOT NULL, mois CHAR(7) NOT NULL, visites INT NULL, commandes INT NULL, ca DECIMAL(12,2) NULL, encaissements DECIMAL(12,2) NULL, PRIMARY KEY (commercial_id, mois)) $o",
        "CREATE TABLE IF NOT EXISTS {$s('deblocages')} (commande_id INT PRIMARY KEY, depassement DECIMAL(12,2) NOT NULL, par INT NOT NULL, le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP) $o",
    ];
    foreach ($sql as $x) db()->exec($x);
    db()->exec("INSERT IGNORE INTO {$s('depots')} (id, nom) VALUES (1, 'Dépôt')");
}
