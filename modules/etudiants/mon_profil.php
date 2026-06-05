<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../includes/auth.php';
demarrer_session();
if (!est_connecte() || $_SESSION['role'] !== 'etudiant') {
    header('Location: ' . BASE_URL . 'login/index.php');
    exit;
}

$etudiant_id = $_SESSION['etudiant_id'];
$annee = annee_en_cours();

$message_succes = '';
$message_erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $telephone = trim($_POST['telephone'] ?? '');
    $updates = [];
    $params = [];
    if (!empty($email)) { $updates[] = 'email = ?'; $params[] = $email; }
    if (!empty($telephone)) { $updates[] = 'telephone = ?'; $params[] = $telephone; }
    if (!empty($_FILES['photo']['name'])) {
        $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','webp'];
        if (in_array($ext, $allowed)) {
            $filename = 'etudiant_' . $etudiant_id . '_' . time() . '.' . $ext;
            $dest = __DIR__ . '/../../assets/photos/' . $filename;
            if (move_uploaded_file($_FILES['photo']['tmp_name'], $dest)) {
                $updates[] = 'photo = ?';
                $params[] = $filename;
            }
        } else {
            $message_erreur = 'Format de photo non supporté (jpg, png, webp uniquement).';
        }
    }
    if (!empty($updates) && empty($message_erreur)) {
        $params[] = $etudiant_id;
        $stmt = $pdo->prepare("UPDATE etudiants SET " . implode(', ', $updates) . " WHERE id = ?");
        $stmt->execute($params);
        $message_succes = 'Informations mises à jour avec succès.';
    }
}

