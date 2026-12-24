<?php
require_once __DIR__ . '/../src/terrain.php';
$gerant = $moi['role'] === 'gerant';
$mois = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', get('mois')) ? get('mois') : date('Y-m');
$ici = url('objectifs', ['mois' => $mois]);
$O = tb('objectifs'); $U = tb('utilisateurs');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = val("SELECT id FROM $U WHERE id=? AND role='commercial'", [(int)post('commercial')]);
    $v = []; $ok = $gerant && $u;
    foreach (['visites', 'commandes'] as $k) { $x = post($k); if ($x !== '' && !preg_match('/^\d{1,5}$/', $x)) $ok = false; $v[] = $x === '' ? null : (int)$x; }
    foreach (['ca', 'encaissements'] as $k) { $x = post($k) === '' ? null : decimal_in(post($k)); if (post($k) !== '' && ($x === null || (float)$x < 0)) $ok = false; $v[] = $x; }
    if ($ok) { q("REPLACE INTO $O (commercial_id, mois, visites, commandes, ca, encaissements) VALUES (?,?,?,?,?,?)", array_merge([$u, $mois], $v)); flash('enregistre'); }
    else flash('champs_invalides', 'err');
    redirect($ici);
}
$equipe = $gerant ? rows("SELECT id, nom FROM $U WHERE role='commercial' AND actif=1 ORDER BY nom") : [['id' => $moi['id'], 'nom' => $moi['nom']]];
$noms = ['visites' => 'visites', 'commandes' => 'commandes', 'ca' => 'montant_commandes', 'encaissements' => 'encaissements'];
?>
<h1><?= e(t('objectifs')) ?></h1>
<form method="get" class="bloc grille"><input type="hidden" name="p" value="objectifs"><label><?= e(t('mois')) ?><input type="month" name="mois" value="<?= e($mois) ?>"></label><button class="sec"><?= e(t('voir_jour')) ?></button></form>
<?php if (!$equipe): ?><p class="bloc"><?= e(t('aucun')) ?></p><?php endif; foreach ($equipe as $c):
    $o = row("SELECT * FROM $O WHERE commercial_id=? AND mois=?", [$c['id'], $mois]) ?? []; $r = realise((int)$c['id'], $mois); ?>
<div class="bloc">
  <h2><?= e($c['nom']) ?></h2>
  <?php foreach ($noms as $k => $lib): $argent = in_array($k, ['ca', 'encaissements'], true); $but = $o[$k] ?? null; ?>
    <div class="ligne"><div><?= e(t($lib)) ?><?php if ($but !== null && (float)$but > 0): ?><progress max="100" value="<?= (int)min(100, (float)$r[$k] * 100 / (float)$but) ?>"></progress><?php endif ?></div>
    <strong><?= e($argent ? montant($r[$k]) : (string)$r[$k]) ?><?= $but === null ? '' : ' / ' . e($argent ? montant($but) : (string)$but) ?></strong></div>
  <?php endforeach ?>
  <?php if ($gerant): ?>
  <form method="post" action="<?= e($ici) ?>" class="grille"><?= csrf_field() ?><input type="hidden" name="commercial" value="<?= (int)$c['id'] ?>">
    <?php foreach ($noms as $k => $lib): ?><label><?= e(t($lib)) ?><input name="<?= $k ?>" inputmode="decimal" value="<?= e($o[$k] ?? '') ?>"></label><?php endforeach ?>
    <button><?= e(t('fixer_objectifs')) ?></button>
  </form>
  <?php endif ?>
</div>
<?php endforeach ?>
