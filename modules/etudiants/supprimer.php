<?php
session_start();
require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../includes/auth.php';
demarrer_session();
require_login();

$id = isset($_GET['id']) ? (int)$_GET['id'] : null;

if (!$id) {
    header('Location: liste.php');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM etudiants WHERE id = ? AND deleted_at IS NULL');
$stmt->execute([$id]);
$etudiant = $stmt->fetch();

if (!$etudiant) {
    header('Location: liste.php');
    exit;
}

try {
    $pdo->beginTransaction();

    $pdo->prepare('
        UPDATE etudiants
        SET deleted_at = NOW(),
            deleted_by = ?
        WHERE id = ?
    ')->execute([
        $_SESSION['utilisateur_id'],
        $id
    ]);

    $pdo->prepare('
        INSERT INTO tracabilite (utilisateur_id, action, table_modifiee, ancienne_valeur)
        VALUES (?, ?, ?, ?)
    ')->execute([
        $_SESSION['utilisateur_id'],
        'SUPPRESSION_ETUDIANT',
        'etudiants',
        $etudiant['nom_fr'] . ' ' . $etudiant['prenom_fr']
    ]);

    $pdo->commit();

} catch (Exception $e) {
    $pdo->rollBack();
    error_log('Erreur suppression étudiant : ' . $e->getMessage());
    header('Location: liste.php?erreur=suppression_echouee');
    exit;
}

header('Location: corbeille.php');
exit;
?>