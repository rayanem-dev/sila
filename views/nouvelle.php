<?php
require_once __DIR__ . '/../src/terrain.php';
$d = detaillant_permis($moi, (int)(post('d') ?: get('d')));
if ($d && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $r = enregistrer_commande($moi, $d, (array)($_POST['q'] ?? []), (array)($_POST['r'] ?? []), post('date'), post('note'));
    if (is_int($r)) { flash('commande_envoyee'); redirect(url('commande', ['id' => $r])); }
    flash($r, 'err'); $_SESSION['saisie'] = $_POST; redirect(url('nouvelle', ['d' => $d['id']]));
}
$s = $_SESSION['saisie'] ?? []; unset($_SESSION['saisie']);
$propose = $d ? reassort((int)$d['id']) : [];
if (get('reassort') === '1' && !$s) $s = ['q' => $propose];
?>
<h1><?= e(t('nouvelle')) ?></h1>
<?php if (!$d):
    $liste = $moi['role'] === 'commercial' ? rows('SELECT id, nom FROM ' . tb('detaillants') . ' WHERE actif=1 AND commercial_id=? ORDER BY nom', [$moi['id']]) : rows('SELECT id, nom FROM ' . tb('detaillants') . ' WHERE actif=1 ORDER BY nom'); ?>
  <?php if (!$liste): ?><p><?= e(t('aucun')) ?></p><?php else: ?>
  <form method="get" class="bloc seul"><input type="hidden" name="p" value="nouvelle">
    <label><?= e(t('choisir_detaillant')) ?><select name="d"><?php foreach ($liste as $x): ?><option value="<?= (int)$x['id'] ?>"><?= e($x['nom']) ?></option><?php endforeach ?></select></label>
    <button><?= e(t('choisir')) ?></button>
  </form>
  <?php endif ?>
<?php else: $arts = articles_tarifes($d); $remise = $moi['role'] !== 'detaillant' && ($moi['role'] === 'gerant' || (float)$moi['remise_max'] > 0); ?>
  <p><?= e($d['nom']) ?></p>
  <?php if ($propose && get('reassort') !== '1'): ?><p><a class="btn sec" href="<?= e(url('nouvelle', ['d' => $d['id'], 'reassort' => '1'])) ?>"><?= e(t('reassort')) ?></a></p>
  <?php elseif (get('reassort') === '1'): ?><p class="discret"><?= e(t('reassort_aide')) ?></p><?php endif ?>
  <?php if (!$arts): ?><p class="flash err"><?= e(t('sans_tarif')) ?></p><?php else: ?>
  <form method="post" action="<?= e(url('nouvelle')) ?>"><?= csrf_field() ?><input type="hidden" name="d" value="<?= (int)$d['id'] ?>">
    <div class="bloc"><?php foreach ($arts as $id => $a): ?>
      <div class="ligne"><div><?= e($a['designation']) ?><small><?= e($a['unite']) ?> × <?= e(qte($a['coefficient'])) ?> · <?= e(montant($a['prix'])) ?></small></div>
      <div class="ligne"><label><?= e(t('quantite')) ?><input name="q[<?= $id ?>]" inputmode="decimal" value="<?= e($s['q'][$id] ?? '') ?>"></label>
      <?php if ($remise): ?><label><?= e(t('remise')) ?><input name="r[<?= $id ?>]" inputmode="decimal" value="<?= e($s['r'][$id] ?? '') ?>"></label><?php endif ?></div></div>
    <?php endforeach ?></div>
    <div class="bloc grille">
      <label><?= e(t('date_souhaitee')) ?><input type="date" name="date" value="<?= e($s['date'] ?? '') ?>"></label>
      <label><?= e(t('note')) ?><input name="note" maxlength="300" value="<?= e($s['note'] ?? '') ?>"></label>
      <button><?= e(t('envoyer')) ?></button>
    </div>
  </form>
  <?php endif ?>
<?php endif ?>
