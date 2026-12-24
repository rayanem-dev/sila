<?php
require_once __DIR__ . '/../src/commandes.php';
$w = ['1=1']; $p = [];
if ($moi['role'] === 'detaillant') { $w[] = 'c.detaillant_id=?'; $p[] = $moi['id']; }
if ($moi['role'] === 'commercial') { $w[] = 'd.commercial_id=?'; $p[] = $moi['id']; }
if (in_array(get('st'), ['envoyee', 'validee', 'en_preparation', 'prete', 'expediee', 'livree', 'livree_partielle', 'refusee', 'annulee'], true)) { $w[] = 'c.statut=?'; $p[] = get('st'); }
$liste = rows('SELECT c.id, c.statut, c.creee_le, d.nom, ' . sql_total() . ' AS total FROM ' . tb('commandes') . ' c JOIN ' . tb('detaillants') . ' d ON d.id=c.detaillant_id JOIN ' . tb('commande_lignes') . ' l ON l.commande_id=c.id WHERE ' . implode(' AND ', $w) . ' GROUP BY c.id, c.statut, c.creee_le, d.nom ORDER BY c.id DESC LIMIT 200', $p);
?>
<h1><?= e(t('commandes')) ?></h1>
<div class="bloc"><?php if (!$liste): ?><p><?= e(t('aucun')) ?></p><?php endif; foreach ($liste as $c): ?>
  <div class="ligne"><div><a href="<?= e(url('commande', ['id' => $c['id']])) ?>"><span dir="ltr">CMD-<?= sprintf('%04d', $c['id']) ?></span></a> · <?= e($c['nom']) ?><small><span dir="ltr"><?= e(substr($c['creee_le'], 0, 16)) ?></span> · <?= e(t('st_' . $c['statut'])) ?></small></div>
  <strong><?= e(montant($c['total'])) ?></strong></div>
<?php endforeach ?></div>
