<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../includes/auth.php';

if (!isset($_SESSION['utilisateur_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ' . BASE_URL . 'login/index.php');
    exit;
}

$userId = (int)($_GET['user_id'] ?? 0);
$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = 20;
$offset = ($page - 1) * $limit;

$user = null;
if ($userId) {
    $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
}

$where      = $userId ? "WHERE al.user_id = $userId" : "";
$total      = $pdo->query("SELECT COUNT(*) FROM action_logs al $where")->fetchColumn();
$totalPages = ceil($total / $limit);

$stmt = $pdo->prepare("
    SELECT al.*, u.login, u.role
    FROM action_logs al
    JOIN utilisateurs u ON al.user_id = u.id
    $where
    ORDER BY al.visited_at DESC
    LIMIT $limit OFFSET $offset
");
$stmt->execute();
$logs = $stmt->fetchAll();

$page_title  = 'Historique des actions';
$active_menu = 'admin_logs_actions';
require_once __DIR__ . '/../../includes/layout.php';
?>
<style>
.page-header-band{background:#1565C0;margin:-24px -24px 24px -24px;padding:20px 28px;display:flex;align-items:center;justify-content:space-between}
.page-header-band h1{font-size:18px;font-weight:700;color:#fff;display:flex;align-items:center;gap:10px;margin:0}
.btn-outline-w{background:rgba(255,255,255,.15);color:#fff;border:1px solid rgba(255,255,255,.3);padding:7px 16px;border-radius:8px;font-size:13px;text-decoration:none;display:inline-flex;align-items:center;gap:6px;transition:background .2s}
.btn-outline-w:hover{background:rgba(255,255,255,.25);color:#fff}

.stats-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:20px}
.stat-box{background:#fff;border-radius:12px;padding:16px;text-align:center;border:1px solid #e8eaf0}
.stat-num{font-size:1.8rem;font-weight:800;line-height:1;margin-bottom:4px}
.stat-lbl{font-size:.75rem;color:#94a3b8;font-weight:500}

.table-card{background:#fff;border-radius:14px;border:1px solid #e8eaf0;overflow:hidden}
.table-card-header{padding:14px 20px;border-bottom:1px solid #e8eaf0;font-size:13px;color:#94a3b8;font-weight:600;display:flex;align-items:center;justify-content:space-between}

.logs-table{width:100%;border-collapse:collapse}
.logs-table thead tr{background:#fafbff;border-bottom:1px solid #e8eaf0}
.logs-table thead th{padding:11px 18px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:#94a3b8;text-align:left}
.logs-table tbody tr{border-bottom:1px solid #f5f6fa;transition:background .15s}
.logs-table tbody tr:hover{background:#E3F2FD}
.logs-table tbody tr:last-child{border-bottom:none}
.logs-table td{padding:12px 18px;font-size:13.5px;color:#374151}

.badge-get{background:#e0f2fe;color:#0369a1;display:inline-flex;align-items:center;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:600}
.badge-post{background:#fef9c3;color:#92400e;display:inline-flex;align-items:center;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:600}
.badge-admin{background:#ede9fe;color:#7c3aed;display:inline-flex;align-items:center;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:600}
.badge-enseignant{background:#fef3c7;color:#d97706;display:inline-flex;align-items:center;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:600}
.badge-etudiant{background:#d1fae5;color:#059669;display:inline-flex;align-items:center;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:600}

.pagination-wrap{display:flex;align-items:center;justify-content:center;gap:6px;padding:16px}
.page-btn{width:32px;height:32px;border-radius:8px;border:1px solid #e8eaf0;background:#fff;display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:500;color:#374151;text-decoration:none;transition:all .15s}
.page-btn:hover{border-color:#1565C0;color:#1565C0;background:#E3F2FD}
.page-btn.active{background:#1565C0;color:#fff;border-color:#1565C0}

@media(max-width:600px){.stats-grid{grid-template-columns:repeat(2,1fr)}}
</style>

<div class="page-header-band">
    <h1>
        <i class="ti ti-history"></i>
        Historique des actions
        <?php if ($user): ?>
        <span style="font-size:14px;opacity:.7">— <?= htmlspecialchars($user['login']) ?></span>
        <?php endif; ?>
    </h1>
    <div style="display:flex;gap:8px">
        <?php if ($userId): ?>
        <a href="actions.php" class="btn-outline-w"><i class="ti ti-list"></i> Voir tous</a>
        <?php endif; ?>
        <a href="<?= BASE_URL ?>admin/comptes/index.php" class="btn-outline-w"><i class="ti ti-arrow-left"></i> Retour</a>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-box"><div class="stat-num" style="color:#1565C0"><?= $total ?></div><div class="stat-lbl">Actions totales</div></div>
    <div class="stat-box"><div class="stat-num" style="color:#0369a1"><?= $totalPages ?></div><div class="stat-lbl">Pages</div></div>
    <div class="stat-box"><div class="stat-num" style="color:#b45309"><?= $page ?></div><div class="stat-lbl">Page actuelle</div></div>
    <div class="stat-box"><div class="stat-num" style="color:#16a34a"><?= $limit ?></div><div class="stat-lbl">Par page</div></div>
</div>

<div class="table-card">
    <div class="table-card-header">
        <span><i class="ti ti-table"></i> <?= $total ?> entrée(s)</span>
    </div>
    <div style="overflow-x:auto">
    <table class="logs-table">
        <thead>
            <tr>
                <th>#</th>
                <th>Utilisateur</th>
                <th>Rôle</th>
                <th>Page visitée</th>
                <th>Méthode</th>
                <th>Date / Heure</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($logs)): ?>
        <tr><td colspan="6" style="text-align:center;padding:3rem;color:#94a3b8;font-size:13px">
            <i class="ti ti-database-off" style="font-size:32px;display:block;margin-bottom:8px;opacity:.4"></i>
            Aucune action enregistrée
        </td></tr>
        <?php else: ?>
        <?php foreach ($logs as $i => $log): ?>
        <tr>
            <td style="color:#94a3b8;font-size:12px"><?= $offset + $i + 1 ?></td>
            <td><strong><?= htmlspecialchars($log['login']) ?></strong></td>
            <td>
                <?php $rc = 'badge-' . ($log['role'] ?? 'etudiant'); ?>
                <span class="<?= $rc ?>"><?= $log['role'] ?></span>
            </td>
            <td><code style="color:#1565C0;background:#E3F2FD;padding:2px 8px;border-radius:5px;font-size:12px"><?= htmlspecialchars($log['page_visited']) ?></code></td>
            <td><span class="<?= $log['method']==='GET'?'badge-get':'badge-post' ?>"><?= $log['method'] ?></span></td>
            <td style="font-size:12.5px;color:#6b7280"><?= date('d/m/Y H:i:s', strtotime($log['visited_at'])) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
    </div>

    <?php if ($totalPages > 1): ?>
    <div class="pagination-wrap">
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
        <a href="?page=<?= $i ?>&user_id=<?= $userId ?>" class="page-btn <?= $i==$page?'active':'' ?>"><?= $i ?></a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
</div>

<?php layout_end(); ?>