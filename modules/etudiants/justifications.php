<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../includes/auth.php';

demarrer_session();
exiger_role('etudiant');

$etudiant_id = $_SESSION['etudiant_id'];
$annee = annee_en_cours();

$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['absence_id'])) {
    $absence_id = (int)$_POST['absence_id'];
    $motif      = trim($_POST['motif'] ?? '');
    $stmt = $pdo->prepare("SELECT * FROM absences WHERE id = ? AND etudiant_id = ? AND etat = 'non_justifiee'");
    $stmt->execute([$absence_id, $etudiant_id]);
    $absence = $stmt->fetch();
    if (!$absence) {
        $error = 'Absence introuvable ou déjà justifiée.';
    } elseif (empty($_FILES['fichier']['name'])) {
        $error = 'Veuillez joindre un fichier justificatif.';
    } else {
        $file = $_FILES['fichier'];
        $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['pdf','jpg','jpeg','png','webp'];
        if (!in_array($ext, $allowed)) {
            $error = 'Format non autorisé. Utilisez PDF, JPG, PNG ou WEBP.';
        } elseif ($file['size'] > 5 * 1024 * 1024) {
            $error = 'Fichier trop volumineux (max 5 Mo).';
        } else {
            $dir = __DIR__ . '/../../admin/assets/justifications/';
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            $filename = 'justif_' . $etudiant_id . '_' . $absence_id . '_' . time() . '.' . $ext;
            if (move_uploaded_file($file['tmp_name'], $dir . $filename)) {
                $stmt = $pdo->prepare("SELECT id FROM justifications WHERE absence_id = ?");
                $stmt->execute([$absence_id]);
                $existante = $stmt->fetch();
                if ($existante) {
                    $pdo->prepare("UPDATE justifications SET fichier=?, etat='en_attente', created_at=NOW() WHERE absence_id=?")
                        ->execute([$filename, $absence_id]);
                } else {
                    $pdo->prepare("INSERT INTO justifications (absence_id, fichier, etat, created_at) VALUES (?, ?, 'en_attente', NOW())")
                        ->execute([$absence_id, $filename]);
                }
                $success = 'Justification envoyée avec succès. Elle sera examinée par l\'administrateur.';
            } else {
                $error = 'Erreur lors de l\'envoi du fichier.';
            }
        }
    }
}

