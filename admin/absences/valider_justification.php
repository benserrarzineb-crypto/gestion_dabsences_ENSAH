<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');
log_action();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: justifications.php');
    exit;
}

$id          = (int)trim($_POST['justification_id'] ?? 0);
$action      = trim($_POST['action'] ?? '');
$commentaire = trim($_POST['commentaire'] ?? '');
$redirect    = trim($_POST['redirect'] ?? 'justifications.php');

if ($id <= 0 || !in_array($action, ['acceptee', 'refusee'])) {
    header('Location: justifications.php?msg=erreur');
    exit;
}

$check = $pdo->prepare("
    SELECT j.id, j.absence_id, j.etat, a.etudiant_id
    FROM justifications j
    JOIN absences a ON a.id = j.absence_id
    WHERE j.id = :id
");
$check->execute([':id' => $id]);
$justif = $check->fetch(PDO::FETCH_ASSOC);

if (!$justif) {
    header('Location: justifications.php?msg=introuvable');
    exit;
}

if ($justif['etat'] !== 'en_attente') {
    header('Location: justifications.php?msg=deja_traite');
    exit;
}

$pdo->prepare("
    UPDATE justifications
    SET etat              = :etat,
        commentaire_admin = :commentaire
    WHERE id = :id
")->execute([
    ':etat'        => $action,
    ':commentaire' => $commentaire,
    ':id'          => $id,
]);

if ($action === 'acceptee') {
    $pdo->prepare("
        UPDATE absences SET etat = 'justifiee'
        WHERE id = :absence_id
    ")->execute([':absence_id' => $justif['absence_id']]);
}

$msg_notif = $action === 'acceptee'
    ? 'Votre justification a été acceptée.'
    : 'Votre justification a été refusée.';

if (!empty($commentaire)) {
    $msg_notif .= ' — ' . $commentaire;
}

$stmt_user = $pdo->prepare("SELECT id FROM utilisateurs WHERE etudiant_id = :eid LIMIT 1");
$stmt_user->execute([':eid' => $justif['etudiant_id']]);
$user = $stmt_user->fetch(PDO::FETCH_ASSOC);

if ($user) {
    $pdo->prepare("
        INSERT INTO notifications_app (user_id, type, message, lien, lu, created_at)
        VALUES (:uid, 'justification', :msg, 'modules/etudiants/justifications.php', 0, NOW())
    ")->execute([
        ':uid' => $user['id'],
        ':msg' => $msg_notif,
    ]);
}

log_action('justification_' . $action, "Justification #$id " . $action);

$sep = strpos($redirect, '?') !== false ? '&' : '?';
header('Location: ' . $redirect . $sep . 'msg=' . $action);
exit;