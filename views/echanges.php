<?php
require_once __DIR__ . '/../src/inventaire_jard.php';
$exporter = get('export');
if ($exporter === 'xlsx') {
    $octets = jard_xlsx(jard_export($moi['code']));
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="sila-inventaire.xlsx"');
    echo $octets; exit;
}
if (in_array($exporter, ['json', 'articles', 'emplacements', 'mouvements'], true)) {
    $data = jard_export($moi['code']);
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: ' . ($exporter === 'json' ? 'application/json' : 'text/csv') . '; charset=utf-8');
    header('Content-Disposition: attachment; filename="sila-' . ($exporter === 'json' ? 'inventaire.json' : "$exporter.csv") . '"');
    echo $exporter === 'json' ? json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) : jard_csv($exporter, $data[$exporter]);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($moi['role'] !== 'gerant') { http_response_code(403); exit('403'); }
    if (post('action') === 'cle' && post('nom') !== '') {
        $id = bin2hex(random_bytes(8)); $secret = bin2hex(random_bytes(32));
        q('INSERT INTO cles_api (cle_id, societe_id, nom, secret) VALUES (?,?,?,?)', [$id, $_SESSION['societe'], mb_substr(post('nom'), 0, 60), $secret]);
        $_SESSION['nouvelle_cle'] = [$id, $secret];
    } elseif (post('action') === 'revoquer') {
        q('UPDATE cles_api SET active=0 WHERE cle_id=? AND societe_id=?', [post('cle'), $_SESSION['societe']]); flash('enregistre');
    } else {
        $f = $_FILES['fichier'] ?? null;
        $lu = $f && $f['error'] === UPLOAD_ERR_OK && $f['size'] <= 2_000_000 ? jard_lire((string)file_get_contents($f['tmp_name'])) : null;
        if ($lu === null) flash('fichier_refuse', 'err');
        else {
            $res = jard_importer($lu, $moi['code']); $n = array_count_values(array_column($res, 'statut'));
            $raisons = array_slice(array_unique(array_filter(array_column($res, 'raison'))), 0, 4);
            flash('import_fait', 'ok', '+' . ($n['cree'] ?? 0) . ' · ~' . ($n['modifie'] ?? 0) . ' · =' . ($n['deja_recu'] ?? 0) . ' · ×' . ($n['refuse'] ?? 0) . ($raisons ? ' (' . implode(', ', $raisons) . ')' : ''));
        }
    }
    redirect(url('echanges'));
}
?>
<h1><?= e(t('echanges')) ?></h1>
<div class="bloc"><h2><?= e(t('exporter')) ?></h2><p class="discret"><?= e(t('export_aide')) ?></p>
  <p><a class="btn" href="<?= e(url('echanges', ['export' => 'xlsx'])) ?>">Excel</a> <a class="btn sec" href="<?= e(url('echanges', ['export' => 'json'])) ?>">JSON</a>
  <?php foreach (['articles' => 'catalogue', 'emplacements' => 'depot_nom', 'mouvements' => 'mouvements'] as $o => $l): ?><a class="btn sec" href="<?= e(url('echanges', ['export' => $o])) ?>">CSV · <?= e(t($l)) ?></a> <?php endforeach ?></p>
</div>
<?php if ($moi['role'] === 'gerant'): ?>
<form method="post" enctype="multipart/form-data" class="bloc"><?= csrf_field() ?><h2><?= e(t('importer')) ?></h2><p class="discret"><?= e(t('import_aide')) ?></p>
  <label><?= e(t('fichier')) ?><input type="file" name="fichier" accept=".json,.csv,.xlsx" required></label>
  <button><?= e(t('importer')) ?></button>
</form>
<?php $nouvelle = $_SESSION['nouvelle_cle'] ?? null; unset($_SESSION['nouvelle_cle']); ?>
<div class="bloc"><h2><?= e(t('cles_api')) ?></h2><p class="discret"><?= e(t('cles_aide')) ?></p>
  <?php if ($nouvelle): ?><p class="flash ok"><?= e(t('cle_une_fois')) ?></p><p class="cle" dir="ltr">X-JD-Key: <?= e($nouvelle[0]) ?><br><?= e($nouvelle[1]) ?></p><?php endif ?>
  <?php foreach (rows('SELECT * FROM cles_api WHERE societe_id=? AND active=1 ORDER BY creee_le', [$_SESSION['societe']]) as $k): ?>
    <div class="ligne"><div><?= e($k['nom']) ?><small dir="ltr"><?= e($k['cle_id']) ?></small></div>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="cle" value="<?= e($k['cle_id']) ?>"><button class="sec" name="action" value="revoquer"><?= e(t('revoquer')) ?></button></form></div>
  <?php endforeach ?>
  <form method="post" class="grille"><?= csrf_field() ?><label><?= e(t('cle_nom')) ?><input name="nom" maxlength="60" required></label><button name="action" value="cle"><?= e(t('cle_creer')) ?></button></form>
</div>
<?php endif ?>
