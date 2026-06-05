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
$niveaux = $pdo->query('SELECT n.*,f.alias AS filiere_alias FROM niveaux n JOIN filieres f ON n.filiere_id=f.id ORDER BY f.alias,n.libelle')->fetchAll();

if (isset($_POST['titre'])) {
    try {
        $pdo->prepare('INSERT INTO modules (code,titre,niveau_id) VALUES (?,?,?)')->execute([trim($_POST['code']),trim($_POST['titre']),$_POST['niveau_id']]);
        $succes = 'Module ajouté avec succès !';
    } catch (PDOException $e) { $erreur = 'Erreur : ' . $e->getMessage(); }
}

if (isset($_GET['delete'])) {
    $pdo->prepare('DELETE FROM modules WHERE id=?')->execute([$_GET['delete']]);
    header('Location: modules.php'); exit;
}

$modules = $pdo->query('SELECT m.*,n.libelle AS niveau_libelle,f.alias AS filiere_alias,COUNT(DISTINCT e.id) AS nb_elements FROM modules m LEFT JOIN niveaux n ON m.niveau_id=n.id LEFT JOIN filieres f ON n.filiere_id=f.id LEFT JOIN elements e ON e.module_id=m.id GROUP BY m.id ORDER BY f.alias,m.code')->fetchAll();

$page_title  = 'Modules';
$active_menu = 'struct_modules';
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
.table-card{background:#fff;border-radius:14px;border:1px solid #e8eaf0;overflow:hidden}
table{width:100%;border-collapse:collapse}
thead{background:#1565C0}
thead th{color:#fff;padding:11px 16px;font-size:12px;font-weight:600;text-align:left}
tbody tr{border-bottom:1px solid #f1f5f9;transition:background .15s}
tbody tr:hover{background:#E3F2FD}
tbody tr:last-child{border-bottom:none}
tbody td{padding:12px 16px;font-size:13px;color:#374151;vertical-align:middle}
.badge{padding:3px 10px;border-radius:20px;font-size:11px;font-weight:600}
.badge-f{background:#E3F2FD;color:#1565C0}
.badge-n{background:#fef3c7;color:#b45309}
.badge-el{background:#dcfce7;color:#16a34a}
.btn-el{background:#E3F2FD;color:#1565C0;border:none;padding:5px 10px;border-radius:8px;cursor:pointer;text-decoration:none;font-size:12px;display:inline-flex;align-items:center;gap:4px;font-weight:600}
.btn-el:hover{background:#1565C0;color:#fff}
.btn-del{background:#fee2e2;color:#dc2626;border:none;padding:5px 10px;border-radius:8px;cursor:pointer;text-decoration:none;font-size:12px;display:inline-flex;align-items:center}
.empty{text-align:center;padding:40px;color:#94a3b8}
.empty i{font-size:2rem;display:block;margin-bottom:8px;color:#cbd5e1}
</style>

<div class="page-header-band">
    <h1><i class="ti ti-book"></i> Modules</h1>
    <button class="btn-new" onclick="document.getElementById('form-add').classList.toggle('show')">
        <i class="ti ti-plus"></i> Nouveau module
    </button>
</div>

<?php if ($succes): ?>
<div class="alert-s"><i class="ti ti-check"></i> <?= htmlspecialchars($succes) ?></div>
<?php endif; ?>
<?php if ($erreur): ?>
<div class="alert-e"><i class="ti ti-alert-circle"></i> <?= htmlspecialchars($erreur) ?></div>
<?php endif; ?>

<div class="form-add <?= ($succes||$erreur)?'show':'' ?>" id="form-add">
    <div class="form-title"><i class="ti ti-plus"></i> Ajouter un module</div>
    <form method="POST">
        <div class="grid-3">
            <div class="field"><label>Code *</label><input type="text" name="code" placeholder="ex: INF301" required></div>
            <div class="field"><label>Titre *</label><input type="text" name="titre" placeholder="ex: Base de données" required></div>
            <div class="field">
                <label>Niveau *</label>
                <select name="niveau_id" required>
                    <option value="">— Choisir —</option>
                    <?php foreach ($niveaux as $n): ?>
                    <option value="<?= $n['id'] ?>"><?= htmlspecialchars($n['filiere_alias'] . ' — ' . $n['libelle']) ?></option>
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

<div class="table-card">
    <div style="overflow-x:auto">
    <table>
        <thead><tr><th>Code</th><th>Titre</th><th>Filière</th><th>Niveau</th><th>Éléments</th><th>Actions</th></tr></thead>
        <tbody>
        <?php if (empty($modules)): ?>
        <tr><td colspan="6"><div class="empty"><i class="ti ti-book-off"></i><p>Aucun module enregistré</p></div></td></tr>
        <?php else: ?>
        <?php foreach ($modules as $m): ?>
        <tr>
            <td><strong><?= htmlspecialchars($m['code']) ?></strong></td>
            <td><?= htmlspecialchars($m['titre']) ?></td>
            <td><?= $m['filiere_alias'] ? '<span class="badge badge-f">'.htmlspecialchars($m['filiere_alias']).'</span>' : '—' ?></td>
            <td><?= $m['niveau_libelle'] ? '<span class="badge badge-n">'.htmlspecialchars($m['niveau_libelle']).'</span>' : '—' ?></td>
            <td><span class="badge badge-el"><?= $m['nb_elements'] ?> élément(s)</span></td>
            <td>
                <div style="display:flex;gap:6px">
                    <a href="elements.php?module_id=<?= $m['id'] ?>" class="btn-el"><i class="ti ti-list"></i> Éléments</a>
                    <a href="?delete=<?= $m['id'] ?>" class="btn-del" onclick="return confirm('Supprimer ce module ?')"><i class="ti ti-trash"></i></a>
                </div>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>
<?php layout_end(); ?>