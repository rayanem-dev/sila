<?php
// En développement, le code est à côté de public/. Après déploiement FTPS, il est dans _prive/ (accès web refusé).
defined('SILA_RACINE') || define('SILA_RACINE', is_dir(__DIR__ . '/_prive') ? __DIR__ . '/_prive' : dirname(__DIR__));
