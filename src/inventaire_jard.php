<?php
declare(strict_types=1);
// Couche d'échange « jard.inventaire » 1.0 (rayanem-dev/jard, docs/FORMAT-INVENTAIRE.md). Rien n'est recalculé ni inventé.

/** Identifiant stable d'un objet interne (même objet, même identifiant à chaque export). */
function id_stable(string $code, string $objet, int $id): string {
    $h = sha1("sila|$code|$objet|$id");
    return sprintf('%s-%s-5%s-a%s-%s', substr($h, 0, 8), substr($h, 8, 4), substr($h, 13, 3), substr($h, 17, 3), substr($h, 20, 12));
}
function utc(string $local): string { return (new DateTime($local))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z'); }

function jard_export(string $code): array {
    $depots = [];
    foreach (rows('SELECT * FROM ' . tb('depots') . ' ORDER BY id') as $d) $depots[(int)$d['id']] = ['id' => id_stable($code, 'depot', (int)$d['id']), 'nom' => $d['nom'], 'actif' => true];
    $articles = []; $ids = [];
    foreach (rows('SELECT * FROM ' . tb('articles') . ' ORDER BY id') as $a) {
        $ids[(int)$a['id']] = $a['uuid'];
        $x = ['id' => $a['uuid'], 'code' => $a['reference'], 'designation' => ['fr' => $a['designation']], 'unite' => $a['unite'], 'suivi' => 'quantite', 'pieces_par_unite' => qte($a['coefficient']), 'actif' => (bool)$a['actif']];
        if ($a['categorie'] !== '') $x['categorie'] = $a['categorie'];
        if ($a['code_barres'] !== '') $x['codes_barres'] = [$a['code_barres']];
        $articles[] = $x;
    }
    $mvts = [];
    foreach (rows('SELECT * FROM ' . tb('mouvements_stock') . ' ORDER BY id') as $m) {
        $entre = (float)$m['quantite'] > 0; $depot = $depots[(int)$m['depot_id']]['id'];
        $x = ['id' => id_stable($code, 'mouvement', (int)$m['id']), 'date' => utc($m['le']),
            'type' => $m['type'] === 'inventaire' ? 'ajustement' : ($entre ? 'entree' : 'sortie'), 'nature' => $m['type'],
            'article' => $ids[(int)$m['article_id']], 'quantite' => qte(ltrim($m['quantite'], '-')),
            'de' => $entre ? null : $depot, 'vers' => $entre ? $depot : null, 'par' => id_stable($code, 'utilisateur', (int)$m['par']), 'annule' => null];
        if ($m['motif'] !== '') $x['motif'] = $m['motif'];
        if ($m['origine_id']) $x['origine'] = ['app' => 'sila', 'ref' => $m['type'] === 'reception' ? 'REC-' . $m['origine_id'] : sprintf('BL-%04d', $m['origine_id'])];
        $mvts[] = $x;
    }
    // Sila ne garde que l'écart d'un inventaire : pas de « comptages » (le format interdit de les reconstituer).
    return ['format' => 'jard.inventaire', 'version' => '1.0', 'source' => ['app' => 'sila', 'organisation' => $code], 'genere_le' => gmdate('Y-m-d\TH:i:s\Z'),
        'articles' => $articles, 'emplacements' => array_values($depots), 'mouvements' => $mvts];
}

/** Lignes d'un objet en CSV (UTF-8 avec BOM, « ; »), formules neutralisées. */
function jard_csv(string $objet, array $liste): string {
    $colonnes = [
        'articles' => ['id', 'code', 'designation_fr', 'designation_en', 'designation_ar', 'categorie', 'unite', 'suivi', 'pieces_par_unite', 'codes_barres', 'actif'],
        'emplacements' => ['id', 'nom', 'actif'],
        'mouvements' => ['id', 'date', 'type', 'nature', 'article', 'quantite', 'de', 'vers', 'motif', 'par', 'origine', 'annule'],
    ][$objet];
    $f = fopen('php://temp', 'r+');
    fwrite($f, "\u{FEFF}");
    fputcsv($f, $colonnes, ';', '"', '');
    foreach ($liste as $x) {
        if (isset($x['designation'])) foreach (['fr', 'en', 'ar'] as $l) $x["designation_$l"] = $x['designation'][$l] ?? '';
        if (isset($x['codes_barres'])) $x['codes_barres'] = implode(',', $x['codes_barres']);
        if (isset($x['origine'])) $x['origine'] = $x['origine']['app'] . ':' . $x['origine']['ref'];
        fputcsv($f, array_map(function ($c) use ($x) {
            $v = $x[$c] ?? ''; if (is_bool($v)) $v = $v ? 'true' : 'false';
            $v = (string)$v;
            return preg_match('/^[=+\-@\t\r]/', $v) && !is_numeric($v) ? "'" . $v : $v;
        }, $colonnes), ';', '"', '');
    }
    rewind($f);
    return (string)stream_get_contents($f);
}

/** Articles d'un fichier JSON (enveloppe) ou CSV ; null si le fichier n'est pas reconnu. */
function jard_lire(string $contenu): ?array {
    $contenu = preg_replace('/^\xEF\xBB\xBF/', '', $contenu);
    if (str_starts_with(ltrim($contenu), '{')) {
        $j = json_decode($contenu, true);
        if (!is_array($j) || ($j['format'] ?? '') !== 'jard.inventaire' || !str_starts_with((string)($j['version'] ?? ''), '1.') || !is_array($j['articles'] ?? null)) return null;
        return $j['articles'];
    }
    $f = fopen('php://temp', 'r+'); fwrite($f, $contenu); rewind($f);
    $tete = fgetcsv($f, null, ';', '"', '');
    if (!$tete || !in_array('designation_fr', $tete, true) || !in_array('unite', $tete, true)) return null;
    $out = [];
    while (($l = fgetcsv($f, null, ';', '"', '')) !== false) {
        if (count($l) !== count($tete)) continue;
        $x = array_combine($tete, $l);
        $x['designation'] = ['fr' => $x['designation_fr']];
        $x['codes_barres'] = ($x['codes_barres'] ?? '') === '' ? [] : explode(',', $x['codes_barres']);
        $x['actif'] = ($x['actif'] ?? 'true') !== 'false';
        $out[] = $x;
    }
    return $out;
}
/** Crée ou met à jour les articles (par identifiant, sinon par code). Les prix du fichier sont ignorés. */
function jard_importer(array $articles): array {
    $T = tb('articles'); $crees = 0; $modifies = 0; $refuses = 0;
    $s = fn($v, int $n) => is_scalar($v) ? mb_substr(trim((string)$v), 0, $n) : '';
    foreach (array_slice($articles, 0, 5000) as $a) {
        if (!is_array($a)) { $refuses++; continue; }
        $d = $a['designation'] ?? '';
        $nom = $s(is_array($d) ? ($d['fr'] ?? reset($d)) : $d, 160);
        $id = $s($a['id'] ?? '', 200); $unite = $s($a['unite'] ?? '', 30);
        $ref = $s($a['code'] ?? '', 40) ?: $s($id, 40);
        $coef = decimal_in($s($a['pieces_par_unite'] ?? '', 20) ?: '1', 3);
        if ($nom === '' || $unite === '' || $ref === '' || $coef === null || (float)$coef <= 0 || ($a['suivi'] ?? 'quantite') === 'unitaire') { $refuses++; continue; }
        $cb = $a['codes_barres'] ?? [];
        $v = [$ref, $nom, $s($a['categorie'] ?? '', 80), $unite, $coef, $s(is_array($cb) ? ($cb[0] ?? '') : $cb, 40), ($a['actif'] ?? true) ? 1 : 0];
        $existe = val("SELECT id FROM $T WHERE uuid=?", [$id]) ?? val("SELECT id FROM $T WHERE reference=?", [$ref]);
        if (val("SELECT 1 FROM $T WHERE reference=? AND id<>?", [$ref, (int)$existe])) { $refuses++; continue; }
        if ($existe) { q("UPDATE $T SET reference=?, designation=?, categorie=?, unite=?, coefficient=?, code_barres=?, actif=? WHERE id=?", array_merge($v, [$existe])); $modifies++; }
        else { q("INSERT INTO $T (reference, designation, categorie, unite, coefficient, code_barres, actif, uuid) VALUES (?,?,?,?,?,?,?,?)", array_merge($v, [strlen($id) > 0 && strlen($id) <= 36 ? $id : uuid()])); $crees++; }
    }
    return [$crees, $modifies, $refuses];
}
