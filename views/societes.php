<?php
// Console de l'éditeur : sociétés clientes. Aucune donnée métier ici.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (post('action') === 'etat') {
        q('UPDATE societes SET active = 1 - active WHERE id=?', [(int)post('id')]);
        flash('enregistre');
    } else {
        $code = mb_strtolower(post('code'));
        if (!preg_match('/^[a-z0-9-]{3,30}$/', $code) || post('nom') === '' || mb_strlen(post('identifiant')) < 3) flash('champs_invalides', 'err');
        elseif (mb_strlen(post('mdp')) < 8) flash('mdp_court', 'err');
        elseif (val('SELECT 1 FROM societes WHERE code=?', [$code])) flash('deja_pris', 'err');
        else {
            q('INSERT INTO societes (code, nom) VALUES (?, ?)', [$code, post('nom')]);
            $id = (int)db()->lastInsertId();
            creer_tables_societe($id);
            q('INSERT INTO ' . tb('utilisateurs', $id) . " (identifiant, nom, role, mot_de_passe) VALUES (?, ?, 'gerant', ?)", [post('identifiant'), post('identifiant'), password_hash(post('mdp'), PASSWORD_DEFAULT)]);
            flash('enregistre');
        }
    }
    redirect(url('societes'));
}
$liste = rows('SELECT * FROM societes ORDER BY nom');
?>
<h1><?= e(t('societes')) ?></h1>
<form method="post" class="bloc grille"><?= csrf_field() ?>
  <label><?= e(t('nom_societe')) ?><input name="nom" required maxlength="120"></label>
  <label><?= e(t('code_court')) ?><input name="code" required pattern="[A-Za-z0-9\-]{3,30}"></label>
  <label><?= e(t('gerant_ident')) ?><input name="identifiant" required minlength="3" maxlength="60" autocomplete="off"></label>
  <label><?= e(t('mot_de_passe')) ?><input name="mdp" type="password" required minlength="8" autocomplete="new-password"></label>
  <button><?= e(t('ajouter')) ?></button>
</form>
<div class="bloc"><?php if (!$liste): ?><p><?= e(t('aucun')) ?></p><?php endif; foreach ($liste as $s): ?>
  <div class="ligne"><div><?= e($s['nom']) ?><small><?= e($s['code']) ?> · <?= e(t($s['active'] ? 'actif' : 'inactif')) ?></small></div>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="etat"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>"><button class="sec"><?= e(t($s['active'] ? 'desactiver' : 'activer')) ?></button></form></div>
<?php endforeach ?></div>
