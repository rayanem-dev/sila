<?php
require_once __DIR__ . '/../src/credit.php';
require_once __DIR__ . '/../src/stock.php';
$det = detaillant_permis($moi, (int)get('id'));
if (!$det && in_array($moi['role'], ['gerant', 'comptable'], true)) $det = row('SELECT * FROM ' . tb('detaillants') . ' WHERE id=?', [(int)get('id')]);   // compte d'un détaillant désactivé
if (!$det) redirect(url($moi['role'] === 'detaillant' ? 'accueil' : 'comptes'));
$id = (int)$det['id']; $ici = url('compte', ['id' => $id]);
$encaisse = in_array($moi['role'], ['gerant', 'comptable', 'commercial'], true);
$corrige = in_array($moi['role'], ['gerant', 'comptable'], true);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post('action');
    if ($action === 'regler' && $encaisse) {
        $m = decimal_in(post('montant'));
        if ($m === null || centimes($m) <= 0 || !in_array(post('mode'), MODES_REGLEMENT, true)) flash('champs_invalides', 'err');
        elseif (($_SESSION['jeton_reglement'] ?? '') !== post('jeton')) flash('deja_traitee', 'err');   // double envoi
        else { unset($_SESSION['jeton_reglement']); $r = regler($id, centimes($m), post('mode'), post('reference'), $moi['id']); flash('enregistre'); redirect(url('recu', ['id' => $r])); }
    } elseif ($action === 'contrepasser' && $corrige) {
        $r = row('SELECT * FROM ' . tb('reglements') . ' WHERE id=? AND detaillant_id=? AND contre IS NULL', [(int)post('reglement'), $id]);
        if (!$r || val('SELECT 1 FROM ' . tb('reglements') . ' WHERE contre=?', [$r['id']])) flash('deja_traitee', 'err');
        else { regler($id, -centimes($r['montant']), $r['mode'], $r['reference'], $moi['id'], (int)$r['id']); flash('enregistre'); }
    } elseif ($action === 'relance' && $corrige && post('note') !== '') {
        q('INSERT INTO ' . tb('relances') . ' (detaillant_id, note, par) VALUES (?,?,?)', [$id, mb_substr(post('note'), 0, 200), $moi['id']]); flash('enregistre');
    } else flash('champs_invalides', 'err');
    redirect($ici);
}
$_SESSION['jeton_reglement'] ??= bin2hex(random_bytes(12));
$cr = row('SELECT * FROM ' . tb('credit') . ' WHERE detaillant_id=?', [$id]);
$ecr = rows('SELECT e.*, r.contre, (SELECT COUNT(*) FROM ' . tb('reglements') . ' x WHERE x.contre=r.id) AS annule FROM ' . tb('ecritures_client') . ' e LEFT JOIN ' . tb('reglements') . ' r ON r.id=e.reglement_id WHERE e.detaillant_id=? ORDER BY e.id DESC LIMIT 200', [$id]);
?>
<h1><?= e(t('compte')) ?> · <?= e($det['nom']) ?></h1>
<div class="cartes">
  <div class="carte"><b><?= e(montant(decimal2(encours($id)))) ?></b><?= e(t('solde')) ?></div>
  <div class="carte"><b><?= e(montant(decimal2(echu($id)))) ?></b><?= e(t('en_retard')) ?></div>
  <div class="carte"><b><?= e(montant($cr['plafond'] ?? null)) ?></b><?= e(t('plafond')) ?></div>
</div>
<?php if ($encaisse): ?>
<form method="post" class="bloc grille sans-impression"><?= csrf_field() ?><input type="hidden" name="action" value="regler"><input type="hidden" name="jeton" value="<?= e($_SESSION['jeton_reglement']) ?>">
  <label><?= e(t('montant_regle')) ?> (DA)<input name="montant" inputmode="decimal" required></label>
  <label><?= e(t('mode')) ?><select name="mode"><?php foreach (MODES_REGLEMENT as $m): ?><option value="<?= $m ?>"><?= e(t("mode_$m")) ?></option><?php endforeach ?></select></label>
  <label><?= e(t('reference_reglement')) ?><input name="reference" maxlength="60"></label>
  <button><?= e(t('encaisser')) ?></button>
</form>
<?php endif ?>
<h2><?= e(t('releve')) ?></h2>
<p class="discret seulement-impression"><?= e($moi['societe']) ?> · <span dir="ltr"><?= e(date('Y-m-d')) ?></span></p>
<div class="bloc"><?php $apres = encours($id); if (!$ecr): ?><p><?= e(t('aucun')) ?></p><?php endif; foreach ($ecr as $x): ?>
  <div class="ligne"><div><?= e(t('ec_' . $x['type'])) ?><?php if ($x['commande_id']): ?> <span dir="ltr">CMD-<?= sprintf('%04d', $x['commande_id']) ?></span><?php endif ?>
    <small><span dir="ltr"><?= e(substr($x['le'], 0, 16)) ?></span><?php if ($x['echeance']): ?> · <?= e(t('echeance')) ?> <span dir="ltr"><?= e($x['echeance']) ?></span><?php endif ?></small></div>
    <div><strong><?= e(montant($x['montant'])) ?></strong><small><?= e(t('solde_apres')) ?> <?= e(montant(decimal2($apres))) ?></small><?php $apres -= centimes($x['montant']) ?>
    <?php if ($x['reglement_id']): ?> <a href="<?= e(url('recu', ['id' => $x['reglement_id']])) ?>"><?= e(t('recu')) ?></a>
      <?php if ($corrige && $x['type'] === 'reglement' && !$x['annule']): ?><form method="post" style="display:inline" class="sans-impression"><?= csrf_field() ?><input type="hidden" name="action" value="contrepasser"><input type="hidden" name="reglement" value="<?= (int)$x['reglement_id'] ?>"><button class="sec"><?= e(t('contrepasser')) ?></button></form><?php endif ?>
    <?php endif ?></div></div>
<?php endforeach ?></div>
<p class="sans-impression"><button type="button" id="imprimer" class="sec"><?= e(t('imprimer')) ?></button></p>
<?php if ($moi['role'] !== 'detaillant'): ?>
<div class="sans-impression">
<h2><?= e(t('relances')) ?></h2>
<?php if ($corrige): ?><form method="post" class="bloc grille"><?= csrf_field() ?><input type="hidden" name="action" value="relance"><label><?= e(t('note')) ?><input name="note" maxlength="200" required></label><button class="sec"><?= e(t('noter_relance')) ?></button></form><?php endif ?>
<div class="bloc"><?php $rel = rows('SELECT * FROM ' . tb('relances') . ' WHERE detaillant_id=? ORDER BY id DESC LIMIT 50', [$id]); if (!$rel): ?><p><?= e(t('aucun')) ?></p><?php endif; foreach ($rel as $x): ?>
  <div class="ligne"><div><?= e($x['note']) ?><small dir="ltr"><?= e(substr($x['le'], 0, 16)) ?></small></div></div>
<?php endforeach ?></div>
</div>
<?php endif ?>
