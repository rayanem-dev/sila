<?php
require_once __DIR__ . '/../src/inventaire_jard.php';
$exporter = get('export');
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
    $f = $_FILES['fichier'] ?? null;
    $articles = $f && $f['error'] === UPLOAD_ERR_OK && $f['size'] <= 2_000_000 ? jard_lire((string)file_get_contents($f['tmp_name'])) : null;
    if ($articles === null) flash('fichier_refuse', 'err');
    else { [$c, $m, $r] = jard_importer($articles); flash('import_fait', 'ok', "+$c · ~$m · ×$r"); }
    redirect(url('echanges'));
}
?>
<h1><?= e(t('echanges')) ?></h1>
<div class="bloc"><h2><?= e(t('exporter')) ?></h2><p class="discret"><?= e(t('export_aide')) ?></p>
  <p><a class="btn" href="<?= e(url('echanges', ['export' => 'json'])) ?>">JSON</a>
  <?php foreach (['articles' => 'catalogue', 'emplacements' => 'depot_nom', 'mouvements' => 'mouvements'] as $o => $l): ?><a class="btn sec" href="<?= e(url('echanges', ['export' => $o])) ?>">CSV · <?= e(t($l)) ?></a> <?php endforeach ?></p>
</div>
<?php if ($moi['role'] === 'gerant'): ?>
<form method="post" enctype="multipart/form-data" class="bloc"><?= csrf_field() ?><h2><?= e(t('importer')) ?></h2><p class="discret"><?= e(t('import_aide')) ?></p>
  <label><?= e(t('fichier')) ?><input type="file" name="fichier" accept=".json,.csv" required></label>
  <button><?= e(t('importer')) ?></button>
</form>
<?php endif ?>
