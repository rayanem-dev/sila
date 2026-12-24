<?php
declare(strict_types=1);
require_once __DIR__ . '/stock.php';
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
    foreach (rows('SELECT m.*, x.ref AS externe FROM ' . tb('mouvements_stock') . ' m LEFT JOIN ' . tb('mouvements_externes') . ' x ON x.mouvement_id=m.id ORDER BY m.id') as $m) {
        $entre = (float)$m['quantite'] > 0; $depot = $depots[(int)$m['depot_id']]['id'];
        $x = ['id' => $m['externe'] ?? id_stable($code, 'mouvement', (int)$m['id']), 'date' => utc($m['le']),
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

const COLONNES_JARD = [
    'articles' => ['id', 'code', 'designation_fr', 'designation_en', 'designation_ar', 'categorie', 'unite', 'suivi', 'pieces_par_unite', 'codes_barres', 'actif'],
    'emplacements' => ['id', 'nom', 'actif'],
    'mouvements' => ['id', 'date', 'type', 'nature', 'article', 'quantite', 'de', 'vers', 'motif', 'par', 'origine', 'annule'],
];
/** Tableau (en-têtes puis lignes) d'un objet, formules neutralisées : commun au CSV et à Excel. */
function jard_table(string $objet, array $liste): array {
    $colonnes = COLONNES_JARD[$objet]; $table = [$colonnes];
    foreach ($liste as $x) {
        if (isset($x['designation'])) foreach (['fr', 'en', 'ar'] as $l) $x["designation_$l"] = $x['designation'][$l] ?? '';
        if (isset($x['codes_barres'])) $x['codes_barres'] = implode(',', $x['codes_barres']);
        if (isset($x['origine'])) $x['origine'] = $x['origine']['app'] . ':' . $x['origine']['ref'];
        $table[] = array_map(function ($c) use ($x) {
            $v = $x[$c] ?? ''; if (is_bool($v)) $v = $v ? 'true' : 'false';
            $v = (string)$v;
            return preg_match('/^[=+\-@\t\r]/', $v) && !is_numeric($v) ? "'" . $v : $v;
        }, $colonnes);
    }
    return $table;
}
/** CSV : UTF-8 avec BOM, « ; ». */
function jard_csv(string $objet, array $liste): string {
    $f = fopen('php://temp', 'r+');
    fwrite($f, "\u{FEFF}");
    foreach (jard_table($objet, $liste) as $l) fputcsv($f, $l, ';', '"', '');
    rewind($f);
    return (string)stream_get_contents($f);
}
/** Classeur Excel : une feuille par objet, tout en texte (rien n'est calculé par le tableur). */
function jard_xlsx(array $data): string {
    $x = fn(string $v) => htmlspecialchars(preg_replace('/[^\x09\x0A\x0D\x20-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $v) ?? '', ENT_XML1 | ENT_QUOTES);
    $ns = 'http://schemas.openxmlformats.org/'; $entete = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
    $types = ''; $feuilles = ''; $liens = ''; $fichiers = []; $n = 0;
    foreach (array_keys(COLONNES_JARD) as $objet) {
        $n++; $lignes = '';
        foreach (jard_table($objet, $data[$objet]) as $l) {
            $lignes .= '<row>'; foreach ($l as $v) $lignes .= '<c t="inlineStr"><is><t xml:space="preserve">' . $x($v) . '</t></is></c>'; $lignes .= '</row>';
        }
        $fichiers["xl/worksheets/sheet$n.xml"] = "$entete<worksheet xmlns=\"{$ns}spreadsheetml/2006/main\"><sheetData>$lignes</sheetData></worksheet>";
        $types .= "<Override PartName=\"/xl/worksheets/sheet$n.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml\"/>";
        $feuilles .= "<sheet name=\"$objet\" sheetId=\"$n\" r:id=\"rId$n\"/>";
        $liens .= "<Relationship Id=\"rId$n\" Type=\"{$ns}officeDocument/2006/relationships/worksheet\" Target=\"worksheets/sheet$n.xml\"/>";
    }
    $fichiers['[Content_Types].xml'] = "$entete<Types xmlns=\"{$ns}package/2006/content-types\"><Default Extension=\"rels\" ContentType=\"application/vnd.openxmlformats-package.relationships+xml\"/><Default Extension=\"xml\" ContentType=\"application/xml\"/><Override PartName=\"/xl/workbook.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml\"/>$types</Types>";
    $fichiers['_rels/.rels'] = "$entete<Relationships xmlns=\"{$ns}package/2006/relationships\"><Relationship Id=\"rId1\" Type=\"{$ns}officeDocument/2006/relationships/officeDocument\" Target=\"xl/workbook.xml\"/></Relationships>";
    $fichiers['xl/workbook.xml'] = "$entete<workbook xmlns=\"{$ns}spreadsheetml/2006/main\" xmlns:r=\"{$ns}officeDocument/2006/relationships\"><sheets>$feuilles</sheets></workbook>";
    $fichiers['xl/_rels/workbook.xml.rels'] = "$entete<Relationships xmlns=\"{$ns}package/2006/relationships\">$liens</Relationships>";
    $tmp = tempnam(sys_get_temp_dir(), 'sila'); $z = new ZipArchive(); $z->open($tmp, ZipArchive::OVERWRITE);
    foreach ($fichiers as $nom => $contenu) $z->addFromString($nom, $contenu);
    $z->close(); $octets = (string)file_get_contents($tmp); unlink($tmp);
    return $octets;
}
/** Feuilles « articles » et « mouvements » d'un classeur : [nom => lignes] ; null si illisible ou trop gros. */
function jard_xlsx_lire(string $octets): ?array {
    $tmp = tempnam(sys_get_temp_dir(), 'sila'); file_put_contents($tmp, $octets); $z = new ZipArchive();
    if ($z->open($tmp) !== true) { unlink($tmp); return null; }
    $xml = function (string $nom) use ($z) {
        $s = $z->statName($nom);
        if (!$s || $s['size'] > 20_000_000) return null;   // archive piégée
        $c = (string)$z->getFromName($nom);
        if (stripos($c, '<!DOCTYPE') !== false) return null;
        $r = @simplexml_load_string($c, 'SimpleXMLElement', LIBXML_NONET);
        return $r === false ? null : $r;
    };
    $texte = function ($n): string { $t = isset($n->t) ? (string)$n->t : ''; foreach ($n->r ?? [] as $r) $t .= (string)$r->t; return $t; };
    $partages = []; foreach ($xml('xl/sharedStrings.xml')->si ?? [] as $si) $partages[] = $texte($si);
    $cibles = []; foreach ($xml('xl/_rels/workbook.xml.rels')->Relationship ?? [] as $r) $cibles[(string)$r['Id']] = ltrim(preg_replace('#^/xl/#', '', (string)$r['Target']), '/');
    $out = [];
    foreach ($xml('xl/workbook.xml')->sheets->sheet ?? [] as $f) {
        $nom = (string)$f['name']; if (!isset(COLONNES_JARD[$nom])) continue;
        $feuille = $xml('xl/' . ($cibles[(string)$f->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id']] ?? '')); if (!$feuille) continue;
        foreach ($feuille->sheetData->row ?? [] as $row) {
            $l = [];
            foreach ($row->c as $c) {
                $i = count($l);
                if (preg_match('/^([A-Z]{1,2})\d+$/', (string)$c['r'], $m)) { $i = 0; foreach (str_split($m[1]) as $ch) $i = $i * 26 + ord($ch) - 64; $i--; }
                if ($i > 40) continue;
                while (count($l) < $i) $l[] = '';
                $l[$i] = (string)$c['t'] === 's' ? ($partages[(int)$c->v] ?? '') : ((string)$c['t'] === 'inlineStr' ? $texte($c->is) : (string)$c->v);
            }
            $out[$nom][] = $l;
            if (count($out[$nom]) > 20000) break;
        }
    }
    $z->close(); unlink($tmp);
    return $out ?: null;
}

/** Des lignes (en-têtes puis valeurs) aux objets du format. */
function jard_objets(string $objet, array $lignes): array {
    $tete = array_shift($lignes) ?? []; $out = [];
    foreach ($lignes as $l) {
        if (count($l) > count($tete) || !array_filter($l, fn($v) => $v !== '')) continue;
        $x = array_combine($tete, array_pad($l, count($tete), ''));
        $x = array_map(fn($v) => preg_match('/^\'[=+\-@\t\r]/', $v) ? substr($v, 1) : $v, $x);   // apostrophe ajoutée à l'export
        if ($objet === 'articles') {
            $x['designation'] = ['fr' => $x['designation_fr'] ?? ''];
            $x['codes_barres'] = ($x['codes_barres'] ?? '') === '' ? [] : explode(',', $x['codes_barres']);
            $x['actif'] = ($x['actif'] ?? 'true') !== 'false';
        } else foreach (['de', 'vers', 'annule'] as $c) if (($x[$c] ?? '') === '') $x[$c] = null;
        $out[] = $x;
    }
    return $out;
}
/** Fichier JSON (enveloppe), CSV ou Excel ; ['articles'=>[], 'mouvements'=>[]] ou null s'il n'est pas reconnu. */
function jard_lire(string $contenu): ?array {
    if (str_starts_with($contenu, "PK")) {
        $f = jard_xlsx_lire($contenu);
        return $f === null ? null : ['articles' => jard_objets('articles', $f['articles'] ?? []), 'mouvements' => jard_objets('mouvements', $f['mouvements'] ?? [])];
    }
    $contenu = preg_replace('/^\xEF\xBB\xBF/', '', $contenu);
    if (str_starts_with(ltrim($contenu), '{')) {
        $j = json_decode($contenu, true);
        if (!is_array($j) || ($j['format'] ?? '') !== 'jard.inventaire' || !str_starts_with((string)($j['version'] ?? ''), '1.')) return null;
        $o = [];
        foreach (['articles', 'mouvements'] as $k) { $o[$k] = $j[$k] ?? []; if (!is_array($o[$k])) return null; }
        return $o;
    }
    $f = fopen('php://temp', 'r+'); fwrite($f, $contenu); rewind($f);
    $lignes = []; while (($l = fgetcsv($f, null, ';', '"', '')) !== false && count($lignes) <= 20000) $lignes[] = array_map('strval', $l);
    $tete = $lignes[0] ?? [];
    if (in_array('designation_fr', $tete, true) && in_array('unite', $tete, true)) return ['articles' => jard_objets('articles', $lignes), 'mouvements' => []];
    if (!array_diff(['id', 'date', 'type', 'article', 'quantite'], $tete)) return ['articles' => [], 'mouvements' => jard_objets('mouvements', $lignes)];
    return null;
}

/** Un article : créé ou mis à jour (par identifiant, sinon par code). Les prix sont ignorés. */
function jard_article(mixed $a): array {
    $T = tb('articles');
    $s = fn($v, int $n) => is_scalar($v) ? mb_substr(trim((string)$v), 0, $n) : '';
    if (!is_array($a)) return ['refuse', 'format'];
    if (($a['suivi'] ?? 'quantite') === 'unitaire') return ['refuse', 'suivi_non_pris_en_charge'];
    $d = $a['designation'] ?? '';
    $nom = $s(is_array($d) ? ($d['fr'] ?? reset($d)) : $d, 160);
    $id = $s($a['id'] ?? '', 200); $unite = $s($a['unite'] ?? '', 30);
    $ref = $s($a['code'] ?? '', 40) ?: $s($id, 40);
    $coef = decimal_in($s($a['pieces_par_unite'] ?? '', 20) ?: '1', 3);
    if ($nom === '' || $unite === '' || $ref === '' || $coef === null || (float)$coef <= 0) return ['refuse', 'champs_invalides'];
    $cb = $a['codes_barres'] ?? [];
    $v = [$ref, $nom, $s($a['categorie'] ?? '', 80), $unite, $coef, $s(is_array($cb) ? ($cb[0] ?? '') : $cb, 40), ($a['actif'] ?? true) ? 1 : 0];
    $existe = row("SELECT * FROM $T WHERE uuid=?", [$id]) ?? row("SELECT * FROM $T WHERE reference=?", [$ref]);
    if (val("SELECT 1 FROM $T WHERE reference=? AND id<>?", [$ref, (int)($existe['id'] ?? 0)])) return ['refuse', 'code_deja_utilise'];
    if (!$existe) { q("INSERT INTO $T (reference, designation, categorie, unite, coefficient, code_barres, actif, uuid) VALUES (?,?,?,?,?,?,?,?)", array_merge($v, [strlen($id) > 0 && strlen($id) <= 36 ? $id : uuid()])); return ['cree', '']; }
    if ([$existe['reference'], $existe['designation'], $existe['categorie'], $existe['unite'], mil($existe['coefficient']), $existe['code_barres'], (int)$existe['actif']] === [$v[0], $v[1], $v[2], $v[3], mil($v[4]), $v[5], $v[6]]) return ['deja_recu', ''];
    q("UPDATE $T SET reference=?, designation=?, categorie=?, unite=?, coefficient=?, code_barres=?, actif=? WHERE id=?", array_merge($v, [$existe['id']]));
    return ['modifie', ''];
}

/**
 * Un mouvement venu d'une autre application. L'historique ne se réécrit pas ; il n'est accepté que s'il désigne le dépôt de Sila
 * (par son identifiant ou par son nom) et s'il ne rend pas le stock négatif. À appeler sous en_exclusivite().
 */
function jard_mouvement(mixed $m, array $export): array {
    if (!is_array($m)) return ['refuse', 'format'];
    $id = is_scalar($m['id'] ?? null) ? (string)$m['id'] : ''; $type = (string)($m['type'] ?? '');
    $qte = decimal_in(is_scalar($m['quantite'] ?? null) ? (string)$m['quantite'] : '', 3);
    $date = (string)($m['date'] ?? '');
    if ($id === '' || strlen($id) > 64 || $qte === null || mil($qte) <= 0 || !preg_match('/^\d{4}-\d\d-\d\dT\d\d:\d\d(:\d\d(\.\d+)?)?(Z|[+-]\d\d:\d\d)$/', $date)) return ['refuse', 'champs_invalides'];
    $article = is_scalar($m['article'] ?? null) ? (string)$m['article'] : '';
    $de = is_scalar($m['de'] ?? null) ? (string)$m['de'] : ''; $vers = is_scalar($m['vers'] ?? null) ? (string)$m['vers'] : '';
    $annule = is_scalar($m['annule'] ?? null) ? (string)$m['annule'] : '';
    $empreinte = hash('sha256', json_encode([$date, $type, $article, mil($qte), $de, $vers, $annule]));
    $recu = row('SELECT empreinte FROM ' . tb('mouvements_externes') . ' WHERE ref=?', [$id]);
    if ($recu) return hash_equals($recu['empreinte'], $empreinte) ? ['deja_recu', ''] : ['refuse', 'contenu_different'];
    foreach ($export['mouvements'] as $x) if ($x['id'] === $id)   // un mouvement émis par Sila qui lui revient
        return [$x['type'], $x['article'], mil($x['quantite']), (string)$x['de'], (string)$x['vers']] === [$type, $article, mil($qte), $de, $vers] ? ['deja_recu', ''] : ['refuse', 'contenu_different'];
    $a = row('SELECT id FROM ' . tb('articles') . ' WHERE uuid=?', [$article]);
    if (!$a) return ['refuse', 'article_inconnu'];
    $ici = function (string $emp) use ($export): bool { foreach ($export['emplacements'] as $e) if ($emp === $e['id'] || mb_strtolower($emp) === mb_strtolower($e['nom'])) return true; return false; };
    $nature = (string)($m['nature'] ?? '');
    if ($type === 'entree') { if (!$ici($vers)) return ['refuse', 'emplacement_inconnu']; $signe = 1; $local = $nature === 'retour' ? 'retour' : 'reception'; }
    elseif ($type === 'sortie') { if (!$ici($de)) return ['refuse', 'emplacement_inconnu']; $signe = -1; $local = $nature === 'casse' ? 'casse' : 'expedition'; }
    elseif ($type === 'ajustement') { if (($de === '') === ($vers === '') || !$ici($de . $vers)) return ['refuse', 'emplacement_inconnu']; $signe = $vers !== '' ? 1 : -1; $local = 'inventaire'; }
    elseif ($type === 'annulation') {
        $v = row('SELECT s.* FROM ' . tb('mouvements_externes') . ' x JOIN ' . tb('mouvements_stock') . ' s ON s.id=x.mouvement_id WHERE x.ref=?', [$annule]);
        if (!$v || (int)$v['article_id'] !== (int)$a['id'] || abs(mil($v['quantite'])) !== mil($qte)) return ['refuse', 'annulation_impossible'];
        if (val('SELECT 1 FROM ' . tb('mouvements_externes') . ' WHERE annule=?', [$annule])) return ['refuse', 'deja_annule'];
        $signe = mil($v['quantite']) > 0 ? -1 : 1; $local = $v['type'];
    } else return ['refuse', $type === 'transfert' ? 'transfert_non_pris_en_charge' : 'type_inconnu'];
    if ($signe < 0 && mil(val('SELECT COALESCE(SUM(quantite),0) FROM ' . tb('mouvements_stock') . ' WHERE article_id=?', [$a['id']])) < mil($qte)) return ['refuse', 'stock_insuffisant'];
    $le = (new DateTime($date))->setTimezone(new DateTimeZone(date_default_timezone_get()))->format('Y-m-d H:i:s');
    q('INSERT INTO ' . tb('mouvements_stock') . ' (article_id, quantite, type, motif, par, le) VALUES (?,?,?,?,0,?)', [$a['id'], ($signe < 0 ? '-' : '') . $qte, $local, mb_substr(is_scalar($m['motif'] ?? null) ? (string)$m['motif'] : '', 0, 200), $le]);
    q('INSERT INTO ' . tb('mouvements_externes') . ' (ref, empreinte, mouvement_id, annule) VALUES (?,?,?,?)', [$id, $empreinte, (int)db()->lastInsertId(), $annule === '' ? null : $annule]);
    return ['cree', ''];
}

/** Importe articles puis mouvements ; résultat objet par objet. */
function jard_importer(array $lu, string $code): array {
    return en_exclusivite(function () use ($lu, $code) {
        $res = []; $note = function (string $objet, mixed $x, array $r) use (&$res) {
            $res[] = ['objet' => $objet, 'id' => is_array($x) && is_scalar($x['id'] ?? null) ? (string)$x['id'] : '', 'statut' => $r[0]] + ($r[1] !== '' ? ['raison' => $r[1]] : []);
        };
        foreach (array_slice($lu['articles'], 0, 5000) as $a) $note('article', $a, jard_article($a));
        if ($lu['mouvements']) {
            $export = jard_export($code);
            foreach (array_slice($lu['mouvements'], 0, 5000) as $m) $note('mouvement', $m, jard_mouvement($m, $export));
        }
        return $res;
    });
}
