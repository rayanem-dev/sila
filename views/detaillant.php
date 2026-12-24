<?php
$T = tb('detaillants');
$d = row("SELECT * FROM $T WHERE id=?", [(int)get('id')]);
if (!$d) redirect(url('detaillants'));
$ici = url('detaillant', ['id' => $d['id']]);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post('action');
    if ($action === 'lien') {
        $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        q("UPDATE $T SET jeton=?, code_hash=? WHERE id=?", [bin2hex(random_bytes(24)), password_hash($code, PASSWORD_DEFAULT), $d['id']]);
        flash('code_affiche', 'ok', $code);
    } elseif ($action === 'credit') {
        $p = post('plafond') === '' ? null : decimal_in(post('plafond')); $j = post('delai') === '' ? null : post('delai');
        if ((post('plafond') !== '' && $p === null) || ($j !== null && !preg_match('/^\d{1,3}$/', $j))) flash('champs_invalides', 'err');
        else { q('REPLACE INTO ' . tb('credit') . ' (detaillant_id, plafond, delai_jours) VALUES (?,?,?)', [$d['id'], $p, $j]); flash('enregistre'); }
    } elseif ($action === 'retirer') { q("UPDATE $T SET jeton=NULL, code_hash=NULL WHERE id=?", [$d['id']]); flash('enregistre'); }
    elseif (post('nom') === '') flash('champs_invalides', 'err');
    else {
        $tarif = val('SELECT id FROM ' . tb('tarifs') . ' WHERE id=?', [(int)post('tarif_id')]);
        $com = val('SELECT id FROM ' . tb('utilisateurs') . " WHERE id=? AND role='commercial'", [(int)post('commercial_id')]);
        q("UPDATE $T SET nom=?, telephone=?, adresse=?, tarif_id=?, commercial_id=?, actif=? WHERE id=?", [post('nom'), post('telephone'), post('adresse'), $tarif, $com, post('actif') === '1' ? 1 : 0, $d['id']]);
        flash('enregistre');
    }
    redirect($ici);
}
$choix = function (string $nom, array $liste, $courant) { ?>
  <label><?= e(t($nom === 'tarif_id' ? 'tarif' : 'commercial')) ?><select name="<?= $nom ?>"><option value="0"><?= e(t('sans')) ?></option>
  <?php foreach ($liste as $x): ?><option value="<?= (int)$x['id'] ?>"<?= $x['id'] == $courant ? ' selected' : '' ?>><?= e($x['nom']) ?></option><?php endforeach ?></select></label>
<?php };
?>
<h1><?= e($d['nom']) ?></h1>
<form method="post" class="bloc grille"><?= csrf_field() ?>
  <label><?= e(t('nom')) ?><input name="nom" required maxlength="120" value="<?= e($d['nom']) ?>"></label>
  <label><?= e(t('telephone')) ?><input name="telephone" type="tel" maxlength="30" value="<?= e($d['telephone']) ?>"></label>
  <label><?= e(t('adresse')) ?><input name="adresse" maxlength="200" value="<?= e($d['adresse']) ?>"></label>
  <?php $choix('tarif_id', rows('SELECT id, nom FROM ' . tb('tarifs') . ' ORDER BY nom'), $d['tarif_id']);
        $choix('commercial_id', rows('SELECT id, nom FROM ' . tb('utilisateurs') . " WHERE role='commercial' AND actif=1 ORDER BY nom"), $d['commercial_id']); ?>
  <label><input type="checkbox" name="actif" value="1"<?= $d['actif'] ? ' checked' : '' ?>> <?= e(t('actif')) ?></label>
  <button><?= e(t('enregistrer')) ?></button>
</form>
<?php $cr = row('SELECT * FROM ' . tb('credit') . ' WHERE detaillant_id=?', [$d['id']]) ?? ['plafond' => null, 'delai_jours' => null]; ?>
<form method="post" class="bloc grille"><?= csrf_field() ?><input type="hidden" name="action" value="credit">
  <label><?= e(t('plafond')) ?> (DA)<input name="plafond" inputmode="decimal" value="<?= e($cr['plafond'] ?? '') ?>"></label>
  <label><?= e(t('delai_jours')) ?><input name="delai" inputmode="numeric" value="<?= e($cr['delai_jours'] ?? '') ?>"></label>
  <button><?= e(t('enregistrer')) ?></button><p class="discret"><?= e(t('credit_vide')) ?></p>
</form>
<div class="bloc"><h2><?= e(t('lien_acces')) ?></h2>
<?php if ($d['jeton']): ?>
  <p class="discret"><?= e(t('acces_actif')) ?></p>
  <div id="qr" data-lien="<?= e(url('acces', ['s' => $moi['code'], 'j' => $d['jeton']])) ?>"><p class="lien"></p></div>
<?php endif ?>
  <form method="post"><?= csrf_field() ?><button name="action" value="lien"><?= e(t('creer_lien')) ?></button>
  <?php if ($d['jeton']): ?><button class="sec" name="action" value="retirer"><?= e(t('retirer_lien')) ?></button><?php endif ?></form>
</div>
