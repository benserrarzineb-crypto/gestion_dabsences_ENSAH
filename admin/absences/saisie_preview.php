<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');
log_action();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['cnes'])) {
    header('Location: saisie_manuelle.php');
    exit;
}

$elementId    = (int)$_POST['element_id'];
$typeSeance   = $_POST['type_seance'];
$dateAbsence  = $_POST['date_absence'];
$enseignantId = (int)$_POST['enseignant_id'];
$cnesRaw      = $_POST['cnes'];

$cnesArray = array_values(array_filter(array_map('trim', explode(',', $cnesRaw))));

$etudiants = [];
$cnesIntrouvables = [];
if ($cnesArray) {
    $placeholders = implode(',', array_fill(0, count($cnesArray), '?'));
    $stmt = $pdo->prepare("SELECT * FROM etudiants WHERE massar IN ($placeholders) AND deleted_at IS NULL");
    $stmt->execute($cnesArray);
    $etudiants = $stmt->fetchAll();
    $massarsTrouves   = array_column($etudiants, 'massar');
    $cnesIntrouvables = array_diff($cnesArray, $massarsTrouves);
}

$page_title  = 'Prévisualisation saisie';
$active_menu = 'abs_saisie';
require_once __DIR__ . '/../../includes/layout.php';
?>

<div class="page-header">
    <div>
        <h1>Prévisualisation — Confirmation</h1>
        <p>Vérifiez les étudiants avant de valider la saisie</p>
    </div>
    <a href="saisie_manuelle.php" class="btn btn-outline"><i class="ti ti-arrow-left"></i> Retour</a>
</div>

<?php if ($cnesIntrouvables): ?>
<div class="alert alert-warning">
    <i class="ti ti-alert-triangle"></i>
    <strong>Massar introuvables :</strong> <?= htmlspecialchars(implode(', ', $cnesIntrouvables)) ?>
</div>
<?php endif; ?>

<?php if (empty($etudiants)): ?>
<div class="alert alert-danger"><i class="ti ti-alert-circle"></i> Aucun étudiant trouvé pour les identifiants saisis.</div>
<?php else: ?>

<div class="card" style="margin-bottom:20px">
    <div style="font-size:13px;color:#555;margin-bottom:16px">
        <strong><?= count($etudiants) ?></strong> étudiant(s) trouvé(s) — tous seront marqués absents.
    </div>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(140px,1fr));gap:14px">
        <?php foreach ($etudiants as $et):
            // Chercher la photo de l'étudiant
            $photo_path = __DIR__ . '/../../admin/assets/photos/' . $et['id'] . '.jpg';
            $photo_url  = null;
            if (!empty($et['photo']) && file_exists(__DIR__ . '/../../uploads/photos/' . $et['photo'])) {
                $photo_url = BASE_URL . 'uploads/photos/' . urlencode($et['photo']);
            } elseif (file_exists($photo_path)) {
                $photo_url = BASE_URL . 'admin/assets/photos/' . $et['id'] . '.jpg';
            }
            $initiales = strtoupper(substr($et['prenom_fr'],0,1) . substr($et['nom_fr'],0,1));
        ?>
        <div style="border:1px solid #e8eaf0;border-radius:12px;padding:14px;text-align:center">
            <?php if ($photo_url): ?>
                <img src="<?= htmlspecialchars($photo_url) ?>"
                     alt="<?= htmlspecialchars($et['prenom_fr']) ?>"
                     style="width:56px;height:56px;border-radius:50%;object-fit:cover;margin:0 auto 8px;display:block;border:2px solid #e8eaf0">
            <?php else: ?>
                <div style="width:56px;height:56px;border-radius:50%;background:#eef1fd;display:flex;align-items:center;justify-content:center;margin:0 auto 8px;font-size:18px;font-weight:700;color:#3d52a0">
                    <?= $initiales ?>
                </div>
            <?php endif; ?>
            <div style="font-size:12px;font-weight:600"><?= htmlspecialchars($et['prenom_fr'] . ' ' . $et['nom_fr']) ?></div>
            <div style="font-size:11px;color:#94a3b8;margin-top:2px"><?= htmlspecialchars($et['massar']) ?></div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<form method="POST" action="saisie_confirmer.php">
    <input type="hidden" name="element_id"    value="<?= $elementId ?>">
    <input type="hidden" name="type_seance"   value="<?= htmlspecialchars($typeSeance) ?>">
    <input type="hidden" name="date_absence"  value="<?= htmlspecialchars($dateAbsence) ?>">
    <input type="hidden" name="enseignant_id" value="<?= $enseignantId ?>">
    <?php foreach ($etudiants as $et): ?>
        <input type="hidden" name="etudiant_ids[]" value="<?= $et['id'] ?>">
    <?php endforeach; ?>
    <div style="display:flex;gap:10px">
        <button type="submit" class="btn btn-primary">
            <i class="ti ti-check"></i> Confirmer (<?= count($etudiants) ?> absences)
        </button>
        <a href="saisie_manuelle.php" class="btn btn-outline"><i class="ti ti-x"></i> Annuler</a>
    </div>
</form>

<?php endif; ?>

<?php layout_end(); ?>