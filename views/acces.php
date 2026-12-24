<?php
// Accès du détaillant : lien personnel (ou QR) + code à 6 chiffres.
$code = mb_strtolower(get('s')); $jeton = get('j');
$s = row('SELECT id, nom FROM societes WHERE code=? AND active=1', [$code]);
$det = ($s && preg_match('/^[a-f0-9]{48}$/', $jeton)) ? row('SELECT * FROM ' . tb('detaillants', (int)$s['id']) . ' WHERE jeton=? AND actif=1', [$jeton]) : null;
if ($det && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $compte = 'acces/' . $jeton;
    if (essais_bloques($compte)) flash('trop_essais', 'err');
    elseif (password_verify(post('code'), (string)$det['code_hash'])) {
        ouvrir_session('detaillant', (int)$det['id'], (int)$s['id'], hash('sha256', $det['jeton'] . $det['code_hash']));
        redirect(url());
    } else { essai_rate($compte); flash('identifiants_faux', 'err'); }
    redirect(url('acces', ['s' => $code, 'j' => $jeton]));
}
?>
<div class="seul">
<h1><?= e(t('acces_detaillant')) ?></h1>
<?php if (!$det): ?><p class="flash err"><?= e(t('lien_invalide')) ?></p>
<?php else: ?>
<p><?= e($s['nom']) ?> · <?= e($det['nom']) ?></p>
<form method="post" class="bloc"><?= csrf_field() ?>
  <label><?= e(t('code_acces')) ?><input name="code" inputmode="numeric" pattern="\d{6}" maxlength="6" autocomplete="one-time-code" required></label>
  <button><?= e(t('entrer')) ?></button>
</form>
<?php endif ?>
</div>
