<?php
$T = tb('tarifs'); $L = tb('tarif_lignes');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (post('action') === 'creer') {
        if (post('nom') === '') { flash('champs_invalides', 'err'); redirect(url('tarifs')); }
        q("INSERT INTO $T (nom) VALUES (?)", [post('nom')]);
        flash('enregistre'); redirect(url('tarifs', ['id' => db()->lastInsertId()]));
    }
    $id = (int)post('tarif');
    if (val("SELECT 1 FROM $T WHERE id=?", [$id])) {
        $mauvais = false;
        foreach ((array)($_POST['prix'] ?? []) as $art => $saisie) {
            $saisie = trim((string)$saisie); $art = (int)$art;
            if ($saisie === '') { q("DELETE FROM $L WHERE tarif_id=? AND article_id=?", [$id, $art]); continue; }
            $prix = decimal_in($saisie);
            if ($prix === null) { $mauvais = true; continue; }
            if (val('SELECT 1 FROM ' . tb('articles') . ' WHERE id=?', [$art])) q("REPLACE INTO $L (tarif_id, article_id, prix) VALUES (?,?,?)", [$id, $art, $prix]);
        }
        flash($mauvais ? 'champs_invalides' : 'enregistre', $mauvais ? 'err' : 'ok');
    }
    redirect(url('tarifs', ['id' => $id]));
}
$tarifs = rows("SELECT * FROM $T ORDER BY nom");
$courant = row("SELECT * FROM $T WHERE id=?", [(int)get('id')]) ?? ($tarifs[0] ?? null);
?>
<h1><?= e(t('tarifs')) ?></h1>
<form method="post" class="bloc grille"><?= csrf_field() ?><input type="hidden" name="action" value="creer">
  <label><?= e(t('nouveau_tarif')) ?><input name="nom" required maxlength="80"></label><button><?= e(t('ajouter')) ?></button>
</form>
<?php if ($courant): ?>
<p><?php foreach ($tarifs as $x): ?><a class="btn<?= $x['id'] == $courant['id'] ? '' : ' sec' ?>" href="<?= e(url('tarifs', ['id' => $x['id']])) ?>"><?= e($x['nom']) ?></a> <?php endforeach ?></p>
<p class="discret"><?= e(t('prix_vide')) ?></p>
<form method="post" class="bloc"><?= csrf_field() ?><input type="hidden" name="tarif" value="<?= (int)$courant['id'] ?>">
<?php foreach (rows('SELECT a.*, l.prix FROM ' . tb('articles') . " a LEFT JOIN $L l ON l.article_id=a.id AND l.tarif_id=? WHERE a.actif=1 ORDER BY a.designation", [$courant['id']]) as $a): ?>
  <div class="ligne"><div><?= e($a['designation']) ?><small><?= e($a['reference']) ?> · <?= e($a['unite']) ?></small></div>
  <label><?= e(t('prix')) ?> (DA)<input name="prix[<?= (int)$a['id'] ?>]" inputmode="decimal" value="<?= e($a['prix'] ?? '') ?>"></label></div>
<?php endforeach ?>
  <p><button><?= e(t('enregistrer')) ?></button></p>
</form>
<?php endif ?>
