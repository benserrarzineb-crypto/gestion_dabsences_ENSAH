<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');
log_action();

$etudiantIds  = $_POST['etudiant_ids'] ?? [];
$elementId    = (int)($_POST['element_id'] ?? 0);
$typeSeance   = $_POST['type_seance'] ?? '';
$dateAbsence  = $_POST['date_absence'] ?? '';
$enseignantId = (int)($_POST['enseignant_id'] ?? 0);

$typesValides = ['Cours','TD','TP','Visite'];

if (empty($etudiantIds) || !$elementId || !in_array($typeSeance, $typesValides) || !$dateAbsence || !$enseignantId) {
    $_SESSION['error'] = 'Données invalides.';
    header('Location: saisie_manuelle.php');
    exit;
}

$annee = annee_en_cours();
$stmt  = $pdo->prepare("INSERT INTO absences (etudiant_id, enseignant_id, element_id, date_absence, type_seance, etat, annee_academique)
    VALUES (?, ?, ?, ?, ?, 'non_justifiee', ?)");

foreach ($etudiantIds as $etudiantId) {
    $stmt->execute([(int)$etudiantId, $enseignantId, $elementId, $dateAbsence, $typeSeance, $annee]);
}

log_action('absences_saisies', count($etudiantIds) . ' absence(s) saisie(s) manuellement');

$_SESSION['success'] = count($etudiantIds) . ' absence(s) saisie(s) avec succès.';
header('Location: index.php');
exit;