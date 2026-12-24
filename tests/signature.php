<?php
// Cas de test publié par Jard (docs/FORMAT-INVENTAIRE.md) : php tests/signature.php
require __DIR__ . '/../src/api_inventaire.php';
$s = signature_jd('cle-de-test-publique-ne-pas-utiliser', 'POST', '/api/v1/inventaire', '1800000000', '0123456789abcdef', '{"format":"jard.inventaire","version":"1.0"}');
if ($s !== '58ba4b5ed1c4dc81030589ecea6a04d5cbb3faaea37bc28aeb05f0a7c238e778') { fwrite(STDERR, "signature différente : $s\n"); exit(1); }
echo "signature OK\n";
