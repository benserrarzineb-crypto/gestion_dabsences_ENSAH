<?php
require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../includes/auth.php';
demarrer_session();
require_role('admin');

$userId = (int)($_POST['user_id'] ?? 0);

if (!$userId || $userId === (int)$_SESSION['utilisateur_id']) {
    $_SESSION['error'] = 'Action non autorisée.';
    header('Location: index.php');
    exit;
}

$mdp  = substr(str_shuffle('abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#'), 0, 10);
$hash = password_hash($mdp, PASSWORD_BCRYPT);

$stmt = $pdo->prepare("SELECT login FROM utilisateurs WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

$pdo->prepare("UPDATE utilisateurs SET mot_de_passe = ?, tentatives = 0, locked = 0 WHERE id = ?")
    ->execute([$hash, $userId]);

$_SESSION['success'] = "Nouveau mot de passe pour {$user['login']} : $mdp";
header('Location: index.php');
exit;