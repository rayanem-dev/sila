<?php
declare(strict_types=1);
// Clients et licences pour la console JawlaDev (docs/API-ADMIN-APPS.md de la vitrine). Aucune donnée métier, aucune suppression.

const LICENCES = ['essai', 'mensuel', 'annuel', 'gratuit', 'autre'];

function statut_licence(array $s): string {
    if (!$s['active']) return 'suspendu';
    if ($s['licence_fin'] !== null && $s['licence_fin'] < date('Y-m-d')) return 'lecture_seule';
    return $s['licence_type'] === 'essai' ? 'essai' : 'actif';
}
function client_public(array $s): array {
    return ['id' => $s['code'], 'nom' => $s['nom'], 'contact_email' => $s['contact_email'],
        'licence' => ['type' => $s['licence_type'], 'debut' => $s['licence_debut'], 'fin' => $s['licence_fin'], 'statut' => statut_licence($s)],
        'utilisateurs' => (int)val('SELECT COUNT(*) FROM ' . tb('utilisateurs', (int)$s['id']) . ' WHERE actif=1'), 'limite_utilisateurs' => $s['limite_utilisateurs'] === null ? null : (int)$s['limite_utilisateurs'],
        'modules' => [], 'cree' => substr($s['creee_le'], 0, 10), 'derniere_connexion' => $s['derniere_connexion'] === null ? null : date('c', strtotime($s['derniere_connexion']))];
}
function console_clients(): array {
    return ['api' => 1, 'app' => 'sila', 'version' => APP_VERSION, 'generated' => date('c'),
        'clients' => array_map('client_public', rows('SELECT * FROM societes WHERE code<>? ORDER BY id LIMIT 2000', [CODE_DEMO]))];
}
/** Crée une société et son gérant. Retourne l'identifiant de société. */
function creer_societe(string $code, string $nom, string $identifiant, string $mdpHash): int {
    q('INSERT INTO societes (code, nom, licence_debut) VALUES (?, ?, ?)', [$code, mb_substr($nom, 0, 120), date('Y-m-d')]);
    $id = (int)db()->lastInsertId();
    creer_tables_societe($id);
    q('INSERT INTO ' . tb('utilisateurs', $id) . " (identifiant, nom, role, mot_de_passe) VALUES (?, ?, 'gerant', ?)", [$identifiant, $identifiant, $mdpHash]);
    return $id;
}
function console_evaluation(array $b): array {
    $nom = trim((string)($b['nom'] ?? '')); $mail = trim((string)($b['contact_email'] ?? '')); $jours = $b['jours'] ?? null;
    if ($nom === '' || !filter_var($mail, FILTER_VALIDATE_EMAIL) || !is_int($jours) || $jours < 1 || $jours > 60) return [422, ['ok' => false, 'err' => 'valeur'], '-', 'evaluation'];
    $base = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower((string)iconv('UTF-8', 'ASCII//TRANSLIT', $nom))), '-');
    $code = substr($base === '' ? 'client' : $base, 0, 20) . '-' . bin2hex(random_bytes(2));
    $id = creer_societe($code, $nom, 'gerant', password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT));
    q("UPDATE societes SET contact_email=?, licence_type='essai', licence_fin=? WHERE id=?", [$mail, date('Y-m-d', strtotime("+$jours days")), $id]);
    inviter($id, 1, $mail, $code);
    return [200, ['ok' => true, 'client' => client_public(row('SELECT * FROM societes WHERE id=?', [$id]))], $code, 'evaluation'];
}
function console_licence(array $b): array {
    $code = (string)($b['id'] ?? ''); $a = (string)($b['action'] ?? '');
    $s = $code === CODE_DEMO ? null : row('SELECT * FROM societes WHERE code=?', [$code]);
    if (!$s) return [404, ['ok' => false, 'err' => 'client'], $code ?: '-', 'licence'];
    $date = fn($v) => is_string($v) && preg_match('/^(\d{4})-(\d\d)-(\d\d)$/', $v, $m) && checkdate((int)$m[2], (int)$m[3], (int)$m[1]) ? $v : null;
    $refus = fn(int $h, string $e) => [$h, ['ok' => false, 'err' => $e], $code, $a];
    if ($a === 'prolonger') {
        $j = $b['jours'] ?? null;
        if (!is_int($j) || $j < 1 || $j > 3660) return $refus(422, 'jours');
        if ($s['licence_fin'] === null) return $refus(409, 'illimitee');
        q('UPDATE societes SET licence_fin=? WHERE id=?', [date('Y-m-d', strtotime(max($s['licence_fin'], date('Y-m-d')) . " +$j days")), $s['id']]);
    } elseif ($a === 'fin') {
        if (!$date($b['date'] ?? null)) return $refus(422, 'date');
        q('UPDATE societes SET licence_fin=? WHERE id=?', [$b['date'], $s['id']]);
    } elseif ($a === 'suspendre' || $a === 'reactiver') q('UPDATE societes SET active=? WHERE id=?', [$a === 'reactiver' ? 1 : 0, $s['id']]);
    elseif ($a === 'convertir') {
        if (in_array($s['licence_type'], ['mensuel', 'annuel'], true)) return $refus(409, 'deja_payant');
        $lim = $b['limite_utilisateurs'] ?? null;
        if (!in_array($b['type'] ?? '', ['mensuel', 'annuel'], true) || !$date($b['fin'] ?? null) || ($lim !== null && (!is_int($lim) || $lim < 1))) return $refus(422, 'valeur');
        q('UPDATE societes SET licence_type=?, licence_fin=?, limite_utilisateurs=? WHERE id=?', [$b['type'], $b['fin'], $lim, $s['id']]);
    } else return $refus(400, 'action');
    return [200, ['ok' => true, 'client' => client_public(row('SELECT * FROM societes WHERE id=?', [$s['id']]))], $code, $a];
}

/** Invitation à choisir son mot de passe (lien valable 7 jours ; jamais de mot de passe envoyé). */
function inviter(int $societe, int $utilisateur, string $mail, string $code): void {
    $jeton = bin2hex(random_bytes(24));
    q('INSERT INTO invitations (jeton_hash, societe_id, utilisateur_id, expire_le) VALUES (?,?,?, NOW() + INTERVAL 7 DAY)', [hash('sha256', $jeton), $societe, $utilisateur]);
    $lien = rtrim((string)conf('base_url', 'https://sila.jawladev.com'), '/') . '/index.php?p=invitation&j=' . $jeton;
    $texte = "Bonjour,\n\nVotre évaluation de Sila est prête. Code société : $code — identifiant : gerant.\nChoisissez votre mot de passe : $lien\n\n"
        . "Hello, your Sila trial is ready. Company code: $code — username: gerant. Choose your password with the link above.\n\n"
        . "مرحبا، تجربتكم لتطبيق صلة جاهزة. رمز الشركة: $code — اسم المستخدم: gerant. اختاروا كلمة المرور من الرابط أعلاه.\n";
    envoyer_mail($mail, 'Sila — votre évaluation / your trial', $texte);
}
function envoyer_mail(string $a, string $objet, string $texte): void {
    $dossier = (string)conf('mail_dossier', '');   // tests : les messages sont écrits dans un dossier au lieu d'être envoyés
    if ($dossier !== '') { @mkdir($dossier, 0700, true); file_put_contents($dossier . '/' . uniqid('', true) . '.eml', "To: $a\nSubject: $objet\n\n$texte"); return; }
    mail($a, '=?UTF-8?B?' . base64_encode($objet) . '?=', $texte, "From: Sila <sila@jawladev.com>\r\nContent-Type: text/plain; charset=utf-8");
}
