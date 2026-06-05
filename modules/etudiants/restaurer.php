<?php
session_start();
require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../includes/auth.php';
demarrer_session();
require_login();

$id = isset($_GET['id']) ? $_GET['id'] : null;

if (!$id) {
    header('Location: liste.php');
    exit;
}


$stmt = $pdo->prepare('SELECT * FROM etudiants WHERE id = ? AND deleted_at IS NOT NULL');
$stmt->execute([$id]);
$etudiant = $stmt->fetch();

if (!$etudiant) {
    header('Location: liste.php');
    exit;
}


$pdo->prepare('
    UPDATE etudiants
    SET deleted_at = NULL,
        deleted_by = NULL
    WHERE id = ?
')->execute([$id]);


$pdo->prepare('
    -- INSERT INTO tracabilite (utilisateur_id, action, table_modifiee, nouvelle_valeur)
    VALUES (?, ?, ?, ?)
')->execute([
    $_SESSION['utilisateur_id'],
    'RESTAURATION_ETUDIANT',
    'etudiants',
    $etudiant['nom_fr'] . ' ' . $etudiant['prenom_fr']
]);

header('Location: corbeille.php?message=restaure');
exit;
?>