<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role(['admin', 'enseignant']);
log_action();

$seuil_heures  = defined('SEUIL_ANNULATION') ? (int)SEUIL_ANNULATION : 24;
$enseignant_id = $_SESSION['enseignant_id'] ?? null;
$is_admin      = $_SESSION['role'] === 'admin';
$succes = $erreur = '';

// Filtre par année (admin seulement)
$annee  = $_GET['annee'] ?? annee_en_cours();
$annees = $pdo->query("SELECT DISTINCT annee_academique FROM absences ORDER BY annee_academique DESC")
              ->fetchAll(PDO::FETCH_COLUMN);

if (isset($_POST['absence_id'])) {
    $abs_id = (int)$_POST['absence_id'];
    $stmt = $pdo->prepare("SELECT * FROM absences WHERE id = ?");
    $stmt->execute([$abs_id]);
    $abs = $stmt->fetch();

    if (!$abs) {
        $erreur = 'Absence introuvable.';
    } elseif (!$is_admin && $abs['enseignant_id'] != $enseignant_id) {
        $erreur = 'Vous ne pouvez pas annuler cette absence.';
    } elseif ($abs['etat'] === 'annulee') {
        $erreur = 'Cette absence est déjà annulée.';
    } else {
        $heures = (time() - strtotime($abs['date_absence'])) / 3600;
        if (!$is_admin && $heures > $seuil_heures) {
            $erreur = "Annulation impossible : délai de $seuil_heures heures dépassé.";
        } else {
            $pdo->prepare("UPDATE absences SET etat = 'annulee' WHERE id = ?")
                ->execute([$abs_id]);
            $succes = 'Absence annulée avec succès.';
            log_action('absence_annulee', "Absence #$abs_id annulée");
        }
    }
}

