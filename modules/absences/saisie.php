<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../includes/auth.php';

if (!isset($_SESSION['utilisateur_id']) || !in_array($_SESSION['role'], ['enseignant', 'admin'])) {
    header('Location: ' . BASE_URL . 'login/index.php');
    exit;
}

$enseignant_id = $_SESSION['enseignant_id'] ?? null;
$erreur = null;
$succes = null;

$classes  = $pdo->query('SELECT c.*, f.alias AS filiere_alias FROM classes c JOIN niveaux n ON c.niveau_id = n.id JOIN filieres f ON n.filiere_id = f.id ORDER BY f.alias')->fetchAll();
$elements = $pdo->query('SELECT e.*, m.titre AS module_titre FROM elements e JOIN modules m ON e.module_id = m.id ORDER BY e.code')->fetchAll();

$etudiants   = [];
$classe_id   = $_GET['classe_id']   ?? '';
$element_id  = $_GET['element_id']  ?? '';
$type_seance = $_GET['type_seance'] ?? 'Cours';
$date_absence= $_GET['date_absence'] ?? date('Y-m-d');

if ($classe_id) {
    $stmt = $pdo->prepare('SELECT e.* FROM etudiants e JOIN inscriptions i ON e.id = i.etudiant_id WHERE i.classe_id = ? AND e.deleted_at IS NULL ORDER BY e.nom_fr');
    $stmt->execute([$classe_id]);
    $etudiants = $stmt->fetchAll();
}

if (isset($_POST['absences'])) {
    $date_abs = trim($_POST['date_absence']);
    $type     = trim($_POST['type_seance']);
    $el_id    = trim($_POST['element_id']);
    $absents  = $_POST['absences'];
    $ens_id   = $enseignant_id ?? 1;
    $annee    = annee_en_cours();

    try {
        foreach ($absents as $etudiant_id) {
            $check = $pdo->prepare('SELECT id FROM absences WHERE etudiant_id = ? AND element_id = ? AND date_absence = ? AND type_seance = ?');
            $check->execute([$etudiant_id, $el_id, $date_abs, $type]);
            if (!$check->fetch()) {
                $pdo->prepare('INSERT INTO absences (etudiant_id, element_id, enseignant_id, date_absence, type_seance, etat, annee_academique) VALUES (?,?,?,?,?,?,?)')
                    ->execute([$etudiant_id, $el_id, $ens_id, $date_abs, $type, 'non_justifiee', $annee]);
            }
        }
        $succes = count($absents) . ' absence(s) enregistrée(s) avec succès !';
    } catch (PDOException $e) {
        $erreur = 'Erreur : ' . $e->getMessage();
    }
}

$page_title  = 'Saisie des absences';
$active_menu = 'abs_saisie';
require_once __DIR__ . '/../../includes/layout.php';
?>

