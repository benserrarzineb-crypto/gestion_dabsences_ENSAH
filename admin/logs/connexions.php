<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../includes/auth.php';

if (!isset($_SESSION['utilisateur_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ' . BASE_URL . 'login/index.php');
    exit;
}

$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = 20;
$offset = ($page - 1) * $limit;

$total      = $pdo->query("SELECT COUNT(*) FROM connexion_logs")->fetchColumn();
$totalPages = ceil($total / $limit);

$stmt = $pdo->prepare("
    SELECT cl.*, u.login, u.role
    FROM connexion_logs cl
    JOIN utilisateurs u ON cl.user_id = u.id
    ORDER BY cl.connected_at DESC
    LIMIT $limit OFFSET $offset
");
$stmt->execute();
$logs = $stmt->fetchAll();

$page_title  = 'Historique des connexions';
$active_menu = 'admin_logs';
require_once __DIR__ . '/../../includes/layout.php';
?>
<style>
.page-header-band{background:#1565C0;margin:-24px -24px 24px -24px;padding:20px 28px}
.page-header-band h1{font-size:18px;font-weight:700;color:#fff;display:flex;align-items:center;gap:10px;margin:0}

.logs-card{background:#fff;border-radius:16px;border:1px solid #e8eaf0;overflow:hidden;margin-bottom:20px}
.logs-card-header{padding:16px 22px;border-bottom:1px solid #f0f2f8;display:flex;align-items:center;justify-content:space-between}
.logs-card-header span{font-size:13px;color:#94a3b8;font-weight:600}
.logs-count{background:#E3F2FD;color:#1565C0;font-size:12px;font-weight:700;padding:3px 10px;border-radius:20px}

.logs-table{width:100%;border-collapse:collapse}
.logs-table thead tr{background:#fafbff;border-bottom:1px solid #e8eaf0}
.logs-table thead th{padding:11px 18px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:#94a3b8;text-align:left}
.logs-table tbody tr{border-bottom:1px solid #f5f6fa;transition:background .15s}
.logs-table tbody tr:hover{background:#E3F2FD}
.logs-table tbody tr:last-child{border-bottom:none}
.logs-table td{padding:12px 18px;font-size:13.5px;color:#374151}

.user-cell{display:flex;align-items:center;gap:10px}
.user-avatar{width:34px;height:34px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:700;flex-shrink:0}

.role-badge{display:inline-flex;align-items:center;gap:4px;font-size:11px;font-weight:600;padding:3px 10px;border-radius:20px}
.role-admin{background:#ede9fe;color:#7c3aed}
.role-enseignant{background:#fef3c7;color:#d97706}
.role-etudiant{background:#d1fae5;color:#059669}

.ip-cell{font-family:monospace;font-size:12.5px;color:#1565C0;background:#E3F2FD;padding:3px 8px;border-radius:6px;display:inline-block}
.date-cell{font-size:12.5px;color:#6b7280}

.pagination-wrap{display:flex;align-items:center;justify-content:center;gap:6px;padding:16px}
.page-btn{width:32px;height:32px;border-radius:8px;border:1px solid #e8eaf0;background:#fff;display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:500;color:#374151;text-decoration:none;transition:all .15s}
.page-btn:hover{border-color:#1565C0;color:#1565C0;background:#E3F2FD}
.page-btn.active{background:#1565C0;color:#fff;border-color:#1565C0}
</style>

<div class="page-header-band">
    <h1><i class="ti ti-clock-history"></i> Historique des connexions</h1>
</div>

<div class="logs-card">
    <div class="logs-card-header">
        <span><i class="ti ti-table"></i> Liste des connexions</span>
        <span class="logs-count"><?= $total ?> entrée(s)</span>
    </div>
    <div style="overflow-x:auto">
    <table class="logs-table">
        <thead>
            <tr>
                <th>#</th>
                <th>Utilisateur</th>
                <th>Rôle</th>
                <th>Adresse IP</th>
                <th>Date / Heure</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($logs)): ?>
        <tr>
            <td colspan="5" style="text-align:center;padding:3rem;color:#94a3b8;font-size:13px">
                <i class="ti ti-database-off" style="font-size:32px;display:block;margin-bottom:8px;opacity:.4"></i>
                Aucune connexion enregistrée
            </td>
        </tr>
        <?php else: ?>
        <?php foreach ($logs as $i => $log):
            $initial = strtoupper(mb_substr($log['login'], 0, 1));
            $colors = [
                'admin'      => ['bg'=>'#ede9fe','color'=>'#7c3aed'],
                'enseignant' => ['bg'=>'#fef3c7','color'=>'#d97706'],
                'etudiant'   => ['bg'=>'#d1fae5','color'=>'#059669']
            ];
            $c = $colors[$log['role']] ?? ['bg'=>'#E3F2FD','color'=>'#1565C0'];
        ?>
        <tr>
            <td style="color:#94a3b8;font-size:12px"><?= $offset + $i + 1 ?></td>
            <td>
                <div class="user-cell">
                    <div class="user-avatar" style="background:<?= $c['bg'] ?>;color:<?= $c['color'] ?>">
                        <?= $initial ?>
                    </div>
                    <strong style="font-size:13.5px"><?= htmlspecialchars($log['login']) ?></strong>
                </div>
            </td>
            <td>
                <?php $roleClass = match($log['role']) {'admin'=>'role-admin','enseignant'=>'role-enseignant',default=>'role-etudiant'}; ?>
                <span class="role-badge <?= $roleClass ?>"><?= htmlspecialchars($log['role']) ?></span>
            </td>
            <td><span class="ip-cell"><?= htmlspecialchars($log['ip_address']) ?></span></td>
            <td class="date-cell">
                <i class="ti ti-calendar" style="font-size:12px;margin-right:4px"></i>
                <?= date('d/m/Y H:i:s', strtotime($log['connected_at'])) ?>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
    </div>

    <?php if ($totalPages > 1): ?>
    <div class="pagination-wrap">
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
        <a href="?page=<?= $i ?>" class="page-btn <?= $i == $page ? 'active' : '' ?>"><?= $i ?></a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
</div>

<?php layout_end(); ?>