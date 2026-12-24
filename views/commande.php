<?php
require_once __DIR__ . '/../src/commandes.php';
$c = commande_visible($moi, (int)get('id'));
if (!$c) redirect(url('commandes'));
$ici = url('commande', ['id' => $c['id']]);
// Qui peut quoi : le gérant valide, refuse ou annule ; le commercial et le détaillant annulent une commande encore à valider.
$permis = [];
if ($c['statut'] === 'envoyee') $permis = $moi['role'] === 'gerant' ? ['validee', 'refusee', 'annulee'] : (in_array($moi['role'], ['commercial', 'detaillant'], true) ? ['annulee'] : []);
elseif ($c['statut'] === 'validee' && $moi['role'] === 'gerant') $permis = ['annulee'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vers = post('vers');
    $n = in_array($vers, $permis, true)
        ? q('UPDATE ' . tb('commandes') . ' SET statut=?, motif=?, revision=revision+1 WHERE id=? AND statut=?', [$vers, mb_substr(post('motif'), 0, 200), $c['id'], $c['statut']])->rowCount() : 0;
    flash($n ? 'enregistre' : 'deja_traitee', $n ? 'ok' : 'err');
    redirect($ici);
}
$lignes = rows('SELECT l.*, ' . sql_total() . ' AS total FROM ' . tb('commande_lignes') . ' l WHERE l.commande_id=? GROUP BY l.id ORDER BY l.id', [$c['id']]);
$total = val('SELECT ' . sql_total() . ' FROM ' . tb('commande_lignes') . ' l WHERE l.commande_id=?', [$c['id']]);
?>
<h1><?= e(t('commande')) ?> <span dir="ltr">CMD-<?= sprintf('%04d', $c['id']) ?></span></h1>
<div class="bloc">
  <p><strong><?= e($c['detaillant']) ?></strong> · <?= e(t('st_' . $c['statut'])) ?><br>
  <span class="discret"><?= e(t('saisie_par')) ?> <?= e($c['saisie_par'] ? $c['auteur'] : t('le_detaillant')) ?> · <span dir="ltr"><?= e(substr($c['creee_le'], 0, 16)) ?></span></span></p>
  <?php if ($c['date_souhaitee']): ?><p><?= e(t('date_souhaitee')) ?> : <span dir="ltr"><?= e($c['date_souhaitee']) ?></span></p><?php endif ?>
  <?php if ($c['note'] !== ''): ?><p><?= e(t('note')) ?> : <?= e($c['note']) ?></p><?php endif ?>
  <?php if ($c['motif'] !== ''): ?><p><?= e(t('motif')) ?> : <?= e($c['motif']) ?></p><?php endif ?>
  <?php foreach ($lignes as $l): ?>
  <div class="ligne"><div><?= e($l['designation']) ?><small><span dir="ltr"><?= e(qte($l['quantite'])) ?></span> <?= e($l['unite']) ?> × <?= e(montant($l['prix_unitaire'])) ?><?= (float)$l['remise'] > 0 ? ' · ' . e(t('remise')) . ' ' . e(qte($l['remise'])) : '' ?></small></div><strong><?= e(montant($l['total'])) ?></strong></div>
  <?php endforeach ?>
  <div class="ligne"><strong><?= e(t('total')) ?></strong><strong><?= e(montant($total)) ?></strong></div>
</div>
<?php if ($permis): ?>
<form method="post" class="bloc"><?= csrf_field() ?>
  <?php if ($moi['role'] === 'gerant'): ?><label><?= e(t('motif')) ?><input name="motif" maxlength="200"></label><?php endif ?>
  <?php foreach ($permis as $v): ?><button name="vers" value="<?= $v ?>"<?= $v === 'validee' ? '' : ' class="sec"' ?>><?= e(t(['validee' => 'valider', 'refusee' => 'refuser', 'annulee' => 'annuler'][$v])) ?></button> <?php endforeach ?>
</form>
<?php endif ?>
