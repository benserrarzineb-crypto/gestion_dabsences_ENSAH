<?php
require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../includes/auth.php';
demarrer_session();
require_role('admin');

$action = $_POST['action'] ?? '';
$userId = (int)($_POST['user_id'] ?? 0);

if (!$userId) {
    $_SESSION['error'] = 'Utilisateur invalide.';
    header('Location: index.php');
    exit;
}

if ($userId === (int)$_SESSION['utilisateur_id'] && in_array($action, ['toggle_enabled', 'change_role'])) {
    $_SESSION['error'] = 'Vous ne pouvez pas modifier votre propre compte ici.';
    header('Location: index.php');
    exit;
}

if ($action === 'toggle_enabled') {
    $stmt = $pdo->prepare("SELECT enabled FROM utilisateurs WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    $newVal = $user['enabled'] ? 0 : 1;
    $pdo->prepare("UPDATE utilisateurs SET enabled = ? WHERE id = ?")->execute([$newVal, $userId]);
    $_SESSION['success'] = 'Statut du compte mis à jour.';

} elseif ($action === 'change_role') {
    $role = $_POST['role'] ?? '';
    if (!in_array($role, ['admin', 'enseignant', 'etudiant'])) {
        $_SESSION['error'] = 'Rôle invalide.';
        header('Location: index.php');
        exit;
    }
    $pdo->prepare("UPDATE utilisateurs SET role = ? WHERE id = ?")->execute([$role, $userId]);
    $_SESSION['success'] = 'Rôle modifié avec succès.';

} else {
    $_SESSION['error'] = 'Action inconnue.';
}

header('Location: index.php');
exit;