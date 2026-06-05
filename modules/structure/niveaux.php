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
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['libelle'])) {
    $libelle    = trim($_POST['libelle']);
    $filiere_id = $_POST['filiere_id'];

    if (empty($libelle) || empty($filiere_id)) {
        $erreur = 'Veuillez remplir tous les champs obligatoires.';
    } else {
        try {
            $pdo->prepare('INSERT INTO niveaux (libelle, filiere_id) VALUES (?, ?)')
                ->execute([$libelle, $filiere_id]);
            $succes = 'Niveau ajouté avec succès !';
        } catch (PDOException $e) {
            $erreur = 'Erreur : ' . $e->getMessage();
        }
    }
}

if (isset($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    try {
        $pdo->prepare('DELETE FROM niveaux WHERE id = ?')->execute([$delete_id]);
        header('Location: niveaux.php');
        exit;
    } catch (PDOException $e) {
        $erreur = 'Erreur lors de la suppression : ' . $e->getMessage();
    }
}

$filieres = $pdo->query('SELECT * FROM filieres ORDER BY alias')->fetchAll();

$niveaux = $pdo->query('
    SELECT n.*, f.alias AS filiere_alias, f.intitule AS filiere_intitule,
           COUNT(DISTINCT c.id) AS nb_classes,
           COUNT(DISTINCT m.id) AS nb_modules
    FROM niveaux n
    JOIN filieres f ON n.filiere_id = f.id
    LEFT JOIN classes c ON c.niveau_id = n.id
    LEFT JOIN modules m ON m.niveau_id = n.id
    GROUP BY n.id
    ORDER BY f.alias, n.libelle
')->fetchAll();

$page_title  = 'Niveaux';
$active_menu = 'struct_niveaux';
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
.grid-2{display:grid;grid-template-columns:1fr 1fr;gap:14px}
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
.badge{padding:3px 10px;border-radius:20px;font-size:11px;font-weight:600;display:inline-block}
.badge-f{background:#E3F2FD;color:#1565C0}
.badge-c{background:#dcfce7;color:#16a34a}
.badge-m{background:#fef3c7;color:#b45309}
.btn-del{background:#fee2e2;color:#dc2626;border:none;padding:5px 10px;border-radius:8px;cursor:pointer;text-decoration:none;font-size:12px;display:inline-flex;align-items:center}
.btn-del:hover{background:#dc2626;color:#fff}
.empty{text-align:center;padding:40px;color:#94a3b8}
.empty i{font-size:2rem;display:block;margin-bottom:8px;color:#cbd5e1}
</style>

<div class="page-header-band">
    <h1><i class="ti ti-stack"></i> Niveaux</h1>
    <button class="btn-new" onclick="document.getElementById('form-add').classList.toggle('show')">
        <i class="ti ti-plus"></i> Nouveau niveau
    </button>
</div>

<?php if ($succes): ?>
<div class="alert-s"><i class="ti ti-check"></i> <?= htmlspecialchars($succes) ?></div>
<?php endif; ?>
<?php if ($erreur): ?>
<div class="alert-e"><i class="ti ti-alert-circle"></i> <?= htmlspecialchars($erreur) ?></div>
<?php endif; ?>

<div class="form-add <?= ($erreur)?'show':'' ?>" id="form-add">
    <div class="form-title"><i class="ti ti-plus"></i> Ajouter un niveau</div>
    <form method="POST">
        <div class="grid-2">
            <div class="field">
                <label>Libellé du niveau *</label>
                <input type="text" name="libelle" placeholder="ex: GI1 - Première Année" required>
            </div>
            <div class="field">
                <label>Filière associée *</label>
                <select name="filiere_id" required>
                    <option value="">— Choisir —</option>
                    <?php foreach ($filieres as $f): ?>
                    <option value="<?= $f['id'] ?>"><?= htmlspecialchars($f['alias'] . ' — ' . $f['intitule']) ?></option>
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
        <thead>
            <tr>
                <th>Filière</th>
                <th>Libellé Niveau</th>
                <th>Classes associées</th>
                <th>Modules associés</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($niveaux)): ?>
        <tr>
            <td colspan="5">
                <div class="empty"><i class="ti ti-layers-intersect"></i><p>Aucun niveau enregistré</p></div>
            </td>
        </tr>
        <?php else: ?>
        <?php foreach ($niveaux as $n): ?>
        <tr>
            <td>
                <span class="badge badge-f" title="<?= htmlspecialchars($n['filiere_intitule']) ?>">
                    <?= htmlspecialchars($n['filiere_alias']) ?>
                </span>
            </td>
            <td><strong><?= htmlspecialchars($n['libelle']) ?></strong></td>
            <td><span class="badge badge-c"><?= $n['nb_classes'] ?> classe(s)</span></td>
            <td><span class="badge badge-m"><?= $n['nb_modules'] ?> module(s)</span></td>
            <td>
                <a href="?delete=<?= $n['id'] ?>" class="btn-del" onclick="return confirm('Attention : la suppression de ce niveau supprimera également toutes les classes et modules rattachés. Continuer ?')">
                    <i class="ti ti-trash"></i>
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