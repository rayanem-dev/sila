<?php
$lg = langue();
$menu = ['accueil', 'commandes', 'nouvelle', 'visites', 'objectifs', 'preparations', 'comptes', 'echeancier', 'compte', 'stock', 'receptions', 'inventaire', 'echanges', 'catalogue', 'tarifs', 'detaillants', 'utilisateurs', 'reglages', 'sauvegardes', 'societes'];
$v = '?v=' . APP_VERSION;
?><!doctype html>
<html lang="<?= $lg ?>" dir="<?= $lg === 'ar' ? 'rtl' : 'ltr' ?>">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title>Sila · صلة</title>
<link rel="manifest" href="manifest.json"><meta name="theme-color" content="#1565c0">
<link rel="icon" href="icon-192.png"><link rel="apple-touch-icon" href="apple-touch-icon.png">
<link rel="stylesheet" href="assets/themedynamique.css<?= $v ?>"><link rel="stylesheet" href="assets/app.css<?= $v ?>">
</head>
<body data-lang="<?= $lg ?>" data-version="<?= APP_VERSION ?>" data-privacy="<?= e(t('confidentialite')) ?>" data-travail="<?= $moi ? '1' : '' ?>">
<header id="barre">
  <a class="marque" href="<?= e(url()) ?>"><img src="icon-192.png" alt="" width="32" height="32"><strong>Sila · صلة</strong></a>
  <span id="installer"></span>
  <?php if ($moi): ?>
  <span class="qui"><?= e($moi['nom']) ?> · <?= e(t('role_' . $moi['role'])) ?><?= $moi['societe'] ? ' · ' . e($moi['societe']) : '' ?></span>
  <form method="post" action="<?= e(url('logout')) ?>"><?= csrf_field() ?><button class="sec"><?= e(t('deconnexion')) ?></button></form>
  <?php endif ?>
</header>
<?php if ($moi): ?><nav><?php foreach ($menu as $m) if (in_array($m, PAGES[$moi['role']], true) && !($m === 'compte' && $moi['role'] !== 'detaillant')): ?>
  <a href="<?= e(url($m)) ?>"<?= $page === $m ? ' aria-current="page"' : '' ?>><?= e(t($m)) ?></a><?php endif ?></nav><?php endif ?>
<?php if ($moi && ($moi['demo'] ?? false)): ?><form method="post" action="<?= e(url('voir')) ?>" class="demo"><?= csrf_field() ?><span><?= e(t('demo_bandeau')) ?></span>
  <?php foreach (array_merge(array_keys(COMPTES_DEMO), ['detaillant']) as $r): ?><button class="<?= $moi['role'] === $r ? '' : 'sec' ?>" name="role" value="<?= $r ?>"><?= e(t("role_$r")) ?></button><?php endforeach ?></form><?php endif ?>
<?php if ($moi && ($moi['lecture_seule'] ?? false)): ?><p class="flash err"><?= e(t('licence_terminee')) ?></p><?php endif ?>
<main>
<?php foreach ($_SESSION['flash'] ?? [] as [$type, $cle, $extra]): ?><p class="flash <?= e($type) ?>" role="status"><?= e(t($cle)) ?> <?php if ($extra !== ''): ?><strong dir="ltr"><?= e($extra) ?></strong><?php endif ?></p><?php endforeach; unset($_SESSION['flash']) ?>
<?= $contenu ?>
</main>
<?php foreach (['basdepage', 'boutoninstaller', 'naim', 'themedynamique', 'qrcode', 'app'] as $js): ?><script src="assets/<?= $js ?>.js<?= $v ?>"></script>
<?php endforeach ?>
</body>
</html>
