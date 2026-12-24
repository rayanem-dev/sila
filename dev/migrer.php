<?php
// Après une mise à jour : crée les tables manquantes de chaque société. En ligne de commande : php dev/migrer.php
if (PHP_SAPI !== 'cli') exit;
require __DIR__ . '/../src/bootstrap.php';
creer_tables_editeur();
foreach (rows('SELECT id FROM societes') as $s) creer_tables_societe((int)$s['id']);
echo "Tables à jour.\n";