<style>
.page-header-band{background:#1565C0;margin:-24px -24px 24px -5px;padding:20px 28px;display:flex;align-items:center;gap:12px}
.page-header-band h1{font-size:18px;font-weight:700;color:#fff;display:flex;align-items:center;gap:10px;margin:0;flex:1}
.page-header-band h1 i{font-size:20px}
.alert-s{background:#e8f5e9;border:1px solid #a5d6a7;border-radius:10px;padding:10px 16px;margin-bottom:16px;font-size:13px;color:#1D9E75;display:flex;align-items:center;gap:8px}
.alert-e{background:#fff5f5;border:1px solid #fca5a5;border-radius:10px;padding:10px 16px;margin-bottom:16px;font-size:13px;color:#dc2626;display:flex;align-items:center;gap:8px}
.saisie-card{background:#fff;border-radius:14px;border:1px solid #e8eaf0;margin-bottom:20px;overflow:hidden}
.saisie-card-header{padding:14px 20px;border-bottom:1px solid #e8eaf0;display:flex;align-items:center;gap:8px;font-size:14px;font-weight:600;color:#1a1f36}
.saisie-card-header i{color:#1565C0}
.saisie-card-body{padding:20px}
.grid-4{display:grid;grid-template-columns:repeat(4,1fr);gap:12px}
.field label{font-size:11px;color:#7b809a;font-weight:700;display:block;margin-bottom:5px;text-transform:uppercase;letter-spacing:.5px}
.field select,.field input{width:100%;border:1.5px solid #e8eaf0;border-radius:10px;padding:9px 12px;font-size:13.5px;outline:none;font-family:inherit;transition:border-color .2s;background:#fafbff}
.field select:focus,.field input:focus{border-color:#1565C0}
.btn-filter{background:#1565C0;color:#fff;border:none;padding:10px;border-radius:10px;font-size:13.5px;cursor:pointer;width:100%;margin-top:16px;display:flex;align-items:center;justify-content:center;gap:8px;font-weight:600;transition:background .2s}
.btn-filter:hover{background:#0D47A1}
.select-all-bar{display:flex;align-items:center;justify-content:space-between;background:#E3F2FD;border-radius:10px;padding:10px 16px;margin-bottom:14px}
.select-all-label{display:flex;align-items:center;gap:8px;font-size:13px;color:#555;cursor:pointer}
.badge-count{background:#1565C0;color:#fff;padding:2px 12px;border-radius:20px;font-size:12px;font-weight:600}
.etudiants-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(130px,1fr));gap:12px}
.etudiant-card{border:2px solid #e8eaf0;border-radius:14px;padding:14px;text-align:center;cursor:pointer;transition:all .2s;position:relative;background:#fff}
.etudiant-card:hover{border-color:#1565C0;background:#E3F2FD}
.etudiant-card.absent{border-color:#dc2626;background:#fff5f5}
.etudiant-card.absent .check-icon{display:flex}
.check-icon{position:absolute;top:8px;right:8px;width:22px;height:22px;background:#dc2626;border-radius:50%;display:none;align-items:center;justify-content:center}
.check-icon i{font-size:12px;color:#fff}
.etudiant-photo{width:64px;height:64px;border-radius:50%;object-fit:cover;margin:0 auto 8px;display:block;border:2px solid #e8eaf0}
.etudiant-avatar{width:64px;height:64px;border-radius:50%;background:#E3F2FD;display:flex;align-items:center;justify-content:center;margin:0 auto 8px;font-size:20px;font-weight:700;color:#1565C0}
.etudiant-nom{font-size:12px;font-weight:600;color:#1a1f36;margin:0}
.etudiant-massar{font-size:10px;color:#94a3b8;margin:2px 0 0}
.etudiant-checkbox{display:none}
.btn-valider{background:#1D9E75;color:#fff;border:none;padding:13px;border-radius:12px;font-size:14px;cursor:pointer;width:100%;margin-top:16px;display:flex;align-items:center;justify-content:center;gap:8px;font-weight:600;transition:background .2s}
.btn-valider:hover{background:#178a65}
.empty{text-align:center;padding:48px 20px;color:#94a3b8}
.empty i{font-size:36px;display:block;margin-bottom:10px;color:#cbd5e1}
@media(max-width:700px){.grid-4{grid-template-columns:repeat(2,1fr)}}
</style>

<div class="page-header-band">
    <h1><i class="ti ti-calendar-off"></i> Saisie des absences</h1>
</div>

<?php if ($succes): ?>
<div class="alert-s"><i class="ti ti-check"></i> <?= htmlspecialchars($succes) ?></div>
<?php endif; ?>
<?php if ($erreur): ?>
<div class="alert-e"><i class="ti ti-alert-circle"></i> <?= htmlspecialchars($erreur) ?></div>
<?php endif; ?>

<!-- PARAMÈTRES SÉANCE -->
<div class="saisie-card">
    <div class="saisie-card-header"><i class="ti ti-settings"></i> Paramètres de la séance</div>
    <div class="saisie-card-body">
        <form method="GET">
            <div class="grid-4">
                <div class="field">
                    <label>Classe *</label>
                    <select name="classe_id" required>
                        <option value="">— Classe —</option>
                        <?php foreach ($classes as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= $classe_id == $c['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c['intitule']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label>Élément *</label>
                    <select name="element_id" required>
                        <option value="">— Matière —</option>
                        <?php foreach ($elements as $el): ?>
                        <option value="<?= $el['id'] ?>" <?= $element_id == $el['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($el['code'] . ' — ' . $el['titre']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label>Type séance *</label>
                    <select name="type_seance">
                        <?php foreach (['Cours','TD','TP','Visite'] as $t): ?>
                        <option value="<?= $t ?>" <?= $type_seance == $t ? 'selected' : '' ?>><?= $t ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label>Date *</label>
                    <input type="date" name="date_absence" value="<?= $date_absence ?>">
                </div>
            </div>
            <button type="submit" class="btn-filter">
                <i class="ti ti-users"></i> Charger les étudiants
            </button>
        </form>
    </div>
</div>

<!-- LISTE ÉTUDIANTS -->
<?php if (!empty($etudiants)): ?>
<div class="saisie-card">
    <div class="saisie-card-header">
        <i class="ti ti-users"></i>
        Liste des étudiants
        <span style="font-size:12px;color:#94a3b8;font-weight:400;margin-left:4px"><?= count($etudiants) ?> étudiant(s)</span>
    </div>
    <div class="saisie-card-body">
        <form method="POST" id="form-absences">
            <input type="hidden" name="element_id"   value="<?= $element_id ?>">
            <input type="hidden" name="date_absence" value="<?= $date_absence ?>">
            <input type="hidden" name="type_seance"  value="<?= $type_seance ?>">

            <div class="select-all-bar">
                <label class="select-all-label">
                    <input type="checkbox" id="select-all" style="width:16px;height:16px;accent-color:#dc2626">
                    Marquer tous absents
                </label>
                <span class="badge-count" id="count-absent">0 absent(s)</span>
            </div>

            <div class="etudiants-grid">
                <?php foreach ($etudiants as $e): ?>
                <label class="etudiant-card" for="cb-<?= $e['id'] ?>">
                    <div class="check-icon"><i class="ti ti-x"></i></div>
                    <?php if (!empty($e['photo']) && file_exists(__DIR__ . '/../../assets/photos/' . $e['photo'])): ?>
                        <img src="<?= BASE_URL ?>assets/photos/<?= htmlspecialchars($e['photo']) ?>" class="etudiant-photo">
                    <?php else: ?>
                        <div class="etudiant-avatar"><?= strtoupper(substr($e['prenom_fr'],0,1) . substr($e['nom_fr'],0,1)) ?></div>
                    <?php endif; ?>
                    <p class="etudiant-nom"><?= htmlspecialchars($e['nom_fr']) ?><br><?= htmlspecialchars($e['prenom_fr']) ?></p>
                    <p class="etudiant-massar"><?= htmlspecialchars($e['massar']) ?></p>
                    <input type="checkbox" class="etudiant-checkbox absent-cb" name="absences[]" value="<?= $e['id'] ?>" id="cb-<?= $e['id'] ?>">
                </label>
                <?php endforeach; ?>
            </div>

            <button type="submit" class="btn-valider">
                <i class="ti ti-check"></i> Valider les absences
            </button>
        </form>
    </div>
</div>

<?php elseif ($classe_id): ?>
<div class="saisie-card">
    <div class="empty">
        <i class="ti ti-users-off"></i>
        <p>Aucun étudiant dans cette classe</p>
    </div>
</div>
<?php endif; ?>

<script>
document.querySelectorAll('.etudiant-card').forEach(card => {
    card.addEventListener('click', function() {
        const cb = this.querySelector('.absent-cb');
        cb.checked = !cb.checked;
        this.classList.toggle('absent', cb.checked);
        updateCount();
    });
});
document.getElementById('select-all').addEventListener('change', function() {
    document.querySelectorAll('.absent-cb').forEach(cb => {
        cb.checked = this.checked;
        cb.closest('.etudiant-card').classList.toggle('absent', this.checked);
    });
    updateCount();
});
function updateCount() {
    const count = document.querySelectorAll('.absent-cb:checked').length;
    document.getElementById('count-absent').textContent = count + ' absent(s)';
}
</script>

<?php layout_end(); ?>