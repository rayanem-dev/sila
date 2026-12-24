<?php
require_once __DIR__ . '/../src/credit.php';
// Gérant et comptable voient tous les détaillants ; le commercial, les siens seulement.
$filtre = $moi['role'] === 'commercial' ? ' WHERE d.commercial_id=?' : ''; $p = $filtre ? [$moi['id']] : [];
$lignes = [];
foreach (rows('SELECT d.id, d.nom FROM ' . tb('detaillants') . " d$filtre", $p) as $d)
    foreach (echeances((int)$d['id']) as $x) $lignes[] = $x + ['det' => (int)$d['id'], 'nom' => $d['nom']];
usort($lignes, fn($a, $b) => [$a['echeance'] ?? '9999-99-99', $a['nom']] <=> [$b['echeance'] ?? '9999-99-99', $b['nom']]);
$regl = rows('SELECT r.*, d.nom, u.nom AS agent FROM ' . tb('reglements') . ' r JOIN ' . tb('detaillants') . ' d ON d.id=r.detaillant_id LEFT JOIN ' . tb('utilisateurs') . " u ON u.id=r.par$filtre ORDER BY r.id DESC LIMIT 100", $p);
?>
<h1><?= e(t('echeancier')) ?></h1>
<div class="bloc"><?php if (!$lignes): ?><p><?= e(t('aucun')) ?></p><?php endif; foreach ($lignes as $x): $retard = $x['echeance'] !== null && $x['echeance'] < date('Y-m-d'); ?>
  <div class="ligne"><div><a href="<?= e(url('compte', ['id' => $x['det']])) ?>"><?= e($x['nom']) ?></a>
    <small><span dir="ltr">CMD-<?= sprintf('%04d', $x['commande_id']) ?></span> · <?= $x['echeance'] ? e(t('echeance')) . ' <span dir="ltr">' . e($x['echeance']) . '</span>' : e(t('sans_echeance')) ?></small>
    <?php if ($retard): ?><small class="manque"><?= e(t('en_retard')) ?></small><?php endif ?></div>
  <strong><?= e(montant(decimal2($x['reste']))) ?></strong></div>
<?php endforeach ?></div>
<h2><?= e(t('reglements_recus')) ?></h2>
<div class="bloc"><?php if (!$regl): ?><p><?= e(t('aucun')) ?></p><?php endif; foreach ($regl as $r): ?>
  <div class="ligne"><div><a href="<?= e(url('recu', ['id' => $r['id']])) ?>"><span dir="ltr">R-<?= sprintf('%04d', $r['id']) ?></span></a> · <?= e($r['nom']) ?>
    <small><span dir="ltr"><?= e(substr($r['le'], 0, 16)) ?></span> · <?= e(t($r['contre'] ? 'ec_contrepassation' : 'mode_' . $r['mode'])) ?> · <?= e($r['agent'] ?? '') ?></small></div>
  <strong><?= e(montant($r['montant'])) ?></strong></div>
<?php endforeach ?></div>
