<?php
declare(strict_types=1);
// Adaptateur de la brique « sauvegardes » : ce qui est propre à Sila. Le cœur (Sauvegardes.php) est copié tel quel.

final class SauvegardesHoteSila implements SauvegardesHote {
    public function application(): string { return 'sila'; }
    public function version(): string { return APP_VERSION; }
    public function schema(): int { return 1; }
    public function espaces(): array {
        $o = ['ADMIN' => ['code' => 'ADMIN', 'nom' => 'Éditeur', 'prefixe' => '', 'portee' => 'editeur']];
        foreach (rows('SELECT id, code, nom FROM societes WHERE code<>? ORDER BY id', [CODE_DEMO]) as $s) {
            $c = strtoupper($s['code']);
            $o[$c] = ['code' => $c, 'nom' => $s['nom'], 'prefixe' => (string)$s['id'], 'portee' => 'espace'];
        }
        return $o;
    }
    public function exporter(array $e): array {
        if ($e['portee'] === 'editeur') return ['editeurs' => rows('SELECT * FROM editeurs')];
        $id = (int)$e['prefixe']; $out = ['reglages' => row('SELECT remise_max FROM societes WHERE id=?', [$id]), 'tables' => []];
        foreach (TABLES_SOCIETE as $n) $out['tables'][$n] = rows('SELECT * FROM ' . tb($n, $id));
        return $out;
    }
    public function importer(array $e, array $contenu): array {
        if ($e['portee'] === 'editeur') { $tables = ['editeurs' => $contenu['editeurs'] ?? []]; if (!$tables['editeurs']) throw new SauvegardesErreur('Aucun compte éditeur dans la sauvegarde'); }
        else { $id = (int)$e['prefixe']; creer_tables_societe($id); $tables = []; foreach (TABLES_SOCIETE as $n) $tables[tb($n, $id)] = $contenu['tables'][$n] ?? []; }
        $total = 0;
        db()->beginTransaction();   // DELETE et INSERT : tout ou rien
        try {
            foreach ($tables as $table => $lignes) {
                $colonnes = array_column(db()->query("SHOW COLUMNS FROM $table")->fetchAll(), 'Field');
                db()->exec("DELETE FROM $table");
                foreach ($lignes as $l) {
                    $cols = array_values(array_intersect($colonnes, array_keys($l)));
                    q("INSERT INTO $table (" . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')', array_map(fn($c) => $l[$c], $cols));
                    $total++;
                }
            }
            if ($e['portee'] !== 'editeur' && isset($contenu['reglages']['remise_max'])) q('UPDATE societes SET remise_max=? WHERE id=?', [$contenu['reglages']['remise_max'], (int)$e['prefixe']]);
            db()->commit();
        } catch (Throwable $x) { db()->rollBack(); throw $x; }
        return ['tables' => count($tables), 'lignes' => $total];
    }
    public function exclusif(callable $f) {
        if (!val("SELECT GET_LOCK(CONCAT(DATABASE(), '_sauv'), 30)")) throw new SauvegardesErreur('Une autre opération est en cours');
        try { return $f(); } finally { val("SELECT RELEASE_LOCK(CONCAT(DATABASE(), '_sauv'))"); }
    }
    public function nomsConfirmation(array $e): array { return []; }
    public function dossierDonnees(): string { return (string)conf('data_dir'); }
    public function urlBase(): string { return rtrim((string)conf('base_url', 'https://sila.jawladev.com'), '/'); }
    public function cleConfiguree(): string { return (string)conf('backup_key', ''); }
}
function brancher_sauvegardes(): void { Sauvegardes::hote(new SauvegardesHoteSila()); }
