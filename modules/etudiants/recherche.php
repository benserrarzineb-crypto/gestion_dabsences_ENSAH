<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../includes/auth.php';

if (!isset($_SESSION['utilisateur_id']) || !in_array($_SESSION['role'], ['admin', 'enseignant'])) {
    header('Location: ' . BASE_URL . 'login/index.php');
    exit;
}

$etudiants = [];
$search    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['search'])) {
    $search = trim($_POST['search']);
    $stmt = $pdo->prepare('
        SELECT e.*, c.intitule AS classe
        FROM etudiants e
        LEFT JOIN inscriptions i ON e.id = i.etudiant_id
        LEFT JOIN classes c ON i.classe_id = c.id
        WHERE e.deleted_at IS NULL
        AND (e.nom_fr LIKE ? OR e.prenom_fr LIKE ? OR e.massar LIKE ? OR e.cin LIKE ? OR e.email LIKE ?)
        GROUP BY e.id
        ORDER BY e.nom_fr
    ');
    $stmt->execute(["%$search%","%$search%","%$search%","%$search%","%$search%"]);
    $etudiants = $stmt->fetchAll();
}

$page_title  = 'Recherche étudiants';
$active_menu = 'etud_recherche';
require_once __DIR__ . '/../../includes/layout.php';
?>
<style>
.page-header-band{background:#1565C0;margin:-24px -24px 24px -24px;padding:20px 28px;display:flex;align-items:center;gap:12px}
.page-header-band h1{font-size:18px;font-weight:700;color:#fff;display:flex;align-items:center;gap:10px;margin:0}
.search-card{background:#fff;border-radius:14px;border:1px solid #e8eaf0;padding:24px;margin-bottom:20px}
.search-row{display:flex;gap:12px;align-items:center}
.search-input{flex:1;border:1.5px solid #e2e8f0;border-radius:50px;padding:12px 20px;font-size:14px;outline:none;font-family:inherit;transition:border-color .2s}
.search-input:focus{border-color:#1565C0;box-shadow:0 0 0 3px rgba(21,101,192,.12)}
.btn-search{background:#1565C0;color:#fff;border:none;padding:12px 24px;border-radius:50px;font-size:13.5px;cursor:pointer;display:flex;align-items:center;gap:8px;font-weight:600;white-space:nowrap;transition:background .2s}
.btn-search:hover{background:#0D47A1}
.hint{font-size:12px;color:#94a3b8;margin-top:8px}
.results-info{font-size:13px;color:#94a3b8;margin-bottom:12px}
.table-card{background:#fff;border-radius:14px;border:1px solid #e8eaf0;overflow:hidden}
table{width:100%;border-collapse:collapse}
thead{background:#1565C0}
thead th{color:#fff;padding:11px 16px;font-size:12px;font-weight:600;text-align:left}
tbody tr{border-bottom:1px solid #f1f5f9;transition:background .15s}
tbody tr:hover{background:#E3F2FD}
tbody tr:last-child{border-bottom:none}
tbody td{padding:12px 16px;font-size:13px;color:#374151;vertical-align:middle}
.btn-edit{background:#E3F2FD;color:#1565C0;border:none;padding:5px 12px;border-radius:8px;font-size:12px;text-decoration:none;display:inline-flex;align-items:center;gap:4px;font-weight:600}
.btn-edit:hover{background:#1565C0;color:#fff}
.btn-view{background:#f0fdf4;color:#16a34a;border:none;padding:5px 12px;border-radius:8px;font-size:12px;text-decoration:none;display:inline-flex;align-items:center;gap:4px;font-weight:600;margin-left:4px}
.btn-view:hover{background:#16a34a;color:#fff}
.empty{text-align:center;padding:48px 20px;color:#94a3b8}
.empty i{font-size:2.5rem;display:block;margin-bottom:10px;color:#cbd5e1}
@media(max-width:600px){.search-row{flex-direction:column}.btn-search{width:100%;justify-content:center}}
</style>

<div class="page-header-band">
    <h1><i class="ti ti-search"></i> Recherche étudiants</h1>
</div>

<div class="search-card">
    <form method="POST">
        <div class="search-row">
            <input type="text" name="search" class="search-input"
                   placeholder="Nom, Prénom, Massar, CIN ou Email..."
                   value="<?= htmlspecialchars($search) ?>" autofocus>
            <button type="submit" class="btn-search">
                <i class="ti ti-search"></i> Rechercher
            </button>
        </div>
        <p class="hint">Recherche par nom, prénom, Massar, CIN ou email</p>
    </form>
</div>

<?php if (!empty($search)): ?>
<p class="results-info"><?= count($etudiants) ?> résultat(s) pour "<?= htmlspecialchars($search) ?>"</p>
<div class="table-card">
    <div style="overflow-x:auto">
    <table>
        <thead>
            <tr><th>#</th><th>Nom complet</th><th>Massar</th><th>CIN</th><th>Email</th><th>Classe</th><th>Actions</th></tr>
        </thead>
        <tbody>
        <?php if (empty($etudiants)): ?>
        <tr><td colspan="7"><div class="empty"><i class="ti ti-search-off"></i><p>Aucun étudiant trouvé pour "<?= htmlspecialchars($search) ?>"</p></div></td></tr>
        <?php else: ?>
        <?php foreach ($etudiants as $e): ?>
        <tr>
            <td style="color:#94a3b8"><?= $e['id'] ?></td>
            <td style="font-weight:600"><?= htmlspecialchars($e['prenom_fr'] . ' ' . $e['nom_fr']) ?></td>
            <td style="font-family:monospace"><?= htmlspecialchars($e['massar']) ?></td>
            <td><?= htmlspecialchars($e['cin']) ?></td>
            <td><?= htmlspecialchars($e['email']) ?></td>
            <td><?= htmlspecialchars($e['classe'] ?? '—') ?></td>
            <td>
                <a href="<?= BASE_URL ?>modules/absences/fiche_etudiant.php?id=<?= $e['id'] ?>" class="btn-view"><i class="ti ti-eye"></i> Fiche</a>
                <a href="modifier.php?id=<?= $e['id'] ?>" class="btn-edit"><i class="ti ti-edit"></i> Modifier</a>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>
<?php endif; ?>
<?php layout_end(); ?>