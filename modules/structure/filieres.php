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
$enseignants = $pdo->query('SELECT * FROM enseignants ORDER BY nom_fr')->fetchAll();

if (isset($_POST['alias'])) {
    try {
        $pdo->prepare('INSERT INTO filieres (alias,intitule,annee_accreditation,annee_fin_accreditation,coordonnateur_id) VALUES (?,?,?,?,?)')
            ->execute([trim($_POST['alias']),trim($_POST['intitule']),trim($_POST['annee_accreditation']),trim($_POST['annee_fin_accreditation']),$_POST['coordonnateur_id']?:null]);
        $succes = 'Filière ajoutée avec succès !';
    } catch (PDOException $e) { $erreur = 'Erreur : ' . $e->getMessage(); }
}

if (isset($_GET['delete'])) {
    $pdo->prepare('DELETE FROM filieres WHERE id=?')->execute([$_GET['delete']]);
    header('Location: filieres.php'); exit;
}

$filieres = $pdo->query('SELECT f.*,e.nom_fr AS coord_nom,e.prenom_fr AS coord_prenom,COUNT(DISTINCT n.id) AS nb_niveaux,COUNT(DISTINCT i.etudiant_id) AS nb_etudiants FROM filieres f LEFT JOIN enseignants e ON f.coordonnateur_id=e.id LEFT JOIN niveaux n ON n.filiere_id=f.id LEFT JOIN classes c ON c.niveau_id=n.id LEFT JOIN inscriptions i ON i.classe_id=c.id GROUP BY f.id ORDER BY f.alias')->fetchAll();

