<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../includes/auth.php';

if (!isset($_SESSION['utilisateur_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ' . BASE_URL . 'login/index.php');
    exit;
}

$erreur   = null;
$succes   = null;
$importes = 0;
$erreurs  = [];
$annee    = annee_en_cours();

$classes = $pdo->query('SELECT c.*, f.alias FROM classes c JOIN niveaux n ON c.niveau_id=n.id JOIN filieres f ON f.id=n.filiere_id ORDER BY f.alias, c.intitule')->fetchAll();

if (isset($_FILES['csv']['name']) && !empty($_FILES['csv']['name'])) {
    $classe_id = $_POST['classe_id'] ?? null;
    $fichier   = $_FILES['csv']['tmp_name'];

    if (($handle = fopen($fichier, 'r')) !== false) {
        fgetcsv($handle, 1000, ',');
        while (($ligne = fgetcsv($handle, 1000, ',')) !== false) {
            if (count($ligne) < 5) continue;
            $nom_fr    = trim($ligne[0]);
            $prenom_fr = trim($ligne[1]);
            $massar    = trim($ligne[2]);
            $cin       = trim($ligne[3]);
            $email     = trim($ligne[4]);
            $telephone = trim($ligne[5] ?? '');
            $naissance = trim($ligne[6] ?? '');
            try {
                $pdo->prepare('INSERT INTO etudiants (nom_fr,prenom_fr,massar,cin,email,telephone,date_naissance) VALUES (?,?,?,?,?,?,?)')->execute([$nom_fr,$prenom_fr,$massar,$cin,$email,$telephone,$naissance ?: null]);
                $etudiant_id = $pdo->lastInsertId();
                if ($classe_id) {
                    $pdo->prepare('INSERT INTO inscriptions (etudiant_id,classe_id,annee_academique) VALUES (?,?,?)')->execute([$etudiant_id,$classe_id,$annee]);
                }
                $importes++;
            } catch (PDOException $e) {
                $erreurs[] = "Ligne ignorée ($massar) : " . $e->getMessage();
            }
        }
        fclose($handle);
        $succes = "$importes étudiant(s) importé(s) avec succès !";
    }
}

$page_title  = 'Import CSV';
$active_menu = 'etud_import';
require_once __DIR__ . '/../../includes/layout.php';
?>
<style>
.page-header-band{background:#5b6fd6;margin:-24px -24px 24px -24px;padding:20px 28px;display:flex;align-items:center;gap:12px}
.page-header-band h1{font-size:18px;font-weight:700;color:#fff;display:flex;align-items:center;gap:10px;margin:0}
.alert-s{background:#e8f5e9;border:1px solid #a5d6a7;border-radius:10px;padding:10px 16px;margin-bottom:16px;font-size:13px;color:#1D9E75;display:flex;align-items:center;gap:8px}
.alert-e{background:#fff5f5;border:1px solid #fca5a5;border-radius:10px;padding:10px 16px;margin-bottom:16px;font-size:13px;color:#dc2626}
.form-card{background:#fff;border-radius:14px;border:1px solid #e8eaf0;padding:24px;max-width:700px}
.info-box{background:#eef1fd;border:1px solid #c5cdf6;border-radius:10px;padding:14px 18px;margin-bottom:20px;font-size:13px;color:#3a4a9a;line-height:1.7}
.info-box code{background:#fff;padding:2px 6px;border-radius:4px;font-size:12px;border:1px solid #c5cdf6}
.field{margin-bottom:16px}
.field label{font-size:11px;color:#7b809a;font-weight:700;display:block;margin-bottom:5px;text-transform:uppercase;letter-spacing:.5px}
.field input,.field select{width:100%;border:1.5px solid #e2e8f0;border-radius:10px;padding:10px 14px;font-size:13.5px;outline:none;font-family:inherit;transition:border-color .2s;background:#fafbff}
.field input:focus,.field select:focus{border-color:#5b6fd6}
.btn-save{background:#5b6fd6;color:#fff;border:none;padding:11px;border-radius:10px;font-size:13.5px;cursor:pointer;width:100%;display:flex;align-items:center;justify-content:center;gap:8px;font-weight:600;transition:background .2s}
.btn-save:hover{background:#4a5ec4}
.erreur-list{margin-top:8px;padding-left:1rem}
.erreur-list li{font-size:12px;margin-bottom:4px}
</style>

<div class="page-header-band">
    <h1><i class="ti ti-upload"></i> Import étudiants CSV</h1>
</div>

<?php if ($succes): ?>
<div class="alert-s"><i class="ti ti-check"></i> <?= htmlspecialchars($succes) ?></div>
<?php endif; ?>
<?php if (!empty($erreurs)): ?>
<div class="alert-e">
    <i class="ti ti-alert-circle"></i> Certaines lignes ont été ignorées :
    <ul class="erreur-list"><?php foreach ($erreurs as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
</div>
<?php endif; ?>

<div class="form-card">
    <div class="info-box">
        <i class="ti ti-info-circle"></i>
        Format attendu (séparateur virgule) :<br><br>
        <code>nom_fr, prenom_fr, massar, cin, email, telephone, date_naissance</code><br><br>
        La première ligne (entête) sera ignorée.
    </div>
    <form method="POST" enctype="multipart/form-data">
        <div class="field"><label>Fichier CSV *</label><input type="file" name="csv" accept=".csv" required></div>
        <div class="field">
            <label>Affecter à une classe</label>
            <select name="classe_id">
                <option value="">— Choisir —</option>
                <?php foreach ($classes as $c): ?>
                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['intitule']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn-save"><i class="ti ti-upload"></i> Importer</button>
    </form>
</div>
<?php layout_end(); ?>