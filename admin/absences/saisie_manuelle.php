<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');
log_action();

$enseignants = $pdo->query('SELECT id, nom_fr, prenom_fr FROM enseignants ORDER BY nom_fr')->fetchAll();
$elements    = $pdo->query('SELECT e.*, m.titre AS module_titre FROM elements e JOIN modules m ON e.module_id = m.id ORDER BY e.code')->fetchAll();

$page_title  = 'Saisie manuelle des absences';
$active_menu = 'abs_saisie';
require_once __DIR__ . '/../../includes/layout.php';
?>

<div class="page-header">
    <div>
        <h1>Saisie manuelle des absences</h1>
        <p>Saisir les absences à partir d'une fiche papier remise par l'enseignant</p>
    </div>
    <a href="index.php" class="btn btn-outline"><i class="ti ti-arrow-left"></i> Retour</a>
</div>

<div class="card">
    <form method="POST" action="saisie_preview.php">
        <div class="form-grid" style="grid-template-columns:repeat(2,1fr)">
            <div class="form-group">
                <label class="form-label">Enseignant *</label>
                <select name="enseignant_id" class="form-control" required>
                    <option value="">— Sélectionner —</option>
                    <?php foreach ($enseignants as $e): ?>
                        <option value="<?= $e['id'] ?>"><?= htmlspecialchars($e['prenom_fr'] . ' ' . $e['nom_fr']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Élément (matière) *</label>
                <select name="element_id" class="form-control" required>
                    <option value="">— Sélectionner —</option>
                    <?php foreach ($elements as $el): ?>
                        <option value="<?= $el['id'] ?>"><?= htmlspecialchars($el['code'] . ' — ' . $el['titre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Type de séance *</label>
                <select name="type_seance" class="form-control" required>
                    <?php foreach (['Cours','TD','TP','Visite'] as $t): ?>
                        <option value="<?= $t ?>"><?= $t ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Date de la séance *</label>
                <input type="datetime-local" name="date_absence" class="form-control"
                       value="<?= date('Y-m-d\TH:i') ?>" required>
            </div>
        </div>
        <div class="form-group">
            <label class="form-label">Identifiants Massar des absents *</label>
            <textarea name="cnes" class="form-control" rows="4" required
                      placeholder="Entrer les codes Massar séparés par des virgules, ex: M123456, M789012, ..."></textarea>
            <div class="form-text">Séparez les identifiants par des virgules.</div>
        </div>
        <div style="display:flex;gap:10px;margin-top:8px">
            <button type="submit" class="btn btn-primary">
                <i class="ti ti-eye"></i> Prévisualiser
            </button>
        </div>
    </form>
</div>

<?php layout_end(); ?>
