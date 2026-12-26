#!/bin/sh
# Mise en ligne : une base mal configurée doit donner un code court, jamais un secret, et seulement avec la clé.
set -e
cd "$(dirname "$0")/.."
D=$(mktemp -d)
cat > "$D/config.php" <<PHP
<?php return ['db_host'=>'127.0.0.1','db_name'=>'sila_test','db_user'=>'inconnu','db_pass'=>'mot-de-passe-secret','install_key'=>'cle-de-test-0123456789','deploy_token'=>'jeton-de-test-0123456789-0123456789','data_dir'=>'$D'];
PHP
SILA_CONFIG="$D/config.php" php -S 127.0.0.1:8098 -t public > /dev/null 2>&1 &
PID=$!
trap 'kill $PID; rm -rf "$D"' EXIT
sleep 1
u=http://127.0.0.1:8098
r=$(curl -s -X POST --data "" -H "X-Deploy-Token: jeton-de-test-0123456789-0123456789" $u/deploy-migrate.php)
echo "$r" | grep -q 'base_acces_refuse'
r2=$(curl -s -X POST --data "" $u/deploy-migrate.php)
echo "$r2" | grep -qv 'base_'
page=$(curl -s -c "$D/c" $u/install.php)
echo "$page" | grep -q 'Saisissez la clé'
csrf=$(echo "$page" | sed -n 's/.*name="_csrf" value="\([^"]*\)".*/\1/p')
ok=$(curl -s -b "$D/c" --data-urlencode "_csrf=$csrf" --data "cle=cle-de-test-0123456789" $u/install.php)
ko=$(curl -s -b "$D/c" --data-urlencode "_csrf=$csrf" --data "cle=mauvaise" $u/install.php)
echo "$ok" | grep -q 'base_acces_refuse'
! echo "$ko" | grep -q 'base_'
! echo "$r$r2$page$ok$ko" | grep -qE 'mot-de-passe-secret|inconnu@'
echo "diagnostic OK"
