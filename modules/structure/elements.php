<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../includes/auth.php';

if (!isset($_SESSION['utilisateur_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ' . BASE_URL . 'login/index.php');
    exit;
}

$erreur = null;
$succes = null;
$module_id = $_GET['module_id'] ?? '';

$modules = $pdo->query('SELECT m.*,f.alias AS filiere_alias FROM modules m LEFT JOIN niveaux n ON m.niveau_id=n.id LEFT JOIN filieres f ON n.filiere_id=f.id ORDER BY f.alias,m.code')->fetchAll();

if (isset($_POST['titre'])) {
    try {
        $pdo->prepare('INSERT INTO elements (code,titre,module_id) VALUES (?,?,?)')->execute([trim($_POST['code']),trim($_POST['titre']),$_POST['module_id']]);
        $succes = 'Élément ajouté avec succès !';
    } catch (PDOException $e) { $erreur = 'Erreur : ' . $e->getMessage(); }
}

if (isset($_GET['delete'])) {
    $pdo->prepare('DELETE FROM elements WHERE id=?')->execute([$_GET['delete']]);
    header('Location: elements.php' . ($module_id ? '?module_id='.$module_id : '')); exit;
}

if ($module_id) {
    $stmt = $pdo->prepare('SELECT e.*,m.titre AS module_titre,m.code AS module_code,f.alias AS filiere_alias FROM elements e JOIN modules m ON e.module_id=m.id LEFT JOIN niveaux n ON m.niveau_id=n.id LEFT JOIN filieres f ON n.filiere_id=f.id WHERE e.module_id=? ORDER BY e.code');
    $stmt->execute([$module_id]);
} else {
    $stmt = $pdo->query('SELECT e.*,m.titre AS module_titre,m.code AS module_code,f.alias AS filiere_alias FROM elements e JOIN modules m ON e.module_id=m.id LEFT JOIN niveaux n ON m.niveau_id=n.id LEFT JOIN filieres f ON n.filiere_id=f.id ORDER BY f.alias,m.code,e.code');
}
$elements = $stmt->fetchAll();

$page_title  = 'Éléments';
$active_menu = 'struct_elements';
require_once __DIR__ . '/../../includes/layout.php';
?>
<style>
.page-header-band{background:#1565C0;margin:-24px -24px 24px -24px;padding:20px 28px;display:flex;align-items:center;justify-content:space-between}
.page-header-band h1{font-size:18px;font-weight:700;color:#fff;display:flex;align-items:center;gap:10px;margin:0}
.btn-new{background:rgba(255,255,255,.2);color:#fff;border:1px solid rgba(255,255,255,.4);padding:8px 18px;border-radius:8px;font-size:13px;font-weight:600;cursor:pointer;display:flex;align-items:center;gap:6px}
.btn-new:hover{background:rgba(255,255,255,.32)}
.alert-s{background:#e8f5e9;border:1px solid #a5d6a7;border-radius:10px;padding:10px 16px;margin-bottom:16px;font-size:13px;color:#1D9E75;display:flex;align-items:center;gap:8px}
.alert-e{background:#fff5f5;border:1px solid #fca5a5;border-radius:10px;padding:10px 16px;margin-bottom:16px;font-size:13px;color:#dc2626;display:flex;align-items:center;gap:8px}
.form-add{background:#fff;border-radius:14px;border:1px solid #e8eaf0;padding:22px;margin-bottom:20px;display:none}
.form-add.show{display:block}
.form-title{font-size:14px;font-weight:700;color:#1a1f36;margin-bottom:14px;padding-bottom:10px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;gap:8px}
.form-title i{color:#1565C0}
.grid-3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px}
.field{margin-bottom:12px}
.field label{font-size:11px;color:#7b809a;font-weight:700;display:block;margin-bottom:5px;text-transform:uppercase;letter-spacing:.5px}
.field input,.field select{width:100%;border:1.5px solid #e2e8f0;border-radius:10px;padding:9px 14px;font-size:13.5px;outline:none;font-family:inherit;transition:border-color .2s;background:#fafbff}
.field input:focus,.field select:focus{border-color:#1565C0;box-shadow:0 0 0 3px rgba(21,101,192,.12)}
.btn-group{display:flex;justify-content:flex-end;gap:8px;margin-top:12px}
.btn-cancel{background:#f1f5f9;color:#475569;border:none;padding:8px 16px;border-radius:8px;font-size:13px;cursor:pointer}
.btn-save{background:#1565C0;color:#fff;border:none;padding:8px 18px;border-radius:8px;font-size:13px;cursor:pointer;font-weight:600;display:flex;align-items:center;gap:6px}
.btn-save:hover{background:#0D47A1}
.filter-bar{background:#fff;border-radius:12px;border:1px solid #e8eaf0;padding:12px 16px;margin-bottom:16px;display:flex;align-items:center;gap:10px}
.filter-bar select{border:1.5px solid #e2e8f0;border-radius:8px;padding:8px 14px;font-size:13px;outline:none;font-family:inherit;flex:1}
.filter-bar select:focus{border-color:#1565C0}
.table-card{background:#fff;border-radius:14px;border:1px solid #e8eaf0;overflow:hidden}
table{width:100%;border-collapse:collapse}
thead{background:#1565C0}
thead th{color:#fff;padding:11px 16px;font-size:12px;font-weight:600;text-align:left}
tbody tr{border-bottom:1px solid #f1f5f9;transition:background .15s}
tbody tr:hover{background:#E3F2FD}
tbody tr:last-child{border-bottom:none}
tbody td{padding:12px 16px;font-size:13px;color:#374151;vertical-align:middle}
.badge{padding:3px 10px;border-radius:20px;font-size:11px;font-weight:600}
.badge-m{background:#E3F2FD;color:#1565C0}
.badge-f{background:#fef3c7;color:#b45309}
.btn-del{background:#fee2e2;color:#dc2626;border:none;padding:5px 10px;border-radius:8px;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center}
.empty{text-align:center;padding:40px;color:#94a3b8}
.empty i{font-size:2rem;display:block;margin-bottom:8px;color:#cbd5e1}
</style>

<div class="page-header-band">
    <h1><i class="ti ti-list"></i> Éléments</h1>
    <button class="btn-new" onclick="document.getElementById('form-add').classList.toggle('show')">
        <i class="ti ti-plus"></i> Nouvel élément
    </button>
</div>

<?php if ($succes): ?>
<div class="alert-s"><i class="ti ti-check"></i> <?= htmlspecialchars($succes) ?></div>
<?php endif; ?>
<?php if ($erreur): ?>
<div class="alert-e"><i class="ti ti-alert-circle"></i> <?= htmlspecialchars($erreur) ?></div>
<?php endif; ?>

<div class="form-add <?= ($succes||$erreur)?'show':'' ?>" id="form-add">
    <div class="form-title"><i class="ti ti-plus"></i> Ajouter un élément</div>
    <form method="POST">
        <div class="grid-3">
            <div class="field"><label>Code *</label><input type="text" name="code" placeholder="ex: INF301-E1" required></div>
            <div class="field"><label>Titre *</label><input type="text" name="titre" placeholder="ex: Algèbre relationnelle" required></div>
            <div class="field">
                <label>Module *</label>
                <select name="module_id" required>
                    <option value="">— Choisir —</option>
                    <?php foreach ($modules as $m): ?>
                    <option value="<?= $m['id'] ?>" <?= $module_id==$m['id']?'selected':'' ?>><?= htmlspecialchars($m['titre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="btn-group">
            <button type="button" class="btn-cancel" onclick="document.getElementById('form-add').classList.remove('show')">Annuler</button>
            <button type="submit" class="btn-save"><i class="ti ti-check"></i> Enregistrer</button>
        </div>
    </form>
</div>

<form method="GET" action="">
    <div class="filter-bar">
        <i class="ti ti-filter" style="color:#94a3b8;font-size:18px"></i>
        <select name="module_id" onchange="this.form.submit()">
            <option value="">Tous les modules</option>
            <?php foreach ($modules as $m): ?>
            <option value="<?= $m['id'] ?>" <?= $module_id==$m['id']?'selected':'' ?>><?= htmlspecialchars($m['code'] . ' — ' . $m['titre']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
</form>

<div class="table-card">
    <div style="overflow-x:auto">
    <table>
        <thead><tr><th>Code</th><th>Titre</th><th>Module</th><th>Filière</th><th>Actions</th></tr></thead>
        <tbody>
        <?php if (empty($elements)): ?>
        <tr><td colspan="5"><div class="empty"><i class="ti ti-list-off"></i><p>Aucun élément enregistré</p></div></td></tr>
        <?php else: ?>
        <?php foreach ($elements as $el): ?>
        <tr>
            <td><strong><?= htmlspecialchars($el['code']) ?></strong></td>
            <td><?= htmlspecialchars($el['titre']) ?></td>
            <td><span class="badge badge-m"><?= htmlspecialchars($el['module_code']) ?></span> <?= htmlspecialchars($el['module_titre']) ?></td>
            <td><?= $el['filiere_alias'] ? '<span class="badge badge-f">'.htmlspecialchars($el['filiere_alias']).'</span>' : '—' ?></td>
            <td><a href="?delete=<?= $el['id'] ?><?= $module_id?'&module_id='.$module_id:'' ?>" class="btn-del" onclick="return confirm('Supprimer ?')"><i class="ti ti-trash"></i></a></td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>
<?php layout_end(); ?>