<?php
session_start();
require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../includes/auth.php';
demarrer_session();
require_login();

$erreur = null;
$succes = null;

$id = isset($_GET['id']) ? $_GET['id'] : null;

if (!$id) {
    header('Location: filieres.php');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM filieres WHERE id = ?');
$stmt->execute([$id]);
$filiere = $stmt->fetch();

if (!$filiere) {
    header('Location: filieres.php');
    exit;
}

$enseignants = $pdo->query('SELECT * FROM enseignants')->fetchAll();

if (isset($_POST['alias'])) {
    $alias     = trim($_POST['alias']);
    $intitule  = trim($_POST['intitule']);
    $annee_acc = trim($_POST['annee_accreditation']);
    $annee_fin = trim($_POST['annee_fin_accreditation']);
    $coord_id  = $_POST['coordonnateur_id'] ?: null;

    try {
        $pdo->prepare('
            UPDATE filiere SET
            alias = ?, intitule = ?,
            annee_accreditation = ?, annee_fin_accreditation = ?,
            coordonnateur_id = ?
            WHERE id = ?
        ')->execute([$alias, $intitule, $annee_acc, $annee_fin, $coord_id, $id]);

        $succes = 'Filière modifiée avec succès !';

        //Rafraîchir les données
        $stmt = $pdo->prepare('SELECT * FROM filieres WHERE id = ?');
        $stmt->execute([$id]);
        $filiere = $stmt->fetch();

    } catch (PDOException $e) {
        $erreur = 'Erreur : ' . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier filière — ENSAH</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Segoe UI', sans-serif; background: #f0f2f8; min-height: 100vh; }
        .navbar { background: #5b6fd6; padding: 1rem 2rem; display: flex; justify-content: space-between; align-items: center; }
        .navbar-brand { color: #fff; font-size: 16px; font-weight: 700; }
        .btn-back { background: rgba(255,255,255,0.15); color: #fff; border: none; padding: 6px 14px; border-radius: 20px; font-size: 12px; text-decoration: none; }
        .container { max-width: 600px; margin: 2rem auto; padding: 0 1.5rem; }
        .card { background: #fff; border-radius: 16px; padding: 2rem; border: 1px solid #eee; }
        .card-title { font-size: 18px; font-weight: 700; color: #0d1b3e; margin-bottom: 1.5rem; padding-bottom: 1rem; border-bottom: 1px solid #eee; }
        .field { margin-bottom: 1rem; }
        .field label { font-size: 12px; color: #333; font-weight: 500; display: block; margin-bottom: 5px; text-transform: uppercase; letter-spacing: 0.5px; }
        .field input, .field select { width: 100%; border: 1.5px solid #e8e8e8; border-radius: 10px; padding: 10px 14px; font-size: 14px; outline: none; }
        .field input:focus, .field select:focus { border-color: #5b6fd6; }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
        .succes { background: #e8f5e9; border: 1px solid #a5d6a7; border-radius: 10px; padding: 10px 16px; margin-bottom: 1rem; font-size: 13px; color: #1D9E75; display: flex; align-items: center; gap: 8px; }
        .erreur { background: #fff5f5; border: 1px solid #fca5a5; border-radius: 10px; padding: 10px 16px; margin-bottom: 1rem; font-size: 13px; color: #dc2626; display: flex; align-items: center; gap: 8px; }
        .btn-group { display: flex; justify-content: flex-end; gap: 10px; margin-top: 1.5rem; }
        .btn-cancel { background: #f0f2f8; color: #333; border: none; padding: 10px 20px; border-radius: 20px; font-size: 14px; cursor: pointer; text-decoration: none; }
        .btn-save { background: #5b6fd6; color: #fff; border: none; padding: 10px 20px; border-radius: 20px; font-size: 14px; cursor: pointer; }
        .btn-save:hover { background: #4a5ec4; }
    </style>
</head>
<body>

<nav class="navbar">
    <span class="navbar-brand">
        <i class="ti ti-edit" style="margin-right:8px;"></i>
        Modifier filière
    </span>
    <a href="filieres.php" class="btn-back">
        <i class="ti ti-arrow-left" style="font-size:13px;"></i>
        Retour
    </a>
</nav>

<div class="container">
    <div class="card">
        <p class="card-title">
            <i class="ti ti-edit" style="color:#5b6fd6; margin-right:8px;"></i>
            Modifier : <?= htmlspecialchars($filiere['alias']) ?>
        </p>

        <?php if ($succes !== null): ?>
            <div class="succes">
                <i class="ti ti-check" style="font-size:16px;"></i>
                <?= htmlspecialchars($succes) ?>
            </div>
        <?php endif; ?>

        <?php if ($erreur !== null): ?>
            <div class="erreur">
                <i class="ti ti-alert-circle" style="font-size:16px;"></i>
                <?= htmlspecialchars($erreur) ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="grid-2">
                <div class="field">
                    <label>Alias *</label>
                    <input type="text" name="alias"
                        value="<?= htmlspecialchars($filiere['alias']) ?>" required>
                </div>
                <div class="field">
                    <label>Intitulé *</label>
                    <input type="text" name="intitule"
                        value="<?= htmlspecialchars($filiere['intitule']) ?>" required>
                </div>
                <div class="field">
                    <label>Année accréditation *</label>
                    <input type="number" name="annee_accreditation"
                        value="<?= $filiere['annee_accreditation'] ?>" required>
                </div>
                <div class="field">
                    <label>Année fin accréditation *</label>
                    <input type="number" name="annee_fin_accreditation"
                        value="<?= $filiere['annee_fin_accreditation'] ?>" required>
                </div>
            </div>
            <div class="field">
                <label>Coordonnateur</label>
                <select name="coordonnateur_id">
                    <option value="">-- Choisir --</option>
                    <?php foreach ($enseignants as $e): ?>
                        <option value="<?= $e['id'] ?>"
                            <?= $filiere['coordonnateur_id'] == $e['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($e['nom_fr'] . ' ' . $e['prenom_fr']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="btn-group">
                <a href="filieres.php" class="btn-cancel">Annuler</a>
                <button type="submit" class="btn-save">
                    <i class="ti ti-check" style="font-size:14px;"></i>
                    Enregistrer
                </button>
            </div>
        </form>
    </div>
</div>

</body>
</html>