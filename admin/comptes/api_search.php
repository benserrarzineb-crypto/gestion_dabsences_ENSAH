<?php
require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../includes/auth.php';
demarrer_session();
require_role('admin');
header('Content-Type: application/json');

$type = $_GET['type'] ?? '';

if ($type === 'etudiant') {
    $massar = trim($_GET['massar'] ?? '');
    $stmt   = $pdo->prepare("SELECT * FROM etudiants WHERE massar = ? AND deleted_at IS NULL");
    $stmt->execute([$massar]);
    $personne = $stmt->fetch();
    if (!$personne) { echo json_encode(['error' => 'Étudiant introuvable.']); exit; }
} elseif ($type === 'enseignant') {
    $cin  = trim($_GET['cin'] ?? '');
    $stmt = $pdo->prepare("SELECT * FROM enseignants WHERE cin = ?");
    $stmt->execute([$cin]);
    $personne = $stmt->fetch();
    if (!$personne) { echo json_encode(['error' => 'Enseignant introuvable.']); exit; }
} else {
    echo json_encode(['error' => 'Type invalide.']); exit;
}

// Vérifier si compte existe déjà
$check = $pdo->prepare("SELECT id FROM utilisateurs WHERE email = ?");
$check->execute([$personne['email']]);
if ($check->fetch()) {
    echo json_encode(['error' => 'Un compte existe déjà pour cette personne.']); exit;
}

echo json_encode($personne);