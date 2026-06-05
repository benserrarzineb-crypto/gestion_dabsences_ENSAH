<?php
session_start();
require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../includes/auth.php';
demarrer_session();
require_login();
$etudiants = $pdo->query('
    SELECT e.nom_fr, e.prenom_fr, e.massar, e.cin, 
           e.email, e.telephone, e.date_naissance,
           c.intitule AS classe
    FROM etudiants e
    LEFT JOIN inscriptions i ON e.id = i.etudiant_id
    LEFT JOIN classes c ON i.classe_id = c.id
    WHERE e.deleted_at IS NULL
    ORDER BY e.nom_fr
')->fetchAll();


header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=etudiants_' . date('d-m-Y') . '.csv');


$output = fopen('php://output', 'w');


fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

fputcsv($output, [
    'Nom', 'Prénom', 'Massar', 'CIN',
    'Email', 'Téléphone', 'Date naissance', 'Classe'
], ';');


foreach ($etudiants as $e) {
    fputcsv($output, [
        $e['nom_fr'],
        $e['prenom_fr'],
        $e['massar'],
        $e['cin'],
        $e['email'],
        $e['telephone'],
        $e['date_naissance'],
        $e['classe']
    ], ';');
}

fclose($output);
exit;
?>