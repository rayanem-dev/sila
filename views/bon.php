<?php
// Bon de livraison (identifié par la commande). Aucun prix : il suit la marchandise.
require_once __DIR__ . '/../src/livraison.php';
$c = commande_visible($moi, (int)get('id'));
if ($moi['role'] === 'preparateur') $c = row('SELECT c.*, d.nom AS detaillant FROM ' . tb('commandes') . ' c JOIN ' . tb('detaillants') . ' d ON d.id=c.detaillant_id WHERE c.id=?', [(int)get('id')]);
$bl = $c ? bl_de((int)$c['id']) : null;
if (!$bl) redirect(url(in_array('commandes', PAGES[$moi['role']], true) ? 'commandes' : 'preparations'));
$confirme = in_array($moi['role'], ['gerant', 'depot'], true) && $bl['statut'] === 'expedie';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$confirme) { http_response_code(403); exit('403'); }
    $r = confirmer_livraison((int)$c['id'], (array)($_POST['q'] ?? []), post('receptionnaire'), $moi['id']);
    flash($r, $r === 'enregistre' ? 'ok' : 'err');
    redirect(url('bon', ['id' => $c['id']]));
}
$d = row('SELECT * FROM ' . tb('detaillants') . ' WHERE id=?', [$c['detaillant_id']]);
$lignes = rows('SELECT b.*, l.designation, l.unite FROM ' . tb('bl_lignes') . ' b JOIN ' . tb('commande_lignes') . ' l ON l.id=b.commande_ligne_id WHERE b.bl_id=? ORDER BY l.id', [$bl['id']]);
?>
<h1><?= e(t('bon_livraison')) ?> <span dir="ltr">BL-<?= sprintf('%04d', $bl['id']) ?></span></h1>
<div class="bloc">
  <p><strong><?= e($moi['societe']) ?></strong> → <strong><?= e($d['nom']) ?></strong><br><span class="discret"><?= e($d['adresse']) ?> <span dir="ltr"><?= e($d['telephone']) ?></span></span></p>
  <p class="discret"><?= e(t('commande')) ?> <span dir="ltr">CMD-<?= sprintf('%04d', $c['id']) ?></span> · <?= e(t('bl_' . $bl['statut'])) ?> · <span dir="ltr"><?= e(substr($bl['livre_le'] ?? $bl['expedie_le'] ?? $bl['prepare_le'], 0, 16)) ?></span><?= $bl['receptionnaire'] !== '' ? ' · ' . e(t('receptionnaire')) . ' : ' . e($bl['receptionnaire']) : '' ?></p>
  <?php foreach ($lignes as $l): ?>
  <div class="ligne"><div><?= e($l['designation']) ?><small><?= e($l['unite']) ?></small></div>
  <strong><span dir="ltr"><?= e(qte($l['quantite'])) ?></span><?php if ($l['quantite_livree'] !== null): ?> · <?= e(t('livre')) ?> : <span dir="ltr"><?= e(qte($l['quantite_livree'])) ?></span><?php endif ?></strong></div>
  <?php endforeach ?>
  <p class="signature"><?= e(t('signature')) ?> :</p>
</div>
<p class="sans-impression"><button type="button" id="imprimer" class="sec"><?= e(t('imprimer')) ?></button></p>
<?php if ($confirme): ?>
<form method="post" class="bloc sans-impression"><?= csrf_field() ?><h2><?= e(t('confirmer_livraison')) ?></h2>
  <?php foreach ($lignes as $l): ?><label><?= e($l['designation']) ?><input name="q[<?= (int)$l['id'] ?>]" inputmode="decimal" value="<?= e(qte($l['quantite'])) ?>" required></label><?php endforeach ?>
  <label><?= e(t('receptionnaire')) ?><input name="receptionnaire" maxlength="120"></label>
  <button><?= e(t('confirmer_livraison')) ?></button>
</form>
<?php endif ?>
