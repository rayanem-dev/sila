<?php
require_once __DIR__ . '/../src/credit.php';
$r = row('SELECT * FROM ' . tb('reglements') . ' WHERE id=?', [(int)get('id')]);
$det = $r ? detaillant_permis($moi, (int)$r['detaillant_id']) : null;
if ($r && in_array($moi['role'], ['gerant', 'comptable'], true)) $det = row('SELECT * FROM ' . tb('detaillants') . ' WHERE id=?', [$r['detaillant_id']]);
if (!$r || !$det || (int)$det['id'] !== (int)$r['detaillant_id']) redirect(url($moi['role'] === 'detaillant' ? 'accueil' : 'comptes'));
?>
<h1><?= e(t('recu')) ?> <span dir="ltr">R-<?= sprintf('%04d', $r['id']) ?></span></h1>
<div class="bloc">
  <p><strong><?= e($moi['societe']) ?></strong> ← <strong><?= e($det['nom']) ?></strong></p>
  <p><?= e(t($r['contre'] ? 'ec_contrepassation' : 'ec_reglement')) ?> : <strong><?= e(montant($r['montant'])) ?></strong><br>
  <?= e(t('mode')) ?> : <?= e(t('mode_' . $r['mode'])) ?> <?= e($r['reference']) ?><br><span dir="ltr"><?= e(substr($r['le'], 0, 16)) ?></span></p>
  <p class="signature"><?= e(t('signature_recu')) ?> :</p>
</div>
<p class="sans-impression"><button type="button" id="imprimer" class="sec"><?= e(t('imprimer')) ?></button> <a class="btn sec" href="<?= e(url('compte', ['id' => $det['id']])) ?>"><?= e(t('compte')) ?></a></p>
