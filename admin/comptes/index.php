<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../includes/auth.php';

if (!isset($_SESSION['utilisateur_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ' . BASE_URL . 'login/index.php');
    exit;
}

$search = trim($_GET['search'] ?? '');
$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = 15;
$offset = ($page - 1) * $limit;

$where  = '';
$params = [];
if ($search) {
    $where  = "WHERE u.login LIKE ? OR u.role LIKE ?";
    $params = ["%$search%", "%$search%"];
}

$total = $pdo->prepare("SELECT COUNT(*) FROM utilisateurs u $where");
$total->execute($params);
$totalCount = $total->fetchColumn();
$totalPages = ceil($totalCount / $limit);

$stmt = $pdo->prepare("SELECT u.*, e.nom_fr AS etudiant_nom, en.nom_fr AS enseignant_nom
    FROM utilisateurs u
    LEFT JOIN etudiants   e  ON u.etudiant_id  = e.id
    LEFT JOIN enseignants en ON u.enseignant_id = en.id
    $where ORDER BY u.id DESC LIMIT $limit OFFSET $offset");
$stmt->execute($params);
$users = $stmt->fetchAll();

$success = $_SESSION['success'] ?? null;
$error   = $_SESSION['error']   ?? null;
unset($_SESSION['success'], $_SESSION['error']);

$page_title  = 'Gestion des comptes';
$active_menu = 'admin_comptes';
require_once __DIR__ . '/../../includes/layout.php';
?>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">

<style>
.page-header-band{background:#1565C0;margin:-24px -24px 24px -24px;padding:20px 28px;display:flex;align-items:center;justify-content:space-between}
.page-header-band h1{font-size:18px;font-weight:700;color:#fff;display:flex;align-items:center;gap:10px;margin:0}
.btn-new{background:rgba(255,255,255,.2);color:#fff;border:1px solid rgba(255,255,255,.4);padding:8px 18px;border-radius:8px;font-size:13px;font-weight:600;text-decoration:none;display:flex;align-items:center;gap:6px;transition:background .2s}
.btn-new:hover{background:rgba(255,255,255,.32);color:#fff}
.search-bar{background:#fff;border-radius:12px;padding:12px 16px;display:flex;align-items:center;gap:10px;margin-bottom:20px;border:1px solid #e8eaf0}
.search-bar input{border:none;outline:none;flex:1;font-size:13.5px;color:#1a1f36;background:transparent}
.search-bar button{background:#1565C0;color:#fff;border:none;padding:6px 16px;border-radius:8px;font-size:13px;cursor:pointer;font-weight:600}
.search-bar .reset-link{color:#94a3b8;font-size:13px;text-decoration:none;white-space:nowrap}
.table-card{background:#fff;border-radius:14px;border:1px solid #e8eaf0;overflow:hidden}
.table-card-header{padding:14px 20px;border-bottom:1px solid #e8eaf0;font-size:13px;color:#94a3b8;font-weight:600}
table{width:100%;border-collapse:collapse;font-size:13.5px}
thead th{background:#f8fafc;padding:10px 16px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#94a3b8;border-bottom:1px solid #e8eaf0;text-align:left}
tbody td{padding:12px 16px;border-bottom:1px solid #f1f5f9;vertical-align:middle}
tbody tr:last-child td{border-bottom:none}
tbody tr:hover td{background:#E3F2FD}
.avatar{width:32px;height:32px;border-radius:50%;background:#E3F2FD;color:#1565C0;font-weight:700;font-size:13px;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.badge{display:inline-flex;align-items:center;gap:4px;padding:3px 10px;border-radius:20px;font-size:11.5px;font-weight:600}
.badge-admin{background:#E3F2FD;color:#1565C0}
.badge-enseignant{background:#fff8e1;color:#b07b00}
.badge-etudiant{background:#e0f7fa;color:#00796b}
.badge-actif{background:#dcfce7;color:#16a34a}
.badge-verrou{background:#fee2e2;color:#dc2626}
.badge-desactive{background:#f1f3f5;color:#555}
.action-btn{width:30px;height:30px;border-radius:8px;border:none;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;font-size:15px;transition:all .15s;text-decoration:none}
.btn-pause{background:#fff8e1;color:#b07b00}
.btn-play{background:#dcfce7;color:#16a34a}
.btn-key{background:#f1f3f5;color:#555}
.btn-role{background:#e0f7fa;color:#00796b}
.btn-eye{background:#f5f0ff;color:#7c3aed}
.pagination{display:flex;justify-content:center;gap:4px;margin-top:20px;list-style:none;padding:0}
.pagination .page-item .page-link{padding:6px 12px;border-radius:8px;border:1px solid #e8eaf0;color:#1565C0;font-size:13px;text-decoration:none}
.pagination .page-item.active .page-link{background:#1565C0;color:#fff;border-color:#1565C0}
.modal-backdrop-custom{display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:1040}
.modal-backdrop-custom.show{display:block}
.modal-box-custom{position:fixed;top:50%;left:50%;transform:translate(-50%,-50%);background:#fff;border-radius:14px;width:360px;max-width:94vw;padding:24px;z-index:1050;box-shadow:0 8px 40px rgba(0,0,0,.18)}
.modal-box-custom .modal-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:18px}
.modal-box-custom .modal-head h6{font-size:15px;font-weight:700;color:#1a1f36;margin:0}
.modal-box-custom .modal-head button{background:none;border:none;font-size:20px;color:#94a3b8;cursor:pointer;line-height:1}
.modal-box-custom select{width:100%;padding:9px 12px;border:1px solid #e8eaf0;border-radius:8px;font-size:13.5px;color:#1a1f36;outline:none;font-family:inherit}
.modal-box-custom select:focus{border-color:#1565C0}
.modal-box-custom .modal-foot{display:flex;gap:8px;justify-content:flex-end;margin-top:18px}
.modal-box-custom .modal-foot .btn-valider{background:#1565C0;color:#fff;border:none;padding:7px 18px;border-radius:8px;font-size:13px;font-weight:600;cursor:pointer;font-family:inherit}
.modal-box-custom .modal-foot .btn-annuler{background:none;border:1px solid #e8eaf0;color:#94a3b8;padding:7px 18px;border-radius:8px;font-size:13px;cursor:pointer;font-family:inherit}
</style>

<div class="page-header-band">
    <div style="display:flex;align-items:center;gap:10px">
        <h1><i class="ti ti-users"></i> Gestion des comptes</h1>
        <span style="background:rgba(255,255,255,.25);color:#fff;font-size:13px;font-weight:500;padding:3px 12px;border-radius:20px"><?= $totalCount ?> compte(s)</span>
    </div>
    <a href="<?= BASE_URL ?>admin/comptes/create.php" class="btn-new">
        <i class="ti ti-plus"></i> Nouveau compte
    </a>
</div>

<?php if ($success): ?>
<div class="alert alert-success"><i class="ti ti-circle-check"></i><?= htmlspecialchars($success) ?></div>
<?php endif; ?>
<?php if ($error): ?>
<div class="alert alert-danger"><i class="ti ti-alert-circle"></i><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<form class="search-bar">
    <i class="ti ti-search" style="color:#94a3b8;font-size:18px"></i>
    <input type="text" name="search" placeholder="Rechercher par login ou rôle..." value="<?= htmlspecialchars($search) ?>">
    <button type="submit">Rechercher</button>
    <?php if ($search): ?>
    <a href="?" class="reset-link">✕ Réinitialiser</a>
    <?php endif; ?>
</form>

<div class="table-card">
    <div class="table-card-header"><i class="ti ti-list"></i> <?= $totalCount ?> compte(s) trouvé(s)</div>
    <div style="overflow-x:auto">
    <table>
        <thead>
            <tr>
                <th>Login</th>
                <th>Rôle</th>
                <th>Personne liée</th>
                <th>Statut</th>
                <th style="text-align:right">Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($users as $u): ?>
        <tr>
            <td>
                <div style="display:flex;align-items:center;gap:10px">
                    <div class="avatar"><?= strtoupper(substr($u['login'],0,1)) ?></div>
                    <strong><?= htmlspecialchars($u['login']) ?></strong>
                </div>
            </td>
            <td><span class="badge badge-<?= $u['role'] ?>"><?= $u['role'] ?></span></td>
            <td style="color:#94a3b8;font-size:13px"><?= htmlspecialchars($u['etudiant_nom'] ?? $u['enseignant_nom'] ?? '—') ?></td>
            <td>
                <?php if ($u['locked']): ?>
                    <span class="badge badge-verrou"><i class="ti ti-lock"></i> Verrouillé</span>
                <?php elseif (!$u['enabled']): ?>
                    <span class="badge badge-desactive"><i class="ti ti-ban"></i> Désactivé</span>
                <?php else: ?>
                    <span class="badge badge-actif"><i class="ti ti-circle-check"></i> Actif</span>
                <?php endif; ?>
            </td>
            <td style="text-align:right">
                <?php if ($u['id'] != $_SESSION['utilisateur_id']): ?>
                <div style="display:flex;justify-content:flex-end;gap:4px">
                    <form method="POST" action="<?= BASE_URL ?>admin/comptes/actions.php" style="display:inline">
                        <input type="hidden" name="action" value="toggle_enabled">
                        <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                        <button class="action-btn <?= $u['enabled'] ? 'btn-pause' : 'btn-play' ?>" title="<?= $u['enabled'] ? 'Désactiver' : 'Activer' ?>">
                            <i class="ti <?= $u['enabled'] ? 'ti-player-pause' : 'ti-player-play' ?>"></i>
                        </button>
                    </form>
                    <form method="POST" action="<?= BASE_URL ?>admin/comptes/reset_password.php" onsubmit="return confirm('Réinitialiser le mot de passe ?')" style="display:inline">
                        <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                        <button class="action-btn btn-key" title="Réinitialiser MDP"><i class="ti ti-key"></i></button>
                    </form>
                    <button class="action-btn btn-role"
                        onclick="ouvrirModalRole(<?= $u['id'] ?>, '<?= htmlspecialchars($u['login'], ENT_QUOTES) ?>', '<?= $u['role'] ?>')"
                        title="Changer rôle">
                        <i class="ti ti-adjustments"></i>
                    </button>
                    <a href="<?= BASE_URL ?>admin/logs/actions.php?user_id=<?= $u['id'] ?>" class="action-btn btn-eye" title="Voir actions">
                        <i class="ti ti-eye"></i>
                    </a>
                </div>
                <?php else: ?>
                   <span class="badge" style="background:#E3F2FD;color:#1565C0"><i class="ti ti-star"></i> Mon compte</span>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($users)): ?>
        <tr><td colspan="5" style="text-align:center;padding:40px;color:#94a3b8">
            <i class="ti ti-users-off" style="font-size:2rem;display:block;margin-bottom:8px"></i>
            Aucun compte trouvé
        </td></tr>
        <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>

<?php if ($totalPages > 1): ?>
<ul class="pagination">
    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
    <li class="page-item <?= $i==$page?'active':'' ?>">
        <a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>"><?= $i ?></a>
    </li>
    <?php endfor; ?>
</ul>
<?php endif; ?>

<div class="modal-backdrop-custom" id="modalBackdrop" onclick="fermerModalRole()"></div>
<div class="modal-box-custom" id="modalRole" style="display:none">
    <div class="modal-head">
        <h6>Changer le rôle — <span id="modal-login"></span></h6>
        <button onclick="fermerModalRole()">×</button>
    </div>
    <form method="POST" action="<?= BASE_URL ?>admin/comptes/actions.php">
        <input type="hidden" name="action" value="change_role">
        <input type="hidden" name="user_id" id="modal-user-id">
        <select name="role" id="modal-role">
            <option value="admin">Admin</option>
            <option value="enseignant">Enseignant</option>
            <option value="etudiant">Étudiant</option>
        </select>
        <div class="modal-foot">
            <button type="button" class="btn-annuler" onclick="fermerModalRole()">Annuler</button>
            <button type="submit" class="btn-valider">Valider</button>
        </div>
    </form>
</div>

<script>
function ouvrirModalRole(id, login, role) {
    document.getElementById('modal-user-id').value = id;
    document.getElementById('modal-login').textContent = login;
    document.getElementById('modal-role').value = role;
    document.getElementById('modalRole').style.display = 'block';
    document.getElementById('modalBackdrop').classList.add('show');
}
function fermerModalRole() {
    document.getElementById('modalRole').style.display = 'none';
    document.getElementById('modalBackdrop').classList.remove('show');
}
</script>

<?php layout_end(); ?>