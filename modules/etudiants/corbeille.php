<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../includes/auth.php';

if (!isset($_SESSION['utilisateur_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ' . BASE_URL . 'login/index.php');
    exit;
}

$etudiants = $pdo->query('SELECT * FROM etudiants WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC')->fetchAll();

$page_title  = 'Corbeille';
$active_menu = 'etud_corbeille';
require_once __DIR__ . '/../../includes/layout.php';
?>
<style>
.page-header-band{background:#1565C0;margin:-24px -24px 24px -24px;padding:20px 28px;display:flex;align-items:center;gap:12px}
.page-header-band h1{font-size:18px;font-weight:700;color:#fff;display:flex;align-items:center;gap:10px;margin:0}
.table-card{background:#fff;border-radius:14px;border:1px solid #e8eaf0;overflow:hidden}
.table-card-header{padding:14px 20px;border-bottom:1px solid #e8eaf0;font-size:13px;color:#94a3b8;font-weight:600}
table{width:100%;border-collapse:collapse}
thead{background:#dc2626}
thead th{color:#fff;padding:11px 16px;font-size:12px;font-weight:600;text-align:left}
tbody tr{border-bottom:1px solid #f1f5f9;transition:background .15s}
tbody tr:hover{background:#fff5f5}
tbody tr:last-child{border-bottom:none}
tbody td{padding:12px 16px;font-size:13px;color:#374151;vertical-align:middle}
.badge-deleted{background:#fee2e2;color:#dc2626;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:600}
.btn-restore{background:#dcfce7;color:#16a34a;border:none;padding:6px 14px;border-radius:8px;font-size:12px;text-decoration:none;display:inline-flex;align-items:center;gap:5px;font-weight:600;transition:background .2s}
.btn-restore:hover{background:#bbf7d0;color:#16a34a}
.empty{text-align:center;padding:48px 20px;color:#94a3b8}
.empty i{font-size:2.6rem;display:block;margin-bottom:10px;color:#cbd5e1}
</style>

<div class="page-header-band">
    <h1><i class="ti ti-trash"></i> Corbeille</h1>
</div>

<div class="table-card">
    <div class="table-card-header"><i class="ti ti-trash"></i> <?= count($etudiants) ?> étudiant(s) dans la corbeille</div>
    <div style="overflow-x:auto">
    <table>
        <thead>
            <tr>
                <th>#</th><th>Nom complet</th><th>Massar</th><th>CIN</th>
                <th>Email</th><th>Supprimé le</th><th>Statut</th><th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($etudiants)): ?>
        <tr><td colspan="8">
            <div class="empty"><i class="ti ti-trash"></i><p>Corbeille vide</p></div>
        </td></tr>
        <?php else: ?>
        <?php foreach ($etudiants as $e): ?>
        <tr>
            <td style="color:#94a3b8"><?= $e['id'] ?></td>
            <td style="font-weight:600"><?= htmlspecialchars($e['prenom_fr'] . ' ' . $e['nom_fr']) ?></td>
            <td style="font-family:monospace"><?= htmlspecialchars($e['massar']) ?></td>
            <td><?= htmlspecialchars($e['cin']) ?></td>
            <td><?= htmlspecialchars($e['email']) ?></td>
            <td style="color:#94a3b8;font-size:12px"><?= date('d/m/Y H:i', strtotime($e['deleted_at'])) ?></td>
            <td><span class="badge-deleted">Supprimé</span></td>
            <td>
                <a href="restaurer.php?id=<?= $e['id'] ?>" class="btn-restore"
                   onclick="return confirm('Restaurer cet étudiant ?')">
                    <i class="ti ti-arrow-back-up"></i> Restaurer
                </a>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>
<?php layout_end(); ?>