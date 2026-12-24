<?php
require_once __DIR__ . '/../src/terrain.php';
$gerant = $moi['role'] === 'gerant';
$jour = preg_match('/^\d{4}-\d\d-\d\d$/', get('jour')) ? get('jour') : date('Y-m-d');
$ici = url('visites', ['jour' => $jour]);
$V = tb('visites'); $D = tb('detaillants');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (post('action') === 'planifier') {
        $d = detaillant_permis($moi, (int)post('d'));
        $com = $gerant ? (int)($d['commercial_id'] ?? 0) : $moi['id'];
        $le = post('prevue');
        if (!$d || !$com || !preg_match('/^(\d{4})-(\d\d)-(\d\d)$/', $le, $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) flash($d && !$com ? 'sans_commercial' : 'champs_invalides', 'err');
        else { q("INSERT INTO $V (detaillant_id, commercial_id, prevue) VALUES (?,?,?)", [$d['id'], $com, $le]); flash('enregistre'); $ici = url('visites', ['jour' => $le]); }
    } elseif (post('action') === 'compte_rendu') {
        $res = post('resultat'); $motif = mb_substr(post('motif'), 0, 200);
        if (!in_array($res, RESULTATS_VISITE, true) || ($res === 'sans_suite' && $motif === '')) flash('motif_requis', 'err');
        else {
            // Seul le commercial de la visite la clôt, une fois.
            $n = q("UPDATE $V SET faite_le=NOW(), resultat=?, motif=?, lat=?, lng=?, precision_m=? WHERE id=? AND commercial_id=? AND faite_le IS NULL",
                array_merge([$res, $motif], position_saisie(), [(int)post('visite'), $moi['role'] === 'commercial' ? $moi['id'] : 0]))->rowCount();
            flash($n ? 'enregistre' : 'deja_traitee', $n ? 'ok' : 'err');
        }
    } else flash('champs_invalides', 'err');
    redirect($ici);
}
$filtre = $gerant ? '' : ' AND v.commercial_id=?'; $p = $gerant ? [$jour] : [$jour, $moi['id']];
$liste = rows("SELECT v.*, d.nom, u.nom AS agent FROM $V v JOIN $D d ON d.id=v.detaillant_id LEFT JOIN " . tb('utilisateurs') . " u ON u.id=v.commercial_id WHERE v.prevue=?$filtre ORDER BY v.faite_le IS NULL, v.faite_le, d.nom", $p);
$clients = $gerant ? rows("SELECT id, nom FROM $D WHERE actif=1 AND commercial_id IS NOT NULL ORDER BY nom") : rows("SELECT id, nom FROM $D WHERE actif=1 AND commercial_id=? ORDER BY nom", [$moi['id']]);
$points = array_values(array_filter($liste, fn($v) => $v['lat'] !== null));
?>
<h1><?= e(t('visites')) ?></h1>
<form method="get" class="bloc grille"><input type="hidden" name="p" value="visites"><label><?= e(t('jour')) ?><input type="date" name="jour" value="<?= e($jour) ?>"></label><button class="sec"><?= e(t('voir_jour')) ?></button></form>
<?php if ($clients): ?>
<form method="post" action="<?= e($ici) ?>" class="bloc grille"><?= csrf_field() ?><input type="hidden" name="action" value="planifier">
  <label><?= e(t('choisir_detaillant')) ?><select name="d"><?php foreach ($clients as $x): ?><option value="<?= (int)$x['id'] ?>"><?= e($x['nom']) ?></option><?php endforeach ?></select></label>
  <label><?= e(t('prevue_le')) ?><input type="date" name="prevue" value="<?= e($jour) ?>" required></label>
  <button><?= e(t('planifier')) ?></button>
</form>
<?php endif ?>
<?php if (!$liste): ?><p class="bloc"><?= e(t('aucun')) ?></p><?php endif; $n = 0; foreach ($liste as $v): ?>
<div class="bloc">
  <p><strong><?= e($v['nom']) ?></strong><?= $gerant ? ' · ' . e($v['agent'] ?? '') : '' ?><?php if ($v['lat'] !== null): ?> · <span class="rep"><?= ++$n ?></span> <a href="<?= e("https://www.openstreetmap.org/?mlat={$v['lat']}&mlon={$v['lng']}#map=17/{$v['lat']}/{$v['lng']}") ?>" target="_blank" rel="noopener noreferrer"><?= e(t('ouvrir_carte')) ?></a> <small>± <span dir="ltr"><?= (int)$v['precision_m'] ?> m</span></small><?php endif ?></p>
  <?php if ($v['faite_le']): ?>
    <p><?= e(t('res_' . $v['resultat'])) ?><?= $v['motif'] !== '' ? ' · ' . e($v['motif']) : '' ?> <small dir="ltr"><?= e(substr($v['faite_le'], 11, 5)) ?></small></p>
  <?php elseif ($moi['role'] === 'commercial'): ?>
    <p><a class="btn sec" href="<?= e(url('nouvelle', ['d' => $v['detaillant_id']])) ?>"><?= e(t('nouvelle')) ?></a> <a class="btn sec" href="<?= e(url('compte', ['id' => $v['detaillant_id']])) ?>"><?= e(t('compte')) ?></a></p>
    <form method="post" action="<?= e($ici) ?>" class="grille"><?= csrf_field() ?><input type="hidden" name="action" value="compte_rendu"><input type="hidden" name="visite" value="<?= (int)$v['id'] ?>">
      <label><?= e(t('resultat')) ?><select name="resultat"><?php foreach (RESULTATS_VISITE as $r): ?><option value="<?= $r ?>"><?= e(t("res_$r")) ?></option><?php endforeach ?></select></label>
      <label><?= e(t('motif_visite')) ?><input name="motif" maxlength="200"></label>
      <input type="hidden" name="lat"><input type="hidden" name="lng"><input type="hidden" name="precision">
      <button type="button" class="sec" data-position data-ok="<?= e(t('position_jointe')) ?>" data-non="<?= e(t('position_refusee')) ?>"><?= e(t('joindre_position')) ?></button>
      <button><?= e(t('enregistrer')) ?></button>
    </form>
  <?php else: ?><p class="discret"><?= e(t('a_faire')) ?></p><?php endif ?>
</div>
<?php endforeach ?>
<?php if ($points): // Schéma des visites du jour : positions relatives, sans fond de carte ni service extérieur.
    $la = array_map(fn($v) => (float)$v['lat'], $points); $lo = array_map(fn($v) => (float)$v['lng'], $points);
    $ech = max(max($la) - min($la), max($lo) - min($lo), 0.002); ?>
<h2><?= e(t('carte_jour')) ?></h2>
<div class="bloc"><svg class="carte-visites" viewBox="0 0 300 300" role="img" aria-label="<?= e(t('carte_jour')) ?>">
  <?php foreach ($points as $i => $v): $x = 150 + ((float)$v['lng'] - (min($lo) + max($lo)) / 2) / $ech * 250; $y = 150 - ((float)$v['lat'] - (min($la) + max($la)) / 2) / $ech * 250; ?>
  <circle cx="<?= round($x, 1) ?>" cy="<?= round($y, 1) ?>" r="12"/><text x="<?= round($x, 1) ?>" y="<?= round($y + 4, 1) ?>" text-anchor="middle"><?= $i + 1 ?></text>
  <?php endforeach ?></svg>
  <p class="discret"><?= e(t('carte_aide')) ?></p></div>
<?php endif ?>
