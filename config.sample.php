<?php
// Copier en config.php (jamais dans le dépôt) et renseigner.
return [
    'db_host' => 'localhost',
    'db_name' => 'sila',
    'db_user' => '',
    'db_pass' => '',
    'install_key' => '',   // clé longue et aléatoire, demandée une seule fois par install.php
    'timezone' => 'Africa/Algiers',
    'base_url' => 'https://sila.jawladev.com',
    'jawla_admin_key' => '',   // 32 caractères au moins ; la même dans la console JawlaDev
    'backup_key' => '',        // chiffrement des sauvegardes, 32 caractères au moins
    'deploy_token' => '',      // mise à niveau après publication
    'debug' => false,
];
