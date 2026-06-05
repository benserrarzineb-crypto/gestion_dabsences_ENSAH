<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../includes/auth.php';
demarrer_session();
if (!est_connecte() || $_SESSION['role'] !== 'etudiant') exit;
$id = (int)($_GET['id'] ?? 0);
$etudiant_id = $_SESSION['etudiant_id'] ?? 0;
if ($id && $etudiant_id) {
   $pdo->prepare("UPDATE reclamations SET vue_etudiant = 1 WHERE id = ? AND etudiant_id = ?")
    ->execute([$id, $etudiant_id]);
}