if ($is_admin) {
    $stmt = $pdo->prepare("
        SELECT a.*, e.nom_fr, e.prenom_fr, e.massar,
               el.titre AS element_titre, el.code AS element_code
        FROM absences a
        JOIN etudiants e  ON e.id  = a.etudiant_id
        JOIN elements  el ON el.id = a.element_id
        WHERE a.etat != 'annulee' AND a.annee_academique = ?
        ORDER BY a.date_absence DESC
    ");
    $stmt->execute([$annee]);
} else {
    $stmt = $pdo->prepare("
        SELECT a.*, e.nom_fr, e.prenom_fr, e.massar,
               el.titre AS element_titre, el.code AS element_code
        FROM absences a
        JOIN etudiants e  ON e.id  = a.etudiant_id
        JOIN elements  el ON el.id = a.element_id
        WHERE a.enseignant_id = ? AND a.etat != 'annulee' AND a.annee_academique = ?
        ORDER BY a.date_absence DESC
    ");
    $stmt->execute([$enseignant_id, $annee]);
}
$absences = $stmt->fetchAll();

$page_title  = 'Annuler une absence';
$active_menu = 'abs_annuler';
require_once __DIR__ . '/../../includes/layout.php';
?>
<style>
.page-header-band{background:#1565C0;margin:-24px -24px 24px -24px;padding:20px 28px;display:flex;align-items:center;gap:12px}
.page-header-band h1{font-size:18px;font-weight:700;color:#fff;display:flex;align-items:center;gap:10px;margin:0}
.info-banner{background:#E3F2FD;border:1px solid #90CAF9;border-radius:10px;padding:12px 16px;margin-bottom:20px;font-size:13px;color:#1565C0;display:flex;align-items:center;gap:8px}
.info-banner strong{font-weight:700}
.tbl tbody tr:hover td{background:#E3F2FD}
.btn-annuler{background:#dc3545;color:#fff;border:none;padding:6px 14px;border-radius:7px;font-size:12.5px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:5px;transition:background .15s}
.btn-annuler:hover{background:#b91c1c}
.delai-ok{color:#1D9E75;font-size:12px;font-weight:500}
.delai-exp{color:#94a3b8;font-size:12px}
</style>

<div class="page-header-band">
    <h1><i class="ti ti-x"></i> Annuler une absence</h1>
</div>

<?php if ($succes): ?>
<div class="alert alert-success"><i class="ti ti-check"></i> <?= htmlspecialchars($succes) ?></div>
<?php endif; ?>
<?php if ($erreur): ?>
<div class="alert alert-danger"><i class="ti ti-alert-circle"></i> <?= htmlspecialchars($erreur) ?></div>
<?php endif; ?>

<div class="info-banner">
    <i class="ti ti-info-circle"></i>
    Vous pouvez annuler une absence uniquement dans les <strong><?= $seuil_heures ?> heures</strong> suivant sa saisie.
</div>

<?php if ($is_admin): ?>
<!-- Filtre par année (admin seulement) -->
<div class="card" style="margin-bottom:20px">
    <form style="display:flex;gap:12px;align-items:flex-end;padding:16px;flex-wrap:wrap">
        <div class="form-group" style="margin:0;min-width:180px">
            <label class="form-label">Année académique</label>
            <select name="annee" class="form-control">
                <?php foreach ($annees as $a): ?>
                    <option value="<?= $a ?>" <?= $a == $annee ? 'selected' : '' ?>><?= $a ?></option>
                <?php endforeach; ?>
                <?php if (empty($annees)): ?>
                    <option value="<?= annee_en_cours() ?>"><?= annee_en_cours() ?></option>
                <?php endif; ?>
            </select>
        </div>
        <button type="submit" class="btn btn-primary"><i class="ti ti-filter"></i> Filtrer</button>
    </form>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header" style="padding:14px 20px;border-bottom:1px solid var(--border)">
        <span class="card-title"><i class="ti ti-list"></i> Liste des absences — <?= htmlspecialchars($annee) ?></span>
    </div>
    <div class="table-wrap">
        <table class="tbl">
            <thead>
                <tr>
                    <th>Étudiant</th><th>Élément</th><th>Date</th>
                    <th>Type</th><th>État</th><th>Délai restant</th><th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($absences)): ?>
                <tr><td colspan="7" style="text-align:center;padding:32px;color:#94a3b8">Aucune absence à afficher</td></tr>
            <?php endif; ?>
            <?php foreach ($absences as $abs):
                $heures_ecoule  = (time() - strtotime($abs['date_absence'])) / 3600;
                $heures_restant = $seuil_heures - $heures_ecoule;
                $peut_annuler   = $is_admin || $heures_restant > 0;
                $bc = match($abs['etat']) {
                    'justifiee' => 'badge-success',
                    'annulee'   => 'badge-secondary',
                    default     => 'badge-danger',
                };
                $label = match($abs['etat']) {
                    'justifiee'     => 'Justifiée',
                    'annulee'       => 'Annulée',
                    'non_justifiee' => 'Non justifiée',
                    default         => ucfirst($abs['etat']),
                };
            ?>
            <tr>
                <td>
                    <strong><?= htmlspecialchars($abs['prenom_fr'] . ' ' . $abs['nom_fr']) ?></strong><br>
                    <small style="color:#94a3b8"><?= htmlspecialchars($abs['massar']) ?></small>
                </td>
                <td>
                    <div><?= htmlspecialchars($abs['element_titre']) ?></div>
                    <small style="color:#94a3b8"><?= htmlspecialchars($abs['element_code'] ?? '') ?></small>
                </td>
                <td style="white-space:nowrap"><?= date('d/m/Y H:i', strtotime($abs['date_absence'])) ?></td>
                <td><span class="badge badge-secondary"><?= $abs['type_seance'] ?></span></td>
                <td><span class="badge <?= $bc ?>"><?= $label ?></span></td>
                <td>
                    <?php if ($is_admin): ?>
                        <span class="delai-ok"><i class="ti ti-infinity"></i> Admin</span>
                    <?php elseif ($heures_restant > 0): ?>
                        <span class="delai-ok"><i class="ti ti-clock"></i> <?= round($heures_restant, 1) ?>h restantes</span>
                    <?php else: ?>
                        <span class="delai-exp"><i class="ti ti-clock-off"></i> Délai expiré</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($peut_annuler): ?>
                    <form method="POST" onsubmit="return confirm('Confirmer l\'annulation ?')">
                        <input type="hidden" name="absence_id" value="<?= $abs['id'] ?>">
                        <button type="submit" class="btn-annuler">
                            <i class="ti ti-x"></i> Annuler
                        </button>
                    </form>
                    <?php else: ?>
                        <span style="color:#94a3b8;font-size:12px">—</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php layout_end(); ?>