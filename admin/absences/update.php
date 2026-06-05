<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');

$absenceId    = (int)($_POST['absence_id']     ?? 0);
$etudiantId   = (int)($_POST['etudiant_id']    ?? 0);
$enseignantId = (int)($_POST['enseignant_id']  ?? 0);
$elementId    = (int)($_POST['element_id']     ?? 0);
$dateAbsence  = $_POST['date_absence']          ?? '';
$typeSeance   = $_POST['type_seance']           ?? '';
$etat         = $_POST['etat']                  ?? '';
$anneeAcad    = $_POST['annee_academique']      ?? '';

$etatsValides = ['non_justifiee', 'justifiee', 'annulee'];
$typesValides = ['Cours', 'TD', 'TP', 'Visite'];

if (!$absenceId) {
    $_SESSION['error'] = 'Identifiant d\'absence manquant.';
    header('Location: index.php');
    exit;
}

if (!in_array($etat, $etatsValides) || !in_array($typeSeance, $typesValides)) {
    $_SESSION['error'] = 'Données invalides.';
    header('Location: index.php');
    exit;
}

$pdo->prepare("
    UPDATE absences
    SET etudiant_id      = ?,
        enseignant_id    = ?,
        element_id       = ?,
        date_absence     = ?,
        type_seance      = ?,
        etat             = ?,
        annee_academique = ?
    WHERE id = ?
")->execute([$etudiantId, $enseignantId, $elementId, $dateAbsence, $typeSeance, $etat, $anneeAcad, $absenceId]);

log_action('absence_modifiee', "Absence #$absenceId modifiée — état: $etat, type: $typeSeance");

$_SESSION['success'] = 'Absence modifiée avec succès.';
header('Location: index.php');
exit;