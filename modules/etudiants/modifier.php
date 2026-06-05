<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../includes/auth.php';

if (!isset($_SESSION['utilisateur_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ' . BASE_URL . 'login/index.php');
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : null;
if (!$id) { header('Location: liste.php'); exit; }

$stmt = $pdo->prepare('SELECT * FROM etudiants WHERE id=? AND deleted_at IS NULL');
$stmt->execute([$id]);
$etudiant = $stmt->fetch();
if (!$etudiant) { header('Location: liste.php'); exit; }

$inscStmt = $pdo->prepare('SELECT * FROM inscriptions WHERE etudiant_id=? ORDER BY id DESC LIMIT 1');
$inscStmt->execute([$id]);
$inscription = $inscStmt->fetch();

$classes = $pdo->query('SELECT c.*, f.alias FROM classes c JOIN niveaux n ON c.niveau_id=n.id JOIN filieres f ON f.id=n.filiere_id ORDER BY f.alias, c.intitule')->fetchAll();
$annee   = annee_en_cours();
$erreur  = null;
$succes  = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nom_fr'])) {
    $nom_fr    = trim($_POST['nom_fr']);
    $prenom_fr = trim($_POST['prenom_fr']);
    $nom_ar    = trim($_POST['nom_ar']);
    $prenom_ar = trim($_POST['prenom_ar']);
    $massar    = trim($_POST['massar']);
    $cin       = trim($_POST['cin']);
    $email     = trim($_POST['email']);
    $telephone = trim($_POST['telephone']);
    $naissance = trim($_POST['date_naissance']);
    $classe_id = trim($_POST['classe_id']);
    $photo     = $etudiant['photo'];

    if (!empty($_FILES['photo']['name'])) {
        $ext   = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
        $photo = uniqid() . '.' . $ext;
        move_uploaded_file($_FILES['photo']['tmp_name'], __DIR__ . '/../../assets/photos/' . $photo);
    }

    try {
        $pdo->prepare('UPDATE etudiants SET nom_fr=?,prenom_fr=?,nom_ar=?,prenom_ar=?,massar=?,cin=?,email=?,telephone=?,date_naissance=?,photo=? WHERE id=?')
            ->execute([$nom_fr,$prenom_fr,$nom_ar,$prenom_ar,$massar,$cin,$email,$telephone,$naissance ?: null,$photo,$id]);

        if ($classe_id) {
            if ($inscription) {
                $pdo->prepare('UPDATE inscriptions SET classe_id=? WHERE etudiant_id=?')->execute([$classe_id,$id]);
            } else {
                $pdo->prepare('INSERT INTO inscriptions (etudiant_id,classe_id,annee_academique) VALUES (?,?,?)')->execute([$id,$classe_id,$annee]);
            }
        }
        $succes = 'Étudiant modifié avec succès !';
        $stmt->execute([$id]);
        $etudiant = $stmt->fetch();
        $inscStmt->execute([$id]);
        $inscription = $inscStmt->fetch();
    } catch (PDOException $e) {
        $erreur = 'Erreur : ' . $e->getMessage();
    }
}

$page_title  = 'Modifier un étudiant';
$active_menu = 'etud_liste';
require_once __DIR__ . '/../../includes/layout.php';
?>
<style>
.page-header-band{background:#5b6fd6;margin:-24px -24px 24px -24px;padding:20px 28px;display:flex;align-items:center;gap:12px}
.page-header-band h1{font-size:18px;font-weight:700;color:#fff;display:flex;align-items:center;gap:10px;margin:0}
.alert-s{background:#e8f5e9;border:1px solid #a5d6a7;border-radius:10px;padding:10px 16px;margin-bottom:16px;font-size:13px;color:#1D9E75;display:flex;align-items:center;gap:8px}
.alert-e{background:#fff5f5;border:1px solid #fca5a5;border-radius:10px;padding:10px 16px;margin-bottom:16px;font-size:13px;color:#dc2626;display:flex;align-items:center;gap:8px}
.form-card{background:#fff;border-radius:14px;border:1px solid #e8eaf0;padding:24px}
.section-label{font-size:12px;color:#5b6fd6;font-weight:700;text-transform:uppercase;letter-spacing:.05em;margin:16px 0 10px;padding-bottom:6px;border-bottom:1px solid #f1f5f9}
.grid-2{display:grid;grid-template-columns:1fr 1fr;gap:14px}
.field label{font-size:11px;color:#7b809a;font-weight:700;display:block;margin-bottom:5px;text-transform:uppercase;letter-spacing:.5px}
.field input,.field select{width:100%;border:1.5px solid #e2e8f0;border-radius:10px;padding:10px 14px;font-size:13.5px;outline:none;font-family:inherit;transition:border-color .2s;background:#fafbff}
.field input:focus,.field select:focus{border-color:#5b6fd6;background:#fff}
.btn-row{display:flex;justify-content:flex-end;gap:10px;margin-top:20px}
.btn-cancel{background:#f1f5f9;color:#475569;border:none;padding:10px 20px;border-radius:8px;font-size:13.5px;cursor:pointer;text-decoration:none;display:flex;align-items:center;gap:6px;font-weight:600}
.btn-save{background:#5b6fd6;color:#fff;border:none;padding:10px 22px;border-radius:8px;font-size:13.5px;cursor:pointer;display:flex;align-items:center;gap:6px;font-weight:600;transition:background .2s}
.btn-save:hover{background:#4a5ec4}
.photo-preview{width:64px;height:64px;border-radius:50%;object-fit:cover;border:2px solid #e2e8f0;margin-bottom:8px;display:block}
@media(max-width:600px){.grid-2{grid-template-columns:1fr}}
</style>

<div class="page-header-band">
    <h1><i class="ti ti-edit"></i> Modifier : <?= htmlspecialchars($etudiant['prenom_fr'] . ' ' . $etudiant['nom_fr']) ?></h1>
</div>

<?php if ($succes): ?>
<div class="alert-s"><i class="ti ti-check"></i> <?= htmlspecialchars($succes) ?></div>
<?php endif; ?>
<?php if ($erreur): ?>
<div class="alert-e"><i class="ti ti-alert-circle"></i> <?= htmlspecialchars($erreur) ?></div>
<?php endif; ?>

<div class="form-card">
    <form method="POST" enctype="multipart/form-data">
        <div class="section-label">Informations en français</div>
        <div class="grid-2">
            <div class="field"><label>Nom (FR) *</label><input type="text" name="nom_fr" value="<?= htmlspecialchars($etudiant['nom_fr']) ?>" required></div>
            <div class="field"><label>Prénom (FR) *</label><input type="text" name="prenom_fr" value="<?= htmlspecialchars($etudiant['prenom_fr']) ?>" required></div>
        </div>
        <div class="section-label">Informations en arabe</div>
        <div class="grid-2">
            <div class="field"><label>Nom (AR)</label><input type="text" name="nom_ar" value="<?= htmlspecialchars($etudiant['nom_ar'] ?? '') ?>" dir="rtl"></div>
            <div class="field"><label>Prénom (AR)</label><input type="text" name="prenom_ar" value="<?= htmlspecialchars($etudiant['prenom_ar'] ?? '') ?>" dir="rtl"></div>
        </div>
        <div class="section-label">Identifiants</div>
        <div class="grid-2">
            <div class="field"><label>Massar *</label><input type="text" name="massar" value="<?= htmlspecialchars($etudiant['massar']) ?>" required></div>
            <div class="field"><label>CIN *</label><input type="text" name="cin" value="<?= htmlspecialchars($etudiant['cin']) ?>" required></div>
        </div>
        <div class="section-label">Contact</div>
        <div class="grid-2">
            <div class="field"><label>Email *</label><input type="email" name="email" value="<?= htmlspecialchars($etudiant['email']) ?>" required></div>
            <div class="field"><label>Téléphone</label><input type="text" name="telephone" value="<?= htmlspecialchars($etudiant['telephone'] ?? '') ?>"></div>
        </div>
        <div class="section-label">Autres informations</div>
        <div class="grid-2">
            <div class="field"><label>Date de naissance</label><input type="date" name="date_naissance" value="<?= $etudiant['date_naissance'] ?? '' ?>"></div>
            <div class="field">
                <label>Classe</label>
                <select name="classe_id">
                    <option value="">— Choisir —</option>
                    <?php foreach ($classes as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= ($inscription && $inscription['classe_id']==$c['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($c['intitule']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="section-label">Photo</div>
        <div class="field">
            <label>Photo</label>
            <?php if (!empty($etudiant['photo']) && file_exists(__DIR__ . '/../../assets/photos/' . $etudiant['photo'])): ?>
            <img src="<?= BASE_URL ?>assets/photos/<?= htmlspecialchars($etudiant['photo']) ?>" class="photo-preview">
            <?php endif; ?>
            <input type="file" name="photo" accept="image/*">
        </div>
        <div class="btn-row">
            <a href="liste.php" class="btn-cancel"><i class="ti ti-x"></i> Annuler</a>
            <button type="submit" class="btn-save"><i class="ti ti-check"></i> Enregistrer</button>
        </div>
    </form>
</div>
<?php layout_end(); ?>