$stmt = $pdo->prepare("
    SELECT a.*, el.titre as element_titre
    FROM absences a
    JOIN elements el ON el.id = a.element_id
    WHERE a.etudiant_id = ? AND a.etat = 'non_justifiee' AND a.annee_academique = ?
      AND a.id NOT IN (SELECT absence_id FROM justifications WHERE etat IN ('en_attente','acceptee'))
    ORDER BY a.date_absence DESC
");
$stmt->execute([$etudiant_id, $annee]);
$absences_disponibles = $stmt->fetchAll();

$stmt = $pdo->prepare("
    SELECT j.*, a.date_absence, a.type_seance, el.titre as element_titre
    FROM justifications j
    JOIN absences a ON a.id = j.absence_id
    JOIN elements el ON el.id = a.element_id
    WHERE a.etudiant_id = ?
    ORDER BY j.created_at DESC
");
$stmt->execute([$etudiant_id]);
$historique = $stmt->fetchAll();

$nb_attente  = count(array_filter($historique, fn($h) => $h['etat'] === 'en_attente'));
$nb_acceptee = count(array_filter($historique, fn($h) => $h['etat'] === 'acceptee'));
$nb_refusee  = count(array_filter($historique, fn($h) => $h['etat'] === 'refusee'));

$preselect = (int)($_GET['absence_id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM etudiants WHERE id = ?");
$stmt->execute([$etudiant_id]);
$etudiant = $stmt->fetch();

$photo_url = !empty($etudiant['photo'])
    ? BASE_URL . 'assets/photos/' . $etudiant['photo']
    : BASE_URL . 'assets/photos/default.png';

$stmt = $pdo->prepare("SELECT COUNT(*) FROM reclamations WHERE etudiant_id = ? AND reponse IS NOT NULL AND vue_etudiant = 0");
$stmt->execute([$etudiant_id]); $notifs_reclamations = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM demandes_permission WHERE etudiant_id = ? AND etat != 'en_attente'");
$stmt->execute([$etudiant_id]); $notifs_permissions = $stmt->fetchColumn();
$stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications_app WHERE user_id = (SELECT id FROM utilisateurs WHERE etudiant_id = ?) AND lu = 0");
$stmt->execute([$etudiant_id]); $nb_notifs = (int)$stmt->fetchColumn();

$etat_info = [
    'en_attente' => ['label'=>'En attente', 'color'=>'#EF9F27', 'bg'=>'#fff8e6'],
    'acceptee'   => ['label'=>'Acceptée',   'color'=>'#1D9E75', 'bg'=>'#e8f7f2'],
    'refusee'    => ['label'=>'Refusée',    'color'=>'#e53e3e', 'bg'=>'#fff5f5'],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Justifications — ENSAH</title>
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
.sidebar{width:var(--sidebar-w);min-width:var(--sidebar-w);background:#1565C0;border-right:none;display:flex;flex-direction:column;height:100vh;overflow-y:auto;flex-shrink:0}
.sb-brand{display:flex;align-items:center;gap:10px;padding:18px 16px 14px;border-bottom:1px solid rgba(255,255,255,.15)}
.sb-brand-icon{width:34px;height:34px;border-radius:8px;background:rgba(255,255,255,.2);display:flex;align-items:center;justify-content:center;flex-shrink:0}
.sb-brand-icon i{font-size:18px;color:#fff}
.sb-brand-text strong{display:block;font-size:13.5px;font-weight:700;color:#fff}
.sb-brand-text small{font-size:11px;color:rgba(255,255,255,.65)}
.sb-section{padding:14px 16px 4px;font-size:10px;font-weight:700;color:rgba(255,255,255,.5);letter-spacing:1px;text-transform:uppercase}
.sb-nav{padding:0 8px 8px}
.sb-link{display:flex;align-items:center;gap:9px;padding:9px 10px;border-radius:8px;text-decoration:none;color:rgba(255,255,255,.75);font-size:13.5px;font-weight:500;transition:all .15s;margin-bottom:1px;position:relative}
.sb-link:hover{background:rgba(255,255,255,.15);color:#fff}
.sb-link.active{background:rgba(255,255,255,.22);color:#fff;font-weight:600}
.sb-link i{font-size:17px;flex-shrink:0}
.sb-badge{margin-left:auto;background:#ff4d4d;color:#fff;font-size:10px;font-weight:700;padding:2px 6px;border-radius:20px;min-width:18px;text-align:center}
.sb-footer{margin-top:auto;padding:12px;border-top:1px solid rgba(255,255,255,.15)}
.sb-user{display:flex;align-items:center;gap:9px}
.sb-avatar{width:34px;height:34px;border-radius:50%;object-fit:cover;flex-shrink:0}
.sb-user-info strong{display:block;font-size:12.5px;font-weight:600;color:#fff;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:130px}
.sb-user-info small{font-size:11px;color:rgba(255,255,255,.6)}
.sb-logout{margin-left:auto;width:28px;height:28px;border-radius:7px;background:rgba(255,255,255,.15);display:flex;align-items:center;justify-content:center;color:#fff;text-decoration:none;flex-shrink:0}
.sb-logout:hover{background:rgba(255,255,255,.25)}
.layout{flex:1;display:flex;flex-direction:column;min-width:0;height:100vh;overflow:hidden}
.topbar{height:var(--topbar-h);background:var(--white);border-bottom:1px solid #e8eaf0;display:flex;align-items:center;justify-content:space-between;padding:0 1.8rem;flex-shrink:0}
.topbar-bc{font-size:13px;color:var(--muted)}
.topbar-bc strong{color:var(--text);font-weight:600}
.topbar-right{display:flex;align-items:center;gap:10px}
.topbar-role{background:var(--blue-light);color:var(--blue);font-size:12px;font-weight:600;padding:4px 12px;border-radius:20px;border:1px solid #90CAF9;display:flex;align-items:center;gap:5px}
.topbar-logout{width:32px;height:32px;border-radius:8px;background:#fff5f5;display:flex;align-items:center;justify-content:center;color:var(--red);text-decoration:none}
.topbar-logout:hover{background:#ffe0e0}
.page{flex:1;overflow-y:auto;padding:1.6rem 2rem}
.page-header-band{background:#1565C0;padding:20px 28px;display:flex;flex-direction:column;gap:4px;margin-bottom:1.4rem;border-radius:var(--radius)}
.page-header-band h1{font-size:18px;font-weight:700;color:#fff;display:flex;align-items:center;gap:10px;margin:0}
.page-header-band p{font-size:13px;color:rgba(255,255,255,0.75);margin:0}
.msg-ok,.msg-err{border-radius:9px;padding:9px 14px;font-size:13px;display:flex;align-items:center;gap:7px;margin-bottom:.9rem}
.msg-ok{background:#e8f7f2;border:1px solid #a7e3cb;color:var(--green)}
.msg-err{background:#fff5f5;border:1px solid #fca5a5;color:var(--red)}
.stats{display:grid;grid-template-columns:repeat(4,1fr);gap:1rem;margin-bottom:1.4rem}
.stat{background:var(--white);border-radius:var(--radius);padding:1.2rem 1.4rem;box-shadow:var(--shadow);border:1px solid #f0f2f8;display:flex;align-items:center;gap:1rem}
.stat-ic{width:48px;height:48px;border-radius:12px;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.stat-ic i{font-size:24px}
.stat-v{font-size:28px;font-weight:800;line-height:1}
.stat-l{font-size:12px;color:var(--muted);margin-top:3px}
.card{background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);border:1px solid #f0f2f8;overflow:hidden;margin-bottom:1.2rem}
.card-hd{padding:.9rem 1.3rem;border-bottom:1px solid #f5f6fa;display:flex;align-items:center;justify-content:space-between}
.card-hd h3{font-size:14px;font-weight:700;display:flex;align-items:center;gap:7px}
.card-hd h3 i{color:var(--blue);font-size:16px}
.card-bd{padding:1.1rem 1.3rem}
.fg{margin-bottom:12px}
.fg label{display:block;font-size:11px;font-weight:600;color:var(--muted);margin-bottom:5px;text-transform:uppercase;letter-spacing:.4px}
.fg select,.fg textarea,.fg input[type=file]{width:100%;border:1.5px solid #e8eaf0;border-radius:8px;padding:9px 12px;font-size:13.5px;outline:none;background:#fafbfc;color:var(--text);font-family:'Segoe UI',sans-serif}
.fg select:focus,.fg textarea:focus{border-color:var(--blue);background:#fff}
.fg textarea{resize:vertical;min-height:80px}
.file-zone{border:2px dashed #90CAF9;border-radius:9px;padding:1.2rem;text-align:center;cursor:pointer;transition:all .2s;background:var(--blue-light)}
.file-zone:hover{border-color:var(--blue);background:#BBDEFB}
.file-zone i{font-size:28px;color:var(--blue);display:block;margin-bottom:5px}
.file-zone p{font-size:12px;color:var(--muted);margin:0}
.file-zone input{display:none}
.btn-primary{background:var(--blue);color:#fff;border:none;border-radius:8px;padding:10px 20px;font-size:13px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:6px;transition:background .15s}
.btn-primary:hover{background:#0D47A1}
.btn-primary:disabled{opacity:.5;cursor:not-allowed}
.hist-item{border:1px solid #f0f2f8;border-radius:10px;padding:12px 14px;margin-bottom:9px;background:#fafbfc}
.hist-item:last-child{margin-bottom:0}
.hist-top{display:flex;align-items:center;justify-content:space-between;margin-bottom:6px}
.hist-titre{font-size:13.5px;font-weight:600}
.hist-meta{font-size:12px;color:var(--muted);margin-bottom:4px;display:flex;align-items:center;gap:12px}
.hist-meta i{font-size:13px}
.badge{display:inline-flex;align-items:center;font-size:11px;font-weight:600;padding:3px 10px;border-radius:20px}
.hist-reponse{font-size:12px;color:#7a4f00;background:#fff8e6;border:1px solid #f6c26b;border-radius:7px;padding:6px 10px;margin-top:6px;display:flex;align-items:flex-start;gap:5px}
.hist-refus{font-size:12px;color:#7f1d1d;background:#fff5f5;border:1px solid #fca5a5;border-radius:7px;padding:6px 10px;margin-top:6px;display:flex;align-items:flex-start;gap:5px}
.hist-link{font-size:12px;color:var(--blue);text-decoration:none;display:inline-flex;align-items:center;gap:4px;margin-top:6px}
.hist-link:hover{text-decoration:underline}
.empty{text-align:center;padding:2rem;color:var(--muted);font-size:13px}
.empty i{font-size:36px;display:block;margin-bottom:7px;opacity:.35}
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
        <a href="mon_profil.php" class="sb-link"><i class="ti ti-user-circle"></i> Mon profil</a>
        <a href="mes_absences.php" class="sb-link"><i class="ti ti-calendar-stats"></i> Mes absences</a>
        <a href="justifications.php" class="sb-link active"><i class="ti ti-file-check"></i> Justifications</a>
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
        <div class="topbar-bc">ENSAH &rsaquo; <strong>Justifications</strong></div>
        <div class="topbar-right">
            <span class="topbar-role"><i class="ti ti-user-circle"></i> Étudiant</span>
            <a href="<?= BASE_URL ?>logout.php" class="topbar-logout" title="Déconnexion">
                <i class="ti ti-logout" style="font-size:16px"></i>
            </a>
        </div>
    </div>

    <div class="page">
        <div class="page-header-band">
            <h1><i class="ti ti-file-check"></i> Justifications</h1>
            <p>Gérez vos justifications d'absence — Année <?= htmlspecialchars($annee) ?></p>
        </div>

        <?php if ($success): ?><div class="msg-ok"><i class="ti ti-check"></i> <?= htmlspecialchars($success) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="msg-err"><i class="ti ti-alert-circle"></i> <?= htmlspecialchars($error) ?></div><?php endif; ?>

        <div class="stats">
            <div class="stat">
                <div class="stat-ic" style="background:var(--blue-light)"><i class="ti ti-file-text" style="color:var(--blue)"></i></div>
                <div><div class="stat-v" style="color:var(--blue)"><?= count($historique) ?></div><div class="stat-l">Total envoyées</div></div>
            </div>
            <div class="stat">
                <div class="stat-ic" style="background:#fff8e6"><i class="ti ti-clock" style="color:var(--orange)"></i></div>
                <div><div class="stat-v" style="color:var(--orange)"><?= $nb_attente ?></div><div class="stat-l">En attente</div></div>
            </div>
            <div class="stat">
                <div class="stat-ic" style="background:#e8f7f2"><i class="ti ti-circle-check" style="color:var(--green)"></i></div>
                <div><div class="stat-v" style="color:var(--green)"><?= $nb_acceptee ?></div><div class="stat-l">Acceptées</div></div>
            </div>
            <div class="stat">
                <div class="stat-ic" style="background:#fff5f5"><i class="ti ti-circle-x" style="color:var(--red)"></i></div>
                <div><div class="stat-v" style="color:var(--red)"><?= $nb_refusee ?></div><div class="stat-l">Refusées</div></div>
            </div>
        </div>

        <div class="card">
            <div class="card-hd"><h3><i class="ti ti-upload"></i> Envoyer une justification</h3></div>
            <div class="card-bd">
                <?php if (empty($absences_disponibles)): ?>
                <div class="empty"><i class="ti ti-mood-happy"></i> Toutes vos absences ont déjà une justification envoyée.</div>
                <?php else: ?>
                <form method="POST" enctype="multipart/form-data" id="justifForm">
                    <div class="fg">
                        <label>Absence concernée</label>
                        <select name="absence_id" required id="absenceSelect">
                            <option value="">— Choisir une absence —</option>
                            <?php foreach ($absences_disponibles as $abs): ?>
                            <option value="<?= $abs['id'] ?>" <?= $preselect==$abs['id']?'selected':'' ?>>
                                <?= date('d/m/Y', strtotime($abs['date_absence'])) ?> — <?= htmlspecialchars($abs['element_titre']) ?> (<?= ucfirst($abs['type_seance']) ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="fg">
                        <label>Note optionnelle</label>
                        <textarea name="motif_note" rows="3" placeholder="Note optionnelle"></textarea>
                    </div>
                    <div class="fg">
                        <label>Pièce justificative</label>
                        <div class="file-zone" onclick="document.getElementById('fichierInput').click()">
                            <i class="ti ti-paperclip"></i>
                            <p>Cliquez pour choisir un fichier<br><small>PDF, JPG, PNG, WEBP — max 5 Mo</small></p>
                            <input type="file" id="fichierInput" name="fichier" accept=".pdf,.jpg,.jpeg,.png,.webp" required onchange="updateFileName(this)">
                        </div>
                        <p id="fileName" style="font-size:12px;color:var(--green);margin-top:6px;display:none">
                            <i class="ti ti-check" style="font-size:13px"></i> <span></span>
                        </p>
                    </div>
                    <button type="submit" class="btn-primary" id="btnSubmit" disabled>
                        <i class="ti ti-send"></i> Envoyer la justification
                    </button>
                </form>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-hd"><h3><i class="ti ti-history"></i> Historique des justifications</h3></div>
            <div class="card-bd">
                <?php if (empty($historique)): ?>
                <div class="empty"><i class="ti ti-file-off"></i> Aucune justification envoyée</div>
                <?php else: ?>
                <?php foreach ($historique as $h):
                    $ei = $etat_info[$h['etat']] ?? $etat_info['en_attente'];
                ?>
                <div class="hist-item">
                    <div class="hist-top">
                        <div class="hist-titre"><?= htmlspecialchars($h['element_titre']) ?></div>
                        <span class="badge" style="background:<?= $ei['bg'] ?>;color:<?= $ei['color'] ?>"><?= $ei['label'] ?></span>
                    </div>
                    <div class="hist-meta">
                        <span><i class="ti ti-calendar"></i> <?= date('d/m/Y', strtotime($h['date_absence'])) ?></span>
                        <span><i class="ti ti-category"></i> <?= ucfirst($h['type_seance']) ?></span>
                        <span><i class="ti ti-clock"></i> Envoyée le <?= date('d/m/Y', strtotime($h['created_at'])) ?></span>
                    </div>
                    <?php if ($h['etat'] === 'acceptee' && !empty($h['commentaire_admin'])): ?>
                    <div class="hist-reponse"><i class="ti ti-check"></i> <div><strong>Réponse admin :</strong> <?= htmlspecialchars($h['commentaire_admin']) ?></div></div>
                    <?php endif; ?>
                    <?php if ($h['etat'] === 'refusee' && !empty($h['commentaire_admin'])): ?>
                    <div class="hist-refus"><i class="ti ti-x"></i> <div><strong>Raison du refus :</strong> <?= htmlspecialchars($h['commentaire_admin']) ?></div></div>
                    <?php endif; ?>
                    <a href="<?= BASE_URL ?>admin/assets/justifications/<?= urlencode($h['fichier']) ?>" target="_blank" class="hist-link">
                        <i class="ti ti-eye"></i> Voir le fichier
                    </a>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
const input   = document.getElementById('fichierInput');
const absSel  = document.getElementById('absenceSelect');
const btn     = document.getElementById('btnSubmit');
const fnLabel = document.getElementById('fileName');
function checkReady() {
    btn.disabled = !(input && input.files.length > 0 && absSel && absSel.value);
}
function updateFileName(inp) {
    if (inp.files && inp.files[0]) {
        fnLabel.style.display = 'block';
        fnLabel.querySelector('span').textContent = inp.files[0].name;
    }
    checkReady();
}
if (input)  input.addEventListener('change', checkReady);
if (absSel) absSel.addEventListener('change', checkReady);
</script>
</body>
</html>