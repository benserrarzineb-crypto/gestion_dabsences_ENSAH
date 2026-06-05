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

if (isset($_POST['intitule'])) {
    try {
        $pdo->prepare('INSERT INTO classes (intitule,niveau_id) VALUES (?,?)')->execute([trim($_POST['intitule']),$_POST['niveau_id']]);
        $succes = 'Classe ajoutée avec succès !';
    } catch (PDOException $e) { $erreur = 'Erreur : ' . $e->getMessage(); }
}

if (isset($_GET['delete'])) {
    $pdo->prepare('DELETE FROM classes WHERE id=?')->execute([$_GET['delete']]);
    header('Location: classes.php'); exit;
}

$classes = $pdo->query('SELECT c.*,n.libelle AS niveau_libelle,f.alias AS filiere_alias,COUNT(DISTINCT i.etudiant_id) AS nb_etudiants FROM classes c JOIN niveaux n ON c.niveau_id=n.id JOIN filieres f ON n.filiere_id=f.id LEFT JOIN inscriptions i ON i.classe_id=c.id GROUP BY c.id ORDER BY f.alias,n.libelle,c.intitule')->fetchAll();

$page_title  = 'Classes';
$active_menu = 'struct_classes';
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
.form-title i{color:#5b6fd6}
.grid-2{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.field{margin-bottom:12px}
.field label{font-size:11px;color:#7b809a;font-weight:700;display:block;margin-bottom:5px;text-transform:uppercase;letter-spacing:.5px}
.field input,.field select{width:100%;border:1.5px solid #e2e8f0;border-radius:10px;padding:9px 14px;font-size:13.5px;outline:none;font-family:inherit;transition:border-color .2s;background:#fafbff}
.field input:focus,.field select:focus{border-color:#5b6fd6}
.btn-group{display:flex;justify-content:flex-end;gap:8px;margin-top:12px}
.btn-cancel{background:#f1f5f9;color:#475569;border:none;padding:8px 16px;border-radius:8px;font-size:13px;cursor:pointer}
.btn-save{background:#5b6fd6;color:#fff;border:none;padding:8px 18px;border-radius:8px;font-size:13px;cursor:pointer;font-weight:600;display:flex;align-items:center;gap:6px}
.grid-cards{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:14px}
.classe-card{background:#fff;border-radius:14px;border:1px solid #e8eaf0;padding:18px;transition:border-color .2s}
.classe-card:hover{border-color:#a5b4fc}
.c-icon{width:46px;height:46px;border-radius:12px;background:#eef1fd;display:flex;align-items:center;justify-content:center;color:#5b6fd6;font-size:22px;margin-bottom:12px}
.badge{padding:3px 10px;border-radius:20px;font-size:11px;font-weight:600}
.badge-f{background:#eef1fd;color:#5b6fd6}
.badge-n{background:#fef3c7;color:#b45309}
.stat-row{display:flex;justify-content:space-between;align-items:center;margin-top:12px;padding-top:12px;border-top:1px solid #f1f5f9}
.btn-view{background:#eef1fd;color:#5b6fd6;border:none;padding:6px 10px;border-radius:8px;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;font-size:13px}
.btn-del{background:#fee2e2;color:#dc2626;border:none;padding:6px 10px;border-radius:8px;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;font-size:13px}
.empty{text-align:center;padding:48px 20px;color:#94a3b8;background:#fff;border-radius:14px;border:1px solid #e8eaf0}
.empty i{font-size:2.5rem;display:block;margin-bottom:10px;color:#cbd5e1}
</style>

<div class="page-header-band">
    <h1><i class="ti ti-chalkboard"></i> Classes</h1>
    <button class="btn-new" onclick="document.getElementById('form-add').classList.toggle('show')">
        <i class="ti ti-plus"></i> Nouvelle classe
    </button>
</div>

<?php if ($succes): ?>
<div class="alert-s"><i class="ti ti-check"></i> <?= htmlspecialchars($succes) ?></div>
<?php endif; ?>
<?php if ($erreur): ?>
<div class="alert-e"><i class="ti ti-alert-circle"></i> <?= htmlspecialchars($erreur) ?></div>
<?php endif; ?>

<div class="form-add <?= ($succes||$erreur)?'show':'' ?>" id="form-add">
    <div class="form-title"><i class="ti ti-plus"></i> Ajouter une classe</div>
    <form method="POST">
        <div class="grid-2">
            <div class="field"><label>Intitulé *</label><input type="text" name="intitule" placeholder="ex: GI3 Option GL" required></div>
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

<?php if (empty($classes)): ?>
<div class="empty"><i class="ti ti-chalkboard"></i><p>Aucune classe enregistrée</p></div>
<?php else: ?>
<div class="grid-cards">
<?php foreach ($classes as $c): ?>
<div class="classe-card">
    <div class="c-icon"><i class="ti ti-chalkboard"></i></div>
    <div style="font-size:15px;font-weight:700;color:#1a1f36;margin-bottom:6px"><?= htmlspecialchars($c['intitule']) ?></div>
    <div style="display:flex;gap:6px;flex-wrap:wrap">
        <span class="badge badge-f"><?= htmlspecialchars($c['filiere_alias']) ?></span>
        <span class="badge badge-n"><?= htmlspecialchars($c['niveau_libelle']) ?></span>
    </div>
    <div class="stat-row">
        <div>
            <div style="font-size:18px;font-weight:700;color:#1a1f36"><?= $c['nb_etudiants'] ?></div>
            <div style="font-size:11px;color:#94a3b8">étudiants</div>
        </div>
        <div style="display:flex;gap:6px">
            <a href="<?= BASE_URL ?>modules/etudiants/liste.php?classe=<?= $c['id'] ?>" class="btn-view"><i class="ti ti-users"></i></a>
            <a href="?delete=<?= $c['id'] ?>" class="btn-del" onclick="return confirm('Supprimer cette classe ?')"><i class="ti ti-trash"></i></a>
        </div>
    </div>
</div>
<?php endforeach; ?>
</div>
<?php endif; ?>

<?php layout_end(); ?>