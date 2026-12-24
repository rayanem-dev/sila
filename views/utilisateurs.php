<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)post('id'); $role = post('role'); $mdp = post('mdp');
    if (post('action') === 'etat') {
        if ($id !== $moi['id']) q('UPDATE ' . tb('utilisateurs') . ' SET actif = 1 - actif WHERE id=?', [$id]);
        flash('enregistre');
    } elseif (!in_array($role, ROLES, true) || post('nom') === '' || mb_strlen(post('identifiant')) < 3) flash('champs_invalides', 'err');
    elseif (mb_strlen($mdp) < 8) flash('mdp_court', 'err');
    elseif ($moi['limite_utilisateurs'] !== null && val('SELECT COUNT(*) FROM ' . tb('utilisateurs') . ' WHERE actif=1') >= $moi['limite_utilisateurs']) flash('limite_atteinte', 'err');
    elseif (val('SELECT 1 FROM ' . tb('utilisateurs') . ' WHERE identifiant=?', [post('identifiant')])) flash('deja_pris', 'err');
    else {
        q('INSERT INTO ' . tb('utilisateurs') . ' (identifiant, nom, role, mot_de_passe) VALUES (?, ?, ?, ?)', [post('identifiant'), post('nom'), $role, password_hash($mdp, PASSWORD_DEFAULT)]);
        flash('enregistre');
    }
    redirect(url('utilisateurs'));
}
?>
<h1><?= e(t('utilisateurs')) ?></h1>
<form method="post" class="bloc grille"><?= csrf_field() ?>
  <label><?= e(t('nom')) ?><input name="nom" required maxlength="120"></label>
  <label><?= e(t('identifiant')) ?><input name="identifiant" required minlength="3" maxlength="60" autocomplete="off"></label>
  <label><?= e(t('role')) ?><select name="role"><?php foreach (ROLES as $r): ?><option value="<?= $r ?>"><?= e(t("role_$r")) ?></option><?php endforeach ?></select></label>
  <label><?= e(t('mot_de_passe')) ?><input name="mdp" type="password" required minlength="8" autocomplete="new-password"></label>
  <button><?= e(t('ajouter')) ?></button>
</form>
<div class="bloc"><?php foreach (rows('SELECT * FROM ' . tb('utilisateurs') . ' ORDER BY nom') as $u): ?>
  <div class="ligne"><div><?= e($u['nom']) ?><small><?= e($u['identifiant']) ?> · <?= e(t('role_' . $u['role'])) ?> · <?= e(t($u['actif'] ? 'actif' : 'inactif')) ?></small></div>
  <?php if ((int)$u['id'] !== $moi['id']): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="etat"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><button class="sec"><?= e(t($u['actif'] ? 'desactiver' : 'activer')) ?></button></form><?php endif ?></div>
<?php endforeach ?></div>
