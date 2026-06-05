<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../includes/auth.php';

if (!isset($_SESSION['utilisateur_id']) || !in_array($_SESSION['role'], ['enseignant', 'admin'])) {
    header('Location: ' . BASE_URL . 'login/index.php');
    exit;
}

$classes = $pdo->query('
    SELECT c.*, f.alias AS filiere_alias
    FROM classes c
    JOIN niveaux n ON c.niveau_id = n.id
    JOIN filieres f ON n.filiere_id = f.id
    ORDER BY f.alias
')->fetchAll();

$classe_id   = $_GET['classe_id'] ?? '';
$stats       = [];
$classe_info = null;
$annee       = annee_en_cours();

if ($classe_id) {
    $stmt = $pdo->prepare('SELECT c.*, f.alias AS filiere_alias FROM classes c JOIN niveaux n ON c.niveau_id = n.id JOIN filieres f ON n.filiere_id = f.id WHERE c.id = ?');
    $stmt->execute([$classe_id]);
    $classe_info = $stmt->fetch();

    $stmt = $pdo->prepare('
        SELECT e.id, e.nom_fr, e.prenom_fr, e.massar, e.photo,
            COUNT(a.id)                        AS total_absences,
            SUM(a.etat = "non_justifiee")      AS non_justifiees,
            SUM(a.etat = "justifiee")          AS justifiees,
            SUM(a.etat = "annulee")            AS annulees
        FROM etudiants e
        JOIN inscriptions i ON e.id = i.etudiant_id AND i.annee_academique = :annee
        LEFT JOIN absences a ON a.etudiant_id = e.id AND a.annee_academique = :annee2
        WHERE i.classe_id = :classe AND e.deleted_at IS NULL
        GROUP BY e.id
        ORDER BY total_absences DESC
    ');
    $stmt->execute(['annee' => $annee, 'annee2' => $annee, 'classe' => $classe_id]);
    $stats = $stmt->fetchAll();
}

$page_title  = 'Statistiques des absences';
$active_menu = 'etud_stats';
require_once __DIR__ . '/../../includes/layout.php';
?>

<style>
.page-header-band{background:#5b6fd6;margin:-24px -24px 24px -24px;padding:20px 28px;display:flex;align-items:center;gap:12px}
.page-header-band h1{font-size:18px;font-weight:700;color:#fff;display:flex;align-items:center;gap:10px;margin:0}

.filter-card{background:#fff;border-radius:14px;border:1px solid #e8eaf0;padding:20px;margin-bottom:20px}
.filter-card-title{font-size:14px;font-weight:600;color:#1a1f36;margin-bottom:14px;display:flex;align-items:center;gap:8px}
.filter-card-title i{color:#5b6fd6}
.filter-row{display:flex;gap:12px;align-items:flex-end}
.field{flex:1}
.field label{font-size:11px;color:#7b809a;font-weight:700;display:block;margin-bottom:5px;text-transform:uppercase;letter-spacing:.5px}
.field select{width:100%;border:1.5px solid #e2e8f0;border-radius:10px;padding:10px 14px;font-size:13.5px;outline:none;font-family:inherit;transition:border-color .2s}
.field select:focus{border-color:#5b6fd6}
.btn-filter{background:#5b6fd6;color:#fff;border:none;padding:10px 20px;border-radius:10px;font-size:13.5px;cursor:pointer;display:flex;align-items:center;gap:8px;font-weight:600;white-space:nowrap;transition:background .2s}
.btn-filter:hover{background:#4a5ec4}

.stats-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:20px}
.stat-card{border-radius:14px;padding:18px;text-align:center}
.stat-num{font-size:1.9rem;font-weight:800;line-height:1;margin-bottom:5px}
.stat-lbl{font-size:.77rem;color:#64748b;font-weight:500}

.table-card{background:#fff;border-radius:14px;border:1px solid #e8eaf0;overflow:hidden}
.table-card-header{padding:14px 20px;border-bottom:1px solid #e8eaf0;display:flex;align-items:center;gap:8px;font-size:14px;font-weight:600;color:#1a1f36}
.table-card-header i{color:#5b6fd6}

table{width:100%;border-collapse:collapse}
thead{background:#5b6fd6}
thead th{color:#fff;padding:11px 16px;font-size:12px;font-weight:600;text-align:left}
tbody tr{border-bottom:1px solid #f1f5f9;transition:background .15s}
tbody tr:hover{background:#f8fafc}
tbody tr:last-child{border-bottom:none}
tbody td{padding:12px 16px;font-size:13px;color:#374151;vertical-align:middle}

.etud-info{display:flex;align-items:center;gap:10px}
.avatar{width:36px;height:36px;border-radius:50%;background:#eef1fd;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;color:#5b6fd6;flex-shrink:0;overflow:hidden}
.avatar img{width:36px;height:36px;object-fit:cover}
.progress-bar{width:100%;background:#e2e8f0;border-radius:20px;height:7px;margin-top:4px}
.progress-fill{height:7px;border-radius:20px;background:#dc2626}
.badge{padding:3px 10px;border-radius:20px;font-size:11px;font-weight:600}
.badge-danger{background:#fee2e2;color:#dc2626}
.badge-warning{background:#fef3c7;color:#b45309}
.badge-ok{background:#dcfce7;color:#16a34a}

.empty{text-align:center;padding:48px 20px;color:#94a3b8}
.empty i{font-size:2.6rem;display:block;margin-bottom:10px;color:#cbd5e1}

@media(max-width:600px){.stats-grid{grid-template-columns:repeat(2,1fr)}.filter-row{flex-direction:column}}
</style>

<div class="page-header-band">
    <h1><i class="ti ti-chart-bar"></i> Statistiques des absences</h1>
</div>

<div class="filter-card">
    <div class="filter-card-title"><i class="ti ti-filter"></i> Choisir une classe</div>
    <form method="GET">
        <div class="filter-row">
            <div class="field">
                <label>Classe</label>
                <select name="classe_id">
                    <option value="">— Choisir —</option>
                    <?php foreach ($classes as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= $classe_id == $c['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($c['intitule'] . ' — ' . $c['filiere_alias']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn-filter">
                <i class="ti ti-chart-bar"></i> Afficher
            </button>
        </div>
    </form>
</div>

<?php if (!empty($stats) && $classe_info):
    $total_abs = array_sum(array_column($stats, 'total_absences'));
    $total_nj  = array_sum(array_column($stats, 'non_justifiees'));
    $total_j   = array_sum(array_column($stats, 'justifiees'));
    $total_ann = array_sum(array_column($stats, 'annulees'));
?>

<div class="stats-grid">
    <div class="stat-card" style="background:#eef1fd">
        <div class="stat-num" style="color:#5b6fd6"><?= count($stats) ?></div>
        <div class="stat-lbl">Étudiants</div>
    </div>
    <div class="stat-card" style="background:#fee2e2">
        <div class="stat-num" style="color:#dc2626"><?= $total_abs ?></div>
        <div class="stat-lbl">Total absences</div>
    </div>
    <div class="stat-card" style="background:#fef3c7">
        <div class="stat-num" style="color:#b45309"><?= $total_nj ?></div>
        <div class="stat-lbl">Non justifiées</div>
    </div>
    <div class="stat-card" style="background:#dcfce7">
        <div class="stat-num" style="color:#16a34a"><?= $total_j ?></div>
        <div class="stat-lbl">Justifiées</div>
    </div>
</div>

<div class="table-card">
    <div class="table-card-header">
        <i class="ti ti-users"></i>
        Classe : <?= htmlspecialchars($classe_info['intitule']) ?>
        <span style="font-size:12px;color:#94a3b8;font-weight:400;margin-left:4px">— <?= $annee ?></span>
    </div>
    <div style="overflow-x:auto">
    <table>
        <thead>
            <tr>
                <th>Étudiant</th>
                <th>Total</th>
                <th>Non justifiées</th>
                <th>Justifiées</th>
                <th>Statut</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($stats as $s): ?>
        <tr>
            <td>
                <div class="etud-info">
                    <div class="avatar">
                        <?php if (!empty($s['photo']) && file_exists(__DIR__ . '/../../assets/photos/' . $s['photo'])): ?>
                            <img src="<?= BASE_URL ?>assets/photos/<?= htmlspecialchars($s['photo']) ?>">
                        <?php else: ?>
                            <?= strtoupper(substr($s['prenom_fr'],0,1) . substr($s['nom_fr'],0,1)) ?>
                        <?php endif; ?>
                    </div>
                    <div>
                        <div style="font-weight:600"><?= htmlspecialchars($s['prenom_fr'] . ' ' . $s['nom_fr']) ?></div>
                        <div style="font-size:11px;color:#94a3b8"><?= htmlspecialchars($s['massar']) ?></div>
                    </div>
                </div>
            </td>
            <td>
                <strong><?= $s['total_absences'] ?></strong>
                <div class="progress-bar">
                    <div class="progress-fill" style="width:<?= min(100, $s['total_absences'] * 10) ?>%"></div>
                </div>
            </td>
            <td style="color:#dc2626;font-weight:600"><?= $s['non_justifiees'] ?></td>
            <td style="color:#16a34a;font-weight:600"><?= $s['justifiees'] ?></td>
            <td>
                <?php if ($s['non_justifiees'] >= SEUIL_ABSENCES): ?>
                    <span class="badge badge-danger">⚠️ Avertissement</span>
                <?php elseif ($s['non_justifiees'] >= SEUIL_ABSENCES - 1): ?>
                    <span class="badge badge-warning">Attention</span>
                <?php else: ?>
                    <span class="badge badge-ok">✅ OK</span>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>

<?php elseif ($classe_id): ?>
<div class="table-card">
    <div class="empty"><i class="ti ti-users-off"></i><p>Aucun étudiant dans cette classe</p></div>
</div>
<?php endif; ?>

<?php layout_end(); ?>