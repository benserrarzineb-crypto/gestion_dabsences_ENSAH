<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/auth.php';

demarrer_session();
if (!est_connecte() || $_SESSION['role'] !== 'etudiant') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit;
}

header('Content-Type: application/json');

$etudiant_id = $_SESSION['etudiant_id'];
$matiere     = trim($_POST['matiere'] ?? '');
$message     = trim($_POST['message'] ?? '');

if (empty($matiere) || empty($message)) {
    echo json_encode(['success' => false, 'message' => 'Matière et message sont requis.']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT a.id
        FROM absences a
        JOIN elements el ON el.id = a.element_id
        WHERE a.etudiant_id = ?
          AND el.titre = ?
          AND a.etat = 'non_justifiee'
        ORDER BY a.date_absence DESC
        LIMIT 1
    ");
    $stmt->execute([$etudiant_id, $matiere]);
    $absence = $stmt->fetch();

    if (!$absence) {
        echo json_encode(['success' => false, 'message' => 'Aucune absence trouvée pour cette matière.']);
        exit;
    }

    $check = $pdo->prepare("
        SELECT id FROM reclamations
        WHERE etudiant_id = ? AND absence_id = ? AND etat = 'en_attente'
    ");
    $check->execute([$etudiant_id, $absence['id']]);
    if ($check->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Une réclamation est déjà en cours pour cette matière.']);
        exit;
    }

    $pdo->prepare("
        INSERT INTO reclamations (etudiant_id, absence_id, message, etat, created_at)
        VALUES (?, ?, ?, 'en_attente', NOW())
    ")->execute([$etudiant_id, $absence['id'], $message]);

    
    $admin = $pdo->query("SELECT id FROM utilisateurs WHERE role = 'admin' LIMIT 1")->fetch();
    if ($admin) {
        $pdo->prepare("
            INSERT INTO notifications_app (user_id, type, message, lien, lu, created_at)
            VALUES (?, 'reclamation', ?, 'modules/admin/reclamations.php', 0, NOW())
        ")->execute([
            $admin['id'],
            'Nouvelle réclamation de l\'étudiant ' . $_SESSION['prenom_fr'] . ' ' . $_SESSION['nom_fr'] . ' — ' . $matiere
        ]);
    }

    echo json_encode(['success' => true, 'message' => 'Réclamation envoyée avec succès !']);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur base de données : ' . $e->getMessage()]);
}