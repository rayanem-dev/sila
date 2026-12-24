<?php
require_once __DIR__ . '/../src/stock.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $lignes = quantites_saisies((array)($_POST['q'] ?? []));
    if ($lignes === null) flash('champs_invalides', 'err');
    elseif (!$lignes) flash('commande_vide', 'err');
    else {
        en_exclusivite(function () use ($lignes, $moi) {
            q('INSERT INTO ' . tb('receptions') . ' (fournisseur, piece, par) VALUES (?,?,?)', [mb_substr(post('fournisseur'), 0, 120), mb_substr(post('piece'), 0, 60), $moi['id']]);
            $id = (int)db()->lastInsertId();
            foreach ($lignes as $art => $n) if (val('SELECT 1 FROM ' . tb('articles') . ' WHERE id=?', [$art])) mouvement($art, $n, 'reception', $moi['id'], $id);
        });
        flash('enregistre');
    }
    redirect(url('receptions'));
}
$liste = rows('SELECT r.*, (SELECT COUNT(*) FROM ' . tb('mouvements_stock') . " m WHERE m.type='reception' AND m.origine_id=r.id) AS n FROM " . tb('receptions') . ' r ORDER BY r.id DESC LIMIT 50');
?>
<h1><?= e(t('receptions')) ?></h1>
<form method="post" class="bloc"><?= csrf_field() ?>
  <div class="grille"><label><?= e(t('fournisseur')) ?><input name="fournisseur" maxlength="120"></label><label><?= e(t('piece')) ?><input name="piece" maxlength="60"></label></div>
  <?php foreach (rows('SELECT * FROM ' . tb('articles') . ' WHERE actif=1 ORDER BY designation') as $a): ?>
  <div class="ligne"><div><?= e($a['designation']) ?><small><?= e($a['reference']) ?> · <?= e($a['unite']) ?></small></div><label><?= e(t('quantite')) ?><input name="q[<?= (int)$a['id'] ?>]" inputmode="decimal"></label></div>
  <?php endforeach ?>
  <p><button><?= e(t('enregistrer')) ?></button></p>
</form>
<div class="bloc"><?php if (!$liste): ?><p><?= e(t('aucun')) ?></p><?php endif; foreach ($liste as $r): ?>
  <div class="ligne"><div><?= e($r['fournisseur'] !== '' ? $r['fournisseur'] : '—') ?><small><span dir="ltr"><?= e(substr($r['le'], 0, 16)) ?></span> <?= e($r['piece']) ?></small></div><span><?= e(t('articles_n')) ?> : <?= (int)$r['n'] ?></span></div>
<?php endforeach ?></div>
