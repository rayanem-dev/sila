<?php
$T = tb('detaillants'); $gerant = $moi['role'] === 'gerant';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$gerant) { http_response_code(403); exit('403'); }
    if (post('nom') === '') flash('champs_invalides', 'err');
    else {
        q("INSERT INTO $T (uuid, nom, telephone) VALUES (?,?,?)", [uuid(), post('nom'), post('telephone')]);
        flash('enregistre'); redirect(url('detaillant', ['id' => db()->lastInsertId()]));
    }
    redirect(url('detaillants'));
}
$liste = $moi['role'] === 'commercial' ? rows("SELECT * FROM $T WHERE commercial_id=? AND actif=1 ORDER BY nom", [$moi['id']]) : rows("SELECT * FROM $T ORDER BY nom");
?>
<h1><?= e(t('detaillants')) ?></h1>
<?php if ($gerant): ?>
<form method="post" class="bloc grille"><?= csrf_field() ?>
  <label><?= e(t('nom')) ?><input name="nom" required maxlength="120"></label><label><?= e(t('telephone')) ?><input name="telephone" type="tel" maxlength="30"></label><button><?= e(t('ajouter')) ?></button>
</form>
<?php endif ?>
<div class="bloc"><?php if (!$liste): ?><p><?= e(t('aucun')) ?></p><?php endif; foreach ($liste as $d): ?>
  <div class="ligne"><div><?= e($d['nom']) ?><small><span dir="ltr"><?= e($d['telephone']) ?></span> <?= e($d['adresse']) ?><?= $d['actif'] ? '' : ' · ' . e(t('inactif')) ?></small></div>
  <?php if ($gerant): ?><a class="btn sec" href="<?= e(url('detaillant', ['id' => $d['id']])) ?>"><?= e(t('modifier')) ?></a>
  <?php elseif ($moi['role'] === 'commercial'): ?><a class="btn sec" href="<?= e(url('nouvelle', ['d' => $d['id']])) ?>"><?= e(t('nouvelle')) ?></a><?php endif ?></div>
<?php endforeach ?></div>