$page_title  = 'Filières';
$active_menu = 'struct_filieres';
require_once __DIR__ . '/../../includes/layout.php';
?>
<style>
.page-header-band{
    background:#1565C0;
    margin:-24px -24px 24px -24px;
    padding:20px 28px;
    display:flex;
    align-items:center;
    justify-content:space-between;
}
.page-header-band h1{
    font-size:18px;
    font-weight:700;
    color:#fff;
    display:flex;
    align-items:center;
    gap:10px;
    margin:0;
}
.btn-new{background:rgba(255,255,255,.2);color:#fff;border:1px solid rgba(255,255,255,.4);padding:8px 18px;border-radius:8px;font-size:13px;font-weight:600;cursor:pointer;display:flex;align-items:center;gap:6px;transition:background .2s}
.btn-new:hover{background:rgba(255,255,255,.32)}
.alert-s{background:#e8f5e9;border:1px solid #a5d6a7;border-radius:10px;padding:10px 16px;margin-bottom:16px;font-size:13px;color:#1D9E75;display:flex;align-items:center;gap:8px}
.alert-e{background:#fff5f5;border:1px solid #fca5a5;border-radius:10px;padding:10px 16px;margin-bottom:16px;font-size:13px;color:#dc2626;display:flex;align-items:center;gap:8px}
.form-add{background:#fff;border-radius:14px;border:1px solid #e8eaf0;padding:22px;margin-bottom:20px;display:none}
.form-add.show{display:block}
.form-title{font-size:14px;font-weight:700;color:#1a1f36;margin-bottom:14px;padding-bottom:10px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;gap:8px}
.form-title i{color:#1565C0}
.grid-2{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.field{margin-bottom:12px}
.field label{font-size:11px;color:#7b809a;font-weight:700;display:block;margin-bottom:5px;text-transform:uppercase;letter-spacing:.5px}
.field input,.field select{width:100%;border:1.5px solid #e2e8f0;border-radius:10px;padding:9px 14px;font-size:13.5px;outline:none;font-family:inherit;transition:border-color .2s;background:#fafbff}
.field input:focus,.field select:focus{border-color:#1565C0;box-shadow:0 0 0 3px rgba(21,101,192,.12)}
.btn-group{display:flex;justify-content:flex-end;gap:8px;margin-top:12px}
.btn-cancel{background:#f1f5f9;color:#475569;border:none;padding:8px 16px;border-radius:8px;font-size:13px;cursor:pointer;font-weight:500}
.btn-save{background:#1565C0;color:#fff;border:none;padding:8px 18px;border-radius:8px;font-size:13px;cursor:pointer;font-weight:600;display:flex;align-items:center;gap:6px}
.btn-save:hover{background:#0D47A1}
.filiere-card{background:#fff;border-radius:14px;border:1px solid #e8eaf0;padding:16px 20px;margin-bottom:10px;transition:border-color .2s}
.filiere-card:hover{border-color:#90CAF9}
.filiere-inner{display:flex;justify-content:space-between;align-items:center;gap:12px}
.filiere-left{display:flex;align-items:center;gap:14px}
.f-avatar{width:46px;height:46px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:700;flex-shrink:0}
.c0{background:#E3F2FD;color:#1565C0}
.c1{background:#dcfce7;color:#16a34a}
.c2{background:#fef9c3;color:#b45309}
.c3{background:#fee2e2;color:#dc2626}
.c4{background:#fce7f3;color:#db2777}
.c5{background:#e0f2fe;color:#0369a1}
.c6{background:#f3e8ff;color:#9333ea}
.c7{background:#fff7ed;color:#ea580c}
.filiere-right{display:flex;align-items:center;gap:20px}
.stat{text-align:center}
.stat-num{font-size:18px;font-weight:700;color:#1a1f36}
.stat-lbl{font-size:11px;color:#94a3b8}
.btn-edit{background:#E3F2FD;color:#1565C0;border:none;padding:6px 10px;border-radius:8px;cursor:pointer;text-decoration:none;font-size:13px;display:inline-flex;align-items:center}
.btn-edit:hover{background:#1565C0;color:#fff}
.btn-del{background:#fee2e2;color:#dc2626;border:none;padding:6px 10px;border-radius:8px;cursor:pointer;text-decoration:none;font-size:13px;display:inline-flex;align-items:center}
.badge{padding:2px 8px;border-radius:20px;font-size:11px;font-weight:600}
.badge-active{background:#dcfce7;color:#16a34a}
.empty{text-align:center;padding:48px 20px;color:#94a3b8;background:#fff;border-radius:14px;border:1px solid #e8eaf0}
.empty i{font-size:2.5rem;display:block;margin-bottom:10px;color:#cbd5e1}
@media(max-width:600px){.grid-2{grid-template-columns:1fr}.filiere-right{flex-wrap:wrap;gap:10px}}
</style>

<div class="page-header-band">
    <h1><i class="ti ti-building"></i> Filières</h1>
    <button class="btn-new" onclick="document.getElementById('form-add').classList.toggle('show')">
        <i class="ti ti-plus"></i> Nouvelle filière
    </button>
</div>

<?php if ($succes): ?>
<div class="alert-s"><i class="ti ti-check"></i> <?= htmlspecialchars($succes) ?></div>
<?php endif; ?>
<?php if ($erreur): ?>
<div class="alert-e"><i class="ti ti-alert-circle"></i> <?= htmlspecialchars($erreur) ?></div>
<?php endif; ?>

<div class="form-add <?= ($succes||$erreur)?'show':'' ?>" id="form-add">
    <div class="form-title"><i class="ti ti-plus"></i> Ajouter une filière</div>
    <form method="POST">
        <div class="grid-2">
            <div class="field"><label>Alias *</label><input type="text" name="alias" placeholder="ex: GI" required></div>
            <div class="field"><label>Intitulé *</label><input type="text" name="intitule" placeholder="ex: Génie Informatique" required></div>
            <div class="field"><label>Année accréditation *</label><input type="number" name="annee_accreditation" placeholder="2020" required></div>
            <div class="field"><label>Année fin accréditation *</label><input type="number" name="annee_fin_accreditation" placeholder="2026" required></div>
        </div>
        <div class="field">
            <label>Coordonnateur</label>
            <select name="coordonnateur_id">
                <option value="">— Choisir —</option>
                <?php foreach ($enseignants as $e): ?>
                <option value="<?= $e['id'] ?>"><?= htmlspecialchars($e['prenom_fr'] . ' ' . $e['nom_fr']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="btn-group">
            <button type="button" class="btn-cancel" onclick="document.getElementById('form-add').classList.remove('show')">Annuler</button>
            <button type="submit" class="btn-save"><i class="ti ti-check"></i> Enregistrer</button>
        </div>
    </form>
</div>

<?php if (empty($filieres)): ?>
<div class="empty"><i class="ti ti-building-off"></i><p>Aucune filière enregistrée</p></div>
<?php else: ?>
<?php $colors=['c0','c1','c2','c3','c4','c5','c6','c7']; ?>
<?php foreach ($filieres as $i => $f): ?>
<div class="filiere-card">
    <div class="filiere-inner">
        <div class="filiere-left">
            <div class="f-avatar <?= $colors[$i % count($colors)] ?>"><?= strtoupper(substr($f['alias'],0,2)) ?></div>
            <div>
                <div style="display:flex;align-items:center;gap:8px;margin-bottom:3px">
                    <span style="font-size:15px;font-weight:700;color:#1a1f36"><?= htmlspecialchars($f['alias']) ?></span>
                    <span class="badge badge-active">Active</span>
                </div>
                <div style="font-size:13px;color:#64748b"><?= htmlspecialchars($f['intitule']) ?></div>
                <?php if ($f['coord_nom']): ?>
                <div style="font-size:12px;color:#1565C0;margin-top:2px"><i class="ti ti-user" style="font-size:11px"></i> <?= htmlspecialchars($f['coord_prenom'] . ' ' . $f['coord_nom']) ?></div>
                <?php endif; ?>
            </div>
        </div>
        <div class="filiere-right">
            <div class="stat"><div class="stat-num"><?= $f['nb_etudiants'] ?></div><div class="stat-lbl">étudiants</div></div>
            <div class="stat"><div class="stat-num"><?= $f['nb_niveaux'] ?></div><div class="stat-lbl">niveaux</div></div>
            <div class="stat"><div style="font-size:12px;color:#475569"><?= $f['annee_accreditation'] ?> → <?= $f['annee_fin_accreditation'] ?></div><div class="stat-lbl">accréditation</div></div>
            <div style="display:flex;gap:6px">
                <a href="modifier_filiere.php?id=<?= $f['id'] ?>" class="btn-edit"><i class="ti ti-edit"></i></a>
                <a href="?delete=<?= $f['id'] ?>" class="btn-del" onclick="return confirm('Supprimer cette filière ?')"><i class="ti ti-trash"></i></a>
            </div>
        </div>
    </div>
</div>
<?php endforeach; ?>
<?php endif; ?>

<?php layout_end(); ?>