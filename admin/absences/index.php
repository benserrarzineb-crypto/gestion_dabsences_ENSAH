<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');
log_action();

$annee    = $_GET['annee']   ?? annee_en_cours();
$etat     = $_GET['etat']    ?? '';
$search   = trim($_GET['search'] ?? '');
$page     = max(1, (int)($_GET['page'] ?? 1));
$limit    = 20;
$offset   = ($page - 1) * $limit;

$where  = ["a.annee_academique = ?"];
$params = [$annee];

if ($etat) {
    $where[]  = "a.etat = ?";
    $params[] = $etat;
}
if ($search) {
    $where[]  = "(e.nom_fr LIKE ? OR e.prenom_fr LIKE ? OR e.massar LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$whereSQL = "WHERE " . implode(" AND ", $where);

$totalStmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM absences a
    JOIN etudiants e ON a.etudiant_id = e.id
    $whereSQL
");
$totalStmt->execute($params);
$totalCount = $totalStmt->fetchColumn();
$totalPages = ceil($totalCount / $limit);

$stmt = $pdo->prepare("
    SELECT a.*, e.nom_fr AS e_nom, e.prenom_fr AS e_prenom, e.massar,
           en.nom_fr AS en_nom, el.titre AS element_titre
    FROM absences a
    JOIN etudiants e    ON a.etudiant_id  = e.id
    JOIN enseignants en ON a.enseignant_id = en.id
    JOIN elements el    ON a.element_id   = el.id
    $whereSQL
    ORDER BY a.date_absence DESC
    LIMIT $limit OFFSET $offset
");
$stmt->execute($params);
$absences = $stmt->fetchAll();

$etudiants   = $pdo->query("SELECT id, nom_fr, prenom_fr FROM etudiants ORDER BY nom_fr")->fetchAll();
$enseignants = $pdo->query("SELECT id, nom_fr FROM enseignants ORDER BY nom_fr")->fetchAll();
$elements    = $pdo->query("SELECT id, titre FROM elements ORDER BY titre")->fetchAll();

$annees = $pdo->query("SELECT DISTINCT annee_academique FROM absences ORDER BY annee_academique DESC")
              ->fetchAll(PDO::FETCH_COLUMN);

$success = $_SESSION['success'] ?? null;
$error   = $_SESSION['error']   ?? null;
unset($_SESSION['success'], $_SESSION['error']);

$page_title  = 'Gestion des absences';
$active_menu = 'abs_admin';
require_once __DIR__ . '/../../includes/layout.php';
?>
<style>
.page-header-band{background:#1565C0;margin:-24px -24px 24px -24px;padding:20px 28px;display:flex;align-items:center;justify-content:space-between}
.page-header-band h1{font-size:18px;font-weight:700;color:#fff;display:flex;align-items:center;gap:10px;margin:0}
.page-header-band p{font-size:13px;color:rgba(255,255,255,.75);margin-top:4px}
.search-box{display:flex;align-items:center;border:1.5px solid #e0e0e0;border-radius:8px;overflow:hidden;background:#fafafa;min-width:220px}
.search-box input{border:none;outline:none;padding:8px 12px;font-size:13.5px;background:transparent;flex:1}
.search-box i{padding:0 10px;color:#aaa}
.pag-btn{display:inline-flex;align-items:center;justify-content:center;width:34px;height:34px;border-radius:8px;border:1px solid #e8eaf0;text-decoration:none;font-size:13px;font-weight:500;color:#374151;background:#fff;transition:all .15s}
.pag-btn:hover{border-color:#1565C0;color:#1565C0;background:#E3F2FD}
.pag-btn.active{background:#1565C0;color:#fff;border-color:#1565C0}
#modal-edit{display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:200;align-items:center;justify-content:center}
.modal-inner{background:#fff;border-radius:14px;padding:28px;width:520px;max-width:95vw;max-height:90vh;overflow-y:auto}
.modal-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:24px;padding-bottom:16px;border-bottom:1px solid #e8eaf0}
.modal-head h3{margin:0;font-size:17px;font-weight:600;color:#1a1f36;display:flex;align-items:center;gap:8px}
.modal-head h3 i{color:#1565C0}
.modal-close{background:none;border:none;font-size:20px;cursor:pointer;color:#94a3b8;line-height:1}
</style>

<div class="page-header-band">
    <div>
        <h1><i class="ti ti-calendar-off"></i> Gestion des absences</h1>
        <p>Consulter et modifier les absences</p>
    </div>
    <a href="<?= BASE_URL ?>admin/absences/saisie_manuelle.php" class="btn btn-sm" style="background:rgba(255,255,255,.2);color:#fff;border:1px solid rgba(255,255,255,.4)">
        <i class="ti ti-plus"></i> Saisie manuelle
    </a>
</div>

<?php if ($success): ?>
<div class="alert alert-success"><i class="ti ti-check"></i> <?= htmlspecialchars($success) ?></div>
<?php endif; ?>
<?php if ($error): ?>
<div class="alert alert-danger"><i class="ti ti-alert-circle"></i> <?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="card" style="margin-bottom:20px">
    <form style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap">
        <!-- Recherche par étudiant -->
        <div class="form-group" style="margin:0;flex:1;min-width:200px">
            <label class="form-label">Rechercher un étudiant</label>
            <div class="search-box">
                <i class="ti ti-search"></i>
                <input type="text" name="search"
                       placeholder="Nom, prénom ou Massar..."
                       value="<?= htmlspecialchars($search) ?>">
            </div>
        </div>
        <!-- Filtre année -->
        <div class="form-group" style="margin:0;min-width:160px">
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
        <!-- Filtre état -->
        <div class="form-group" style="margin:0;min-width:150px">
            <label class="form-label">État</label>
            <select name="etat" class="form-control">
                <option value="">Tous les états</option>
                <option value="non_justifiee" <?= $etat === 'non_justifiee' ? 'selected' : '' ?>>Non justifiée</option>
                <option value="justifiee"     <?= $etat === 'justifiee'     ? 'selected' : '' ?>>Justifiée</option>
                <option value="annulee"       <?= $etat === 'annulee'       ? 'selected' : '' ?>>Annulée</option>
            </select>
        </div>
        <div style="display:flex;gap:8px;align-items:flex-end">
            <button type="submit" class="btn btn-primary"><i class="ti ti-filter"></i> Filtrer</button>
            <?php if ($search || $etat): ?>
                <a href="index.php?annee=<?= urlencode($annee) ?>" class="btn btn-outline">
                    <i class="ti ti-x"></i> Réinitialiser
                </a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Résumé résultats -->
<div style="font-size:13px;color:#666;margin-bottom:10px">
    <?= $totalCount ?> absence(s) trouvée(s)
    <?php if ($search): ?>
        pour <strong>"<?= htmlspecialchars($search) ?>"</strong>
    <?php endif; ?>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="tbl">
            <thead>
                <tr>
                    <th>Étudiant</th><th>Massar</th><th>Élément</th><th>Enseignant</th>
                    <th>Date</th><th>Type</th><th>État</th><th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($absences)): ?>
                <tr><td colspan="8" style="text-align:center;padding:32px;color:#94a3b8">Aucune absence trouvée</td></tr>
            <?php endif; ?>
            <?php foreach ($absences as $abs): ?>
                <tr>
                    <td><?= htmlspecialchars($abs['e_prenom'] . ' ' . $abs['e_nom']) ?></td>
                    <td><small style="color:#94a3b8"><?= htmlspecialchars($abs['massar']) ?></small></td>
                    <td><?= htmlspecialchars($abs['element_titre']) ?></td>
                    <td><?= htmlspecialchars($abs['en_nom']) ?></td>
                    <td style="white-space:nowrap"><?= date('d/m/Y H:i', strtotime($abs['date_absence'])) ?></td>
                    <td><span class="badge badge-secondary"><?= $abs['type_seance'] ?></span></td>
                    <td>
                        <?php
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
                        <span class="badge <?= $bc ?>"><?= $label ?></span>
                    </td>
                    <td>
                        <button class="btn btn-sm btn-outline"
                                onclick="openEditModal(
                                    <?= $abs['id'] ?>,
                                    <?= $abs['etudiant_id'] ?>,
                                    <?= $abs['enseignant_id'] ?>,
                                    <?= $abs['element_id'] ?>,
                                    '<?= htmlspecialchars($abs['date_absence']) ?>',
                                    '<?= $abs['type_seance'] ?>',
                                    '<?= $abs['etat'] ?>',
                                    '<?= htmlspecialchars($abs['annee_academique']) ?>'
                                )">
                            <i class="ti ti-pencil"></i> Modifier
                        </button>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($totalPages > 1): ?>
<div style="display:flex;gap:6px;margin-top:16px;justify-content:center">
    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
        <a href="?page=<?= $i ?>&annee=<?= urlencode($annee) ?>&etat=<?= urlencode($etat) ?>&search=<?= urlencode($search) ?>"
           class="pag-btn <?= $i == $page ? 'active' : '' ?>"><?= $i ?></a>
    <?php endfor; ?>
</div>
<?php endif; ?>

<div id="modal-edit">
    <div class="modal-inner">
        <div class="modal-head">
            <h3><i class="ti ti-pencil"></i> Modifier l'absence</h3>
            <button class="modal-close" onclick="closeEditModal()">✕</button>
        </div>
        <form method="POST" action="<?= BASE_URL ?>admin/absences/update.php">
            <input type="hidden" name="absence_id" id="edit-id">
            <div class="form-group">
                <label class="form-label">Étudiant</label>
                <select name="etudiant_id" id="edit-etudiant" class="form-control">
                    <?php foreach ($etudiants as $et): ?>
                        <option value="<?= $et['id'] ?>"><?= htmlspecialchars($et['prenom_fr'] . ' ' . $et['nom_fr']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Enseignant</label>
                <select name="enseignant_id" id="edit-enseignant" class="form-control">
                    <?php foreach ($enseignants as $en): ?>
                        <option value="<?= $en['id'] ?>"><?= htmlspecialchars($en['nom_fr']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Élément</label>
                <select name="element_id" id="edit-element" class="form-control">
                    <?php foreach ($elements as $el): ?>
                        <option value="<?= $el['id'] ?>"><?= htmlspecialchars($el['titre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Date et heure</label>
                <input type="datetime-local" name="date_absence" id="edit-date" class="form-control">
            </div>
            <div class="form-group">
                <label class="form-label">Type de séance</label>
                <select name="type_seance" id="edit-type" class="form-control">
                    <?php foreach (['Cours','TD','TP','Visite'] as $t): ?>
                        <option value="<?= $t ?>"><?= $t ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">État</label>
                <select name="etat" id="edit-etat" class="form-control">
                    <option value="non_justifiee">Non justifiée</option>
                    <option value="justifiee">Justifiée</option>
                    <option value="annulee">Annulée</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Année académique</label>
                <input type="text" name="annee_academique" id="edit-annee" class="form-control">
            </div>
            <div style="display:flex;gap:10px;margin-top:24px;padding-top:16px;border-top:1px solid #e8eaf0">
                <button type="submit" class="btn btn-primary"><i class="ti ti-device-floppy"></i> Enregistrer</button>
                <button type="button" class="btn btn-outline" onclick="closeEditModal()">Annuler</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditModal(id, etudiantId, enseignantId, elementId, date, type, etat, annee) {
    document.getElementById('edit-id').value         = id;
    document.getElementById('edit-etudiant').value   = etudiantId;
    document.getElementById('edit-enseignant').value = enseignantId;
    document.getElementById('edit-element').value    = elementId;
    document.getElementById('edit-type').value       = type;
    document.getElementById('edit-etat').value       = etat;
    document.getElementById('edit-annee').value      = annee;
    var d = new Date(date);
    var pad = n => String(n).padStart(2,'0');
    document.getElementById('edit-date').value =
        d.getFullYear() + '-' + pad(d.getMonth()+1) + '-' + pad(d.getDate()) +
        'T' + pad(d.getHours()) + ':' + pad(d.getMinutes());
    document.getElementById('modal-edit').style.display = 'flex';
}
function closeEditModal() { document.getElementById('modal-edit').style.display = 'none'; }
</script>
<?php layout_end(); ?>