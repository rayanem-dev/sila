<?php
$T = tb('articles');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)post('id');
    if (post('action') === 'etat') { q("UPDATE $T SET actif = 1 - actif WHERE id=?", [$id]); flash('enregistre'); redirect(url('catalogue')); }
    $coef = decimal_in(post('coefficient'), 3);
    $v = [post('reference'), post('designation'), post('categorie'), post('unite'), $coef, post('code_barres')];
    if ($v[0] === '' || $v[1] === '' || $v[3] === '' || $coef === null || (float)$coef <= 0) flash('champs_invalides', 'err');
    elseif (val("SELECT 1 FROM $T WHERE reference=? AND id<>?", [$v[0], $id])) flash('deja_pris', 'err');
    else {
        if ($id) q("UPDATE $T SET reference=?, designation=?, categorie=?, unite=?, coefficient=?, code_barres=? WHERE id=?", array_merge($v, [$id]));
        else q("INSERT INTO $T (reference, designation, categorie, unite, coefficient, code_barres, uuid) VALUES (?,?,?,?,?,?,?)", array_merge($v, [uuid()]));
        flash('enregistre');
    }
    redirect(url('catalogue'));
}
$a = row("SELECT * FROM $T WHERE id=?", [(int)get('id')]) ?? ['id' => 0, 'reference' => '', 'designation' => '', 'categorie' => '', 'unite' => '', 'coefficient' => '1', 'code_barres' => ''];
$liste = rows("SELECT * FROM $T ORDER BY categorie, designation");
?>
<h1><?= e(t('catalogue')) ?></h1>
<form method="post" action="<?= e(url('catalogue')) ?>" class="bloc grille"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
<?php foreach (['reference' => 40, 'designation' => 160, 'categorie' => 80, 'unite' => 30, 'coefficient' => 12, 'code_barres' => 40] as $c => $max): ?>
  <label><?= e(t($c)) ?><input name="<?= $c ?>" maxlength="<?= $max ?>" value="<?= e($c === 'coefficient' ? qte($a[$c]) : $a[$c]) ?>"<?= in_array($c, ['categorie', 'code_barres'], true) ? '' : ' required' ?>></label>
<?php endforeach ?>
  <button><?= e(t($a['id'] ? 'enregistrer' : 'ajouter')) ?></button>
</form>
<div class="bloc"><?php if (!$liste): ?><p><?= e(t('aucun')) ?></p><?php endif; foreach ($liste as $x): ?>
  <div class="ligne"><div><?= e($x['designation']) ?><small><?= e($x['reference']) ?> · <?= e($x['unite']) ?> × <?= e(qte($x['coefficient'])) ?><?= $x['categorie'] !== '' ? ' · ' . e($x['categorie']) : '' ?> · <?= e(t($x['actif'] ? 'actif' : 'inactif')) ?></small></div>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="etat"><input type="hidden" name="id" value="<?= (int)$x['id'] ?>"><a class="btn sec" href="<?= e(url('catalogue', ['id' => $x['id']])) ?>"><?= e(t('modifier')) ?></a><button class="sec"><?= e(t($x['actif'] ? 'desactiver' : 'activer')) ?></button></form></div>
<?php endforeach ?></div>
