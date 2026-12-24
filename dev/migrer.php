<?php
// Après une mise à jour : met les tables à niveau. En ligne de commande : php dev/migrer.php
if (PHP_SAPI !== 'cli') exit;
require __DIR__ . '/../src/bootstrap.php';
mettre_a_niveau();
echo "Tables à jour.\n";