$stmt = $pdo->prepare("
    SELECT e.*, c.intitule as classe_nom, f.alias as filiere_nom, n.libelle as niveau_nom
    FROM etudiants e
    LEFT JOIN inscriptions i ON i.etudiant_id = e.id AND i.annee_academique = ?
    LEFT JOIN classes c ON c.id = i.classe_id
    LEFT JOIN niveaux n ON n.id = c.niveau_id
    LEFT JOIN filieres f ON f.id = n.filiere_id
    WHERE e.id = ?
");
$stmt->execute([$annee, $etudiant_id]);
$etudiant = $stmt->fetch();

if (!$etudiant) {
    header('Location: ' . BASE_URL . 'login/index.php');
    exit;
}

$stmt = $pdo->prepare("SELECT COUNT(*) FROM reclamations WHERE etudiant_id = ? AND reponse IS NOT NULL AND vue_etudiant = 0");
$stmt->execute([$etudiant_id]); $notifs_reclamations = $stmt->fetchColumn();
$stmt = $pdo->prepare("SELECT COUNT(*) FROM demandes_permission WHERE etudiant_id = ? AND etat != 'en_attente'");
$stmt->execute([$etudiant_id]); $notifs_permissions = $stmt->fetchColumn();
$stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications_app WHERE user_id = (SELECT id FROM utilisateurs WHERE etudiant_id = ?) AND lu = 0");
$stmt->execute([$etudiant_id]); $nb_notifs = (int)$stmt->fetchColumn();

$photo_url = !empty($etudiant['photo'])
    ? BASE_URL . 'assets/photos/' . $etudiant['photo']
    : BASE_URL . 'assets/photos/default.png';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Mon Profil — ENSAH</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
<style>
*{box-sizing:border-box;margin:0;padding:0}
:root{
    --blue:#1565C0;--blue-light:#E3F2FD;--green:#1D9E75;--red:#e53e3e;
    --orange:#EF9F27;--bg:#f0f2f8;--white:#fff;--text:#0d1b3e;--muted:#6b7280;
    --sidebar-w:250px;--topbar-h:56px;--radius:12px;
    --shadow:0 1px 6px rgba(80,100,200,.08);
}
html,body{height:100%;overflow:hidden}
body{font-family:'Segoe UI',sans-serif;background:var(--bg);color:var(--text);display:flex}

.sidebar{width:var(--sidebar-w);min-width:var(--sidebar-w);background:#1565C0;
    border-right:none;display:flex;flex-direction:column;
    height:100vh;overflow-y:auto;flex-shrink:0}
.sb-brand{display:flex;align-items:center;gap:10px;padding:18px 16px 14px;border-bottom:1px solid rgba(255,255,255,.15)}
.sb-brand-icon{width:34px;height:34px;border-radius:8px;background:rgba(255,255,255,.2);
    display:flex;align-items:center;justify-content:center;flex-shrink:0}
.sb-brand-icon i{font-size:18px;color:#fff}
.sb-brand-text strong{display:block;font-size:13.5px;font-weight:700;color:#fff}
.sb-brand-text small{font-size:11px;color:rgba(255,255,255,.65)}
.sb-section{padding:14px 16px 4px;font-size:10px;font-weight:700;
    color:rgba(255,255,255,.5);letter-spacing:1px;text-transform:uppercase}
.sb-nav{padding:0 8px 8px}
.sb-link{display:flex;align-items:center;gap:9px;padding:9px 10px;border-radius:8px;
    text-decoration:none;color:rgba(255,255,255,.75);font-size:13.5px;font-weight:500;
    transition:all .15s;margin-bottom:1px}
.sb-link:hover{background:rgba(255,255,255,.15);color:#fff}
.sb-link.active{background:rgba(255,255,255,.22);color:#fff;font-weight:600}
.sb-link i{font-size:17px;flex-shrink:0}
.sb-badge{margin-left:auto;background:#ff4d4d;color:#fff;font-size:10px;
    font-weight:700;padding:2px 6px;border-radius:20px;min-width:18px;text-align:center}
.sb-footer{margin-top:auto;padding:12px;border-top:1px solid rgba(255,255,255,.15)}
.sb-user{display:flex;align-items:center;gap:9px}
.sb-avatar{width:34px;height:34px;border-radius:50%;object-fit:cover;flex-shrink:0}
.sb-user-info strong{display:block;font-size:12.5px;font-weight:600;color:#fff;
    white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:130px}
.sb-user-info small{font-size:11px;color:rgba(255,255,255,.6)}
.sb-logout{margin-left:auto;width:28px;height:28px;border-radius:7px;
    background:rgba(255,255,255,.15);display:flex;align-items:center;justify-content:center;
    color:#fff;text-decoration:none;flex-shrink:0}
.sb-logout:hover{background:rgba(255,255,255,.25)}

.layout{flex:1;display:flex;flex-direction:column;min-width:0;height:100vh;overflow:hidden}
.topbar{height:var(--topbar-h);background:var(--white);border-bottom:1px solid #e8eaf0;
    display:flex;align-items:center;justify-content:space-between;padding:0 1.8rem;flex-shrink:0}
.topbar-bc{font-size:13px;color:var(--muted)}
.topbar-bc strong{color:var(--text);font-weight:600}
.topbar-right{display:flex;align-items:center;gap:10px}
.topbar-role{background:var(--blue-light);color:var(--blue);font-size:12px;font-weight:600;
    padding:4px 12px;border-radius:20px;border:1px solid #90CAF9;display:flex;align-items:center;gap:5px}
.topbar-logout{width:32px;height:32px;border-radius:8px;background:#fff5f5;
    display:flex;align-items:center;justify-content:center;color:var(--red);text-decoration:none}
.topbar-logout:hover{background:#ffe0e0}

.page{flex:1;overflow-y:auto;padding:1.6rem 2rem}
.profile-hero{background:linear-gradient(135deg,#1565C0 0%,#1976D2 100%);
    border-radius:var(--radius);padding:2rem;display:flex;align-items:center;
    gap:1.5rem;margin-bottom:1.4rem;position:relative;overflow:hidden}
.profile-hero::before{content:'';position:absolute;right:-40px;top:-40px;
    width:180px;height:180px;border-radius:50%;background:rgba(255,255,255,.06)}
.photo-wrapper{position:relative;flex-shrink:0;width:90px;height:90px}
.profile-photo{width:90px;height:90px;border-radius:50%;object-fit:cover;
    border:4px solid rgba(255,255,255,.5);display:block}
.photo-edit-btn{position:absolute;bottom:0;right:0;width:26px;height:26px;
    border-radius:50%;background:#fff;border:none;cursor:pointer;
    display:flex;align-items:center;justify-content:center;box-shadow:0 1px 4px rgba(0,0,0,.2)}
.photo-edit-btn i{font-size:13px;color:var(--blue)}
.photo-edit-btn:hover{background:var(--blue-light)}
.profile-info h2{color:#fff;font-size:22px;font-weight:700;margin-bottom:4px}
.profile-info p{color:rgba(255,255,255,.75);font-size:13.5px;margin-bottom:10px}
.profile-badges{display:flex;gap:8px;flex-wrap:wrap}
.profile-badge{background:rgba(255,255,255,.18);color:#fff;font-size:11.5px;
    font-weight:600;padding:4px 12px;border-radius:20px;border:1px solid rgba(255,255,255,.25);
    display:flex;align-items:center;gap:5px}

.grid-2{display:grid;grid-template-columns:1fr 1fr;gap:1.2rem}
.card{background:var(--white);border-radius:var(--radius);
    box-shadow:var(--shadow);border:1px solid #f0f2f8;overflow:hidden;margin-bottom:1.2rem}
.card:last-child{margin-bottom:0}
.card-hd{padding:.9rem 1.3rem;border-bottom:1px solid #f5f6fa;
    display:flex;align-items:center;gap:8px;font-size:14px;font-weight:700;color:var(--text)}
.card-hd i{color:var(--blue);font-size:16px}
.card-bd{padding:1rem 1.3rem}

.info-row{display:flex;align-items:center;justify-content:space-between;
    padding:10px 0;border-bottom:1px solid #f5f6fa;font-size:13.5px}
.info-row:last-child{border-bottom:none;padding-bottom:0}
.info-label{color:var(--muted);display:flex;align-items:center;gap:7px;font-size:13px}
.info-label i{font-size:15px;color:var(--blue)}
.info-val{font-weight:600;color:var(--text)}
.info-val-edit{display:flex;align-items:center;gap:8px}
.info-val-edit span{font-weight:600;color:var(--text)}
.edit-btn{background:none;border:none;cursor:pointer;color:var(--muted);
    padding:3px;border-radius:5px;display:flex;align-items:center}
.edit-btn:hover{color:var(--blue);background:var(--blue-light)}
.edit-btn i{font-size:14px}
.inline-edit{display:none;align-items:center;gap:6px;margin-top:6px;width:100%}
.inline-edit input{flex:1;padding:5px 10px;border:1px solid #90CAF9;border-radius:7px;
    font-size:13px;outline:none;color:var(--text)}
.inline-edit input:focus{border-color:var(--blue)}
.btn-save{background:var(--blue);color:#fff;border:none;border-radius:7px;
    padding:5px 12px;font-size:12.5px;cursor:pointer;font-weight:600}
.btn-save:hover{background:#0D47A1}
.btn-cancel{background:#f3f4f6;color:var(--muted);border:none;border-radius:7px;
    padding:5px 10px;font-size:12.5px;cursor:pointer}
.btn-cancel:hover{background:#e5e7eb}
.badge{display:inline-flex;align-items:center;gap:4px;font-size:11px;font-weight:600;padding:3px 9px;border-radius:20px}
.badge-blue{background:var(--blue-light);color:var(--blue)}
.badge-green{background:#e8f7f2;color:var(--green)}
.alert{padding:12px 16px;border-radius:10px;margin-bottom:1.2rem;
    font-size:13.5px;font-weight:500;display:flex;align-items:center;gap:10px}
.alert-success{background:#e8f7f2;border:1px solid #a7f3d0;color:#065f46}
.alert-error{background:#fff5f5;border:1px solid #fecaca;color:#991b1b}
.alert i{font-size:18px}

@media(max-width:900px){.grid-2{grid-template-columns:1fr}}
@media(max-width:640px){.sidebar{display:none}.page{padding:1rem}.profile-hero{flex-direction:column;text-align:center}.profile-badges{justify-content:center}}
</style>
</head>
<body>

<aside class="sidebar">
    <div class="sb-brand">
        <div class="sb-brand-icon"><i class="ti ti-school"></i></div>
        <div class="sb-brand-text"><strong>ENSAH</strong><small>Espace étudiant</small></div>
    </div>
    <div class="sb-section">Mon espace</div>
    <nav class="sb-nav">
        <a href="profil.php" class="sb-link"><i class="ti ti-layout-dashboard"></i> Tableau de bord</a>
        <a href="mon_profil.php" class="sb-link active"><i class="ti ti-user-circle"></i> Mon profil</a>
        <a href="mes_absences.php" class="sb-link"><i class="ti ti-calendar-stats"></i> Mes absences</a>
        <a href="justifications.php" class="sb-link"><i class="ti ti-file-check"></i> Justifications</a>
        <a href="reclamations.php" class="sb-link">
            <i class="ti ti-message-report"></i> Réclamations
            <?php if ($notifs_reclamations > 0): ?><span class="sb-badge"><?= $notifs_reclamations ?></span><?php endif; ?>
        </a>
        <a href="permissions.php" class="sb-link">
            <i class="ti ti-send"></i> Permissions
            <?php if ($notifs_permissions > 0): ?><span class="sb-badge"><?= $notifs_permissions ?></span><?php endif; ?>
        </a>
        <a href="avertissements.php" class="sb-link"><i class="ti ti-alert-triangle"></i> Avertissements</a>
        <a href="notifications.php" class="sb-link">
            <i class="ti ti-bell"></i> Notifications
            <?php if ($nb_notifs > 0): ?><span class="sb-badge"><?= $nb_notifs ?></span><?php endif; ?>
        </a>
    </nav>
    <div class="sb-footer">
        <div class="sb-user">
            <img src="<?= htmlspecialchars($photo_url) ?>" class="sb-avatar" alt="">
            <div class="sb-user-info">
                <strong><?= htmlspecialchars($etudiant['prenom_fr'].' '.$etudiant['nom_fr']) ?></strong>
                <small>Étudiant</small>
            </div>
            <a href="<?= BASE_URL ?>logout.php" class="sb-logout" title="Déconnexion">
                <i class="ti ti-logout" style="font-size:15px"></i>
            </a>
        </div>
    </div>
</aside>

<div class="layout">
    <div class="topbar">
        <div class="topbar-bc">ENSAH › <strong>Mon profil</strong></div>
        <div class="topbar-right">
            <span class="topbar-role"><i class="ti ti-user-circle"></i> Étudiant</span>
            <a href="<?= BASE_URL ?>logout.php" class="topbar-logout" title="Déconnexion">
                <i class="ti ti-logout" style="font-size:16px"></i>
            </a>
        </div>
    </div>

    <div class="page">

        <?php if ($message_succes): ?>
        <div class="alert alert-success"><i class="ti ti-circle-check"></i> <?= htmlspecialchars($message_succes) ?></div>
        <?php endif; ?>
        <?php if ($message_erreur): ?>
        <div class="alert alert-error"><i class="ti ti-alert-circle"></i> <?= htmlspecialchars($message_erreur) ?></div>
        <?php endif; ?>

        <form id="photo-form" method="POST" enctype="multipart/form-data" style="display:none">
            <input type="file" id="photo-input" name="photo" accept="image/jpeg,image/png,image/webp">
        </form>

        <div class="profile-hero">
            <div class="photo-wrapper">
                <img src="<?= htmlspecialchars($photo_url) ?>" class="profile-photo" alt="Photo" id="preview-photo">
                <button class="photo-edit-btn" title="Changer la photo" onclick="document.getElementById('photo-input').click()">
                    <i class="ti ti-camera"></i>
                </button>
            </div>
            <div class="profile-info">
                <h2><?= htmlspecialchars($etudiant['prenom_fr'].' '.$etudiant['nom_fr']) ?></h2>
                <p><?= htmlspecialchars($etudiant['prenom_ar'].' '.$etudiant['nom_ar']) ?></p>
                <div class="profile-badges">
                    <?php if (!empty($etudiant['classe_nom'])): ?>
                    <span class="profile-badge"><i class="ti ti-school"></i> <?= htmlspecialchars($etudiant['classe_nom']) ?></span>
                    <?php endif; ?>
                    <?php if (!empty($etudiant['filiere_nom'])): ?>
                    <span class="profile-badge"><i class="ti ti-books"></i> <?= htmlspecialchars($etudiant['filiere_nom']) ?></span>
                    <?php endif; ?>
                    <span class="profile-badge"><i class="ti ti-calendar"></i> <?= htmlspecialchars($annee) ?></span>
                </div>
            </div>
        </div>

        <div class="grid-2">
            <div class="card">
                <div class="card-hd"><i class="ti ti-id-badge"></i> Informations personnelles</div>
                <div class="card-bd">
                    <div class="info-row">
                        <span class="info-label"><i class="ti ti-user"></i> Nom complet (FR)</span>
                        <span class="info-val"><?= htmlspecialchars($etudiant['prenom_fr'].' '.$etudiant['nom_fr']) ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label"><i class="ti ti-user"></i> Nom complet (AR)</span>
                        <span class="info-val" dir="rtl"><?= htmlspecialchars($etudiant['prenom_ar'].' '.$etudiant['nom_ar']) ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label"><i class="ti ti-credit-card"></i> CIN</span>
                        <span class="info-val"><?= htmlspecialchars($etudiant['cin']) ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label"><i class="ti ti-hash"></i> Massar</span>
                        <span class="badge badge-blue"><?= htmlspecialchars($etudiant['massar']) ?></span>
                    </div>
                    <?php if (!empty($etudiant['date_naissance'])): ?>
                    <div class="info-row">
                        <span class="info-label"><i class="ti ti-cake"></i> Date de naissance</span>
                        <span class="info-val"><?= date('d/m/Y', strtotime($etudiant['date_naissance'])) ?></span>
                    </div>
                    <?php endif; ?>
                    <div class="info-row" style="flex-direction:column;align-items:flex-start;gap:4px">
                        <div style="display:flex;align-items:center;justify-content:space-between;width:100%">
                            <span class="info-label"><i class="ti ti-mail"></i> Email</span>
                            <div class="info-val-edit">
                                <span id="email-val"><?= htmlspecialchars($etudiant['email'] ?? '') ?></span>
                                <button class="edit-btn" onclick="toggleEdit('email')" title="Modifier"><i class="ti ti-pencil"></i></button>
                            </div>
                        </div>
                        <div class="inline-edit" id="email-edit">
                            <form method="POST" style="display:flex;align-items:center;gap:6px;width:100%">
                                <input type="email" name="email" value="<?= htmlspecialchars($etudiant['email'] ?? '') ?>" placeholder="Nouvel email">
                                <button type="submit" class="btn-save">Enregistrer</button>
                                <button type="button" class="btn-cancel" onclick="toggleEdit('email')">Annuler</button>
                            </form>
                        </div>
                    </div>
                    <div class="info-row" style="flex-direction:column;align-items:flex-start;gap:4px">
                        <div style="display:flex;align-items:center;justify-content:space-between;width:100%">
                            <span class="info-label"><i class="ti ti-phone"></i> Téléphone</span>
                            <div class="info-val-edit">
                                <span id="telephone-val"><?= htmlspecialchars($etudiant['telephone'] ?? '') ?></span>
                                <button class="edit-btn" onclick="toggleEdit('telephone')" title="Modifier"><i class="ti ti-pencil"></i></button>
                            </div>
                        </div>
                        <div class="inline-edit" id="telephone-edit">
                            <form method="POST" style="display:flex;align-items:center;gap:6px;width:100%">
                                <input type="tel" name="telephone" value="<?= htmlspecialchars($etudiant['telephone'] ?? '') ?>" placeholder="Nouveau numéro">
                                <button type="submit" class="btn-save">Enregistrer</button>
                                <button type="button" class="btn-cancel" onclick="toggleEdit('telephone')">Annuler</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-hd"><i class="ti ti-school"></i> Informations académiques</div>
                <div class="card-bd">
                    <?php if (!empty($etudiant['classe_nom'])): ?>
                    <div class="info-row">
                        <span class="info-label"><i class="ti ti-door"></i> Classe</span>
                        <span class="badge badge-green"><?= htmlspecialchars($etudiant['classe_nom']) ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($etudiant['niveau_nom'])): ?>
                    <div class="info-row">
                        <span class="info-label"><i class="ti ti-stairs"></i> Niveau</span>
                        <span class="info-val"><?= htmlspecialchars($etudiant['niveau_nom']) ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($etudiant['filiere_nom'])): ?>
                    <div class="info-row">
                        <span class="info-label"><i class="ti ti-books"></i> Filière</span>
                        <span class="info-val"><?= htmlspecialchars($etudiant['filiere_nom']) ?></span>
                    </div>
                    <?php endif; ?>
                    <div class="info-row">
                        <span class="info-label"><i class="ti ti-calendar"></i> Année académique</span>
                        <span class="badge badge-blue"><?= htmlspecialchars($annee) ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function toggleEdit(field) {
    const editDiv = document.getElementById(field + '-edit');
    editDiv.style.display = editDiv.style.display === 'flex' ? 'none' : 'flex';
}
document.getElementById('photo-input').addEventListener('change', function() {
    if (this.files && this.files[0]) {
        const reader = new FileReader();
        reader.onload = e => { document.getElementById('preview-photo').src = e.target.result; };
        reader.readAsDataURL(this.files[0]);
        document.getElementById('photo-form').submit();
    }
});
</script>
</body>
</html>