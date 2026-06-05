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

$stmt = $pdo->prepare("
    SELECT e.*, c.intitule as classe_nom, f.alias as filiere_nom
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

$stmt = $pdo->prepare("SELECT COUNT(*) FROM absences WHERE etudiant_id = ? AND annee_academique = ?");
$stmt->execute([$etudiant_id, $annee]); $total_absences = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM absences a LEFT JOIN justifications j ON j.absence_id = a.id WHERE a.etudiant_id = ? AND a.annee_academique = ? AND j.etat = 'acceptee'");
$stmt->execute([$etudiant_id, $annee]); $absences_justifiees = $stmt->fetchColumn();

$absences_non_justifiees = $total_absences - $absences_justifiees;
$total_avertissements = 0;

$stmt = $pdo->prepare("
    SELECT a.*,
           COALESCE(el.titre, 'Séance') AS seance_nom,
           a.date_absence               AS date_seance,
           j.etat                       AS justif_etat
    FROM absences a
    LEFT JOIN elements       el ON el.id = a.element_id
    LEFT JOIN justifications  j ON j.absence_id = a.id
    WHERE a.etudiant_id = ? AND a.annee_academique = ?
    ORDER BY a.date_absence DESC
    LIMIT 5
");
$stmt->execute([$etudiant_id, $annee]);
$dernieres_absences = $stmt->fetchAll();

$photo_url = !empty($etudiant['photo'])
    ? BASE_URL . 'assets/photos/' . $etudiant['photo']
    : BASE_URL . 'assets/photos/default.png';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Tableau de bord — ENSAH</title>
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
    padding:4px 12px;border-radius:20px;border:1px solid #90CAF9;
    display:flex;align-items:center;gap:5px}
.topbar-logout{width:32px;height:32px;border-radius:8px;background:#fff5f5;
    display:flex;align-items:center;justify-content:center;color:var(--red);text-decoration:none}
.topbar-logout:hover{background:#ffe0e0}

.page{flex:1;overflow-y:auto;padding:1.6rem 2rem}

.welcome-hero{background:linear-gradient(135deg,#1565C0 0%,#1976D2 100%);
    border-radius:var(--radius);padding:1.6rem 2rem;display:flex;align-items:center;
    justify-content:space-between;margin-bottom:1.4rem;position:relative;overflow:hidden}
.welcome-hero::before{content:'';position:absolute;right:-30px;top:-30px;
    width:160px;height:160px;border-radius:50%;background:rgba(255,255,255,.06)}
.welcome-text h2{color:#fff;font-size:20px;font-weight:700;margin-bottom:4px}
.welcome-text p{color:rgba(255,255,255,.75);font-size:13px}
.welcome-avatar{width:60px;height:60px;border-radius:50%;object-fit:cover;
    border:3px solid rgba(255,255,255,.4);flex-shrink:0}

.stats-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:1rem;margin-bottom:1.4rem}
.stat-card{background:var(--white);border-radius:var(--radius);
    box-shadow:var(--shadow);border:1px solid #f0f2f8;
    padding:1.1rem 1.3rem;display:flex;align-items:center;gap:14px}
.stat-icon{width:44px;height:44px;border-radius:10px;display:flex;
    align-items:center;justify-content:center;flex-shrink:0}
.stat-icon i{font-size:22px}
.stat-icon.blue{background:var(--blue-light);color:var(--blue)}
.stat-icon.green{background:#e8f7f2;color:var(--green)}
.stat-icon.red{background:#fff5f5;color:var(--red)}
.stat-icon.orange{background:#fff8ec;color:var(--orange)}
.stat-num{font-size:24px;font-weight:700;line-height:1}
.stat-label{font-size:11.5px;color:var(--muted);margin-top:3px}

.grid-2{display:grid;grid-template-columns:1fr 1fr;gap:1.2rem}
.card{background:var(--white);border-radius:var(--radius);
    box-shadow:var(--shadow);border:1px solid #f0f2f8;overflow:hidden;margin-bottom:1.2rem}
.card:last-child{margin-bottom:0}
.card-hd{padding:.9rem 1.3rem;border-bottom:1px solid #f5f6fa;
    display:flex;align-items:center;gap:8px;font-size:14px;font-weight:700;color:var(--text)}
.card-hd i{color:var(--blue);font-size:16px}
.card-hd a{margin-left:auto;font-size:12px;color:var(--blue);text-decoration:none;font-weight:500}
.card-bd{padding:1rem 1.3rem}

.abs-list{width:100%;border-collapse:collapse}
.abs-list th{font-size:11px;text-transform:uppercase;letter-spacing:.5px;
    color:var(--muted);font-weight:600;padding:6px 8px;text-align:left;border-bottom:1px solid #f0f2f8}
.abs-list td{padding:9px 8px;font-size:13px;border-bottom:1px solid #f9fafb}
.abs-list tr:last-child td{border-bottom:none}

.badge{display:inline-flex;align-items:center;gap:4px;font-size:11px;
    font-weight:600;padding:3px 9px;border-radius:20px}
.badge-blue{background:var(--blue-light);color:var(--blue)}
.badge-green{background:#e8f7f2;color:var(--green)}
.badge-red{background:#fff5f5;color:var(--red)}
.badge-orange{background:#fff8ec;color:var(--orange)}
.badge-muted{background:#f3f4f6;color:var(--muted)}

.quick-links{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.quick-link{display:flex;align-items:center;gap:10px;padding:12px 14px;
    border-radius:10px;background:#f8f9fc;text-decoration:none;color:var(--text);
    font-size:13px;font-weight:500;border:1px solid #eef0f8;transition:all .15s}
.quick-link:hover{background:var(--blue-light);border-color:#90CAF9;color:var(--blue)}
.quick-link i{font-size:18px;color:var(--blue)}

.empty{text-align:center;padding:2rem 1rem;color:var(--muted);font-size:13px}
.empty i{font-size:32px;display:block;margin-bottom:8px;opacity:.4}

@media(max-width:1100px){.stats-grid{grid-template-columns:repeat(2,1fr)}}
@media(max-width:900px){.grid-2{grid-template-columns:1fr}}
@media(max-width:640px){
    .sidebar{display:none}
    .page{padding:1rem}
    .stats-grid{grid-template-columns:repeat(2,1fr)}
}
</style>
</head>
<body>

<aside class="sidebar">
    <div class="sb-brand">
        <div class="sb-brand-icon"><i class="ti ti-school"></i></div>
        <div class="sb-brand-text">
            <strong>ENSAH</strong>
            <small>Espace étudiant</small>
        </div>
    </div>
    <div class="sb-section">Mon espace</div>
    <nav class="sb-nav">
        <a href="profil.php" class="sb-link active"><i class="ti ti-layout-dashboard"></i> Tableau de bord</a>
        <a href="mon_profil.php" class="sb-link"><i class="ti ti-user-circle"></i> Mon profil</a>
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
        <div class="topbar-bc">ENSAH › <strong>Tableau de bord</strong></div>
        <div class="topbar-right">
            <span class="topbar-role"><i class="ti ti-user-circle"></i> Étudiant</span>
            <a href="<?= BASE_URL ?>logout.php" class="topbar-logout" title="Déconnexion">
                <i class="ti ti-logout" style="font-size:16px"></i>
            </a>
        </div>
    </div>

    <div class="page">
        <div class="welcome-hero">
            <div class="welcome-text">
                <h2>Bonjour, <?= htmlspecialchars($etudiant['prenom_fr']) ?> 👋</h2>
                <p>
                    <?= htmlspecialchars($etudiant['classe_nom'] ?? '') ?>
                    <?php if (!empty($etudiant['filiere_nom'])): ?> — <?= htmlspecialchars($etudiant['filiere_nom']) ?><?php endif; ?>
                    &nbsp;·&nbsp; Année <?= htmlspecialchars($annee) ?>
                </p>
            </div>
            <img src="<?= htmlspecialchars($photo_url) ?>" class="welcome-avatar" alt="">
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon blue"><i class="ti ti-calendar-stats"></i></div>
                <div><div class="stat-num"><?= $total_absences ?></div><div class="stat-label">Total absences</div></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon red"><i class="ti ti-calendar-x"></i></div>
                <div><div class="stat-num"><?= $absences_non_justifiees ?></div><div class="stat-label">Non justifiées</div></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon green"><i class="ti ti-calendar-check"></i></div>
                <div><div class="stat-num"><?= $absences_justifiees ?></div><div class="stat-label">Justifiées</div></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon orange"><i class="ti ti-alert-triangle"></i></div>
                <div><div class="stat-num"><?= $total_avertissements ?></div><div class="stat-label">Avertissements</div></div>
            </div>
        </div>

        <div class="grid-2">
            <div class="card">
                <div class="card-hd">
                    <i class="ti ti-calendar-stats"></i> Dernières absences
                    <a href="mes_absences.php">Voir tout →</a>
                </div>
                <div class="card-bd" style="padding:0 1.3rem">
                    <?php if (empty($dernieres_absences)): ?>
                    <div class="empty"><i class="ti ti-circle-check"></i>Aucune absence enregistrée</div>
                    <?php else: ?>
                    <table class="abs-list">
                        <thead><tr><th>Date</th><th>Séance</th><th>État</th></tr></thead>
                        <tbody>
                        <?php foreach ($dernieres_absences as $abs): ?>
                        <tr>
                            <td><?= $abs['date_seance'] ? date('d/m/Y', strtotime($abs['date_seance'])) : '—' ?></td>
                            <td><?= htmlspecialchars($abs['seance_nom'] ?? '—') ?></td>
                            <td>
                                <?php if ($abs['justif_etat'] === 'acceptee'): ?>
                                    <span class="badge badge-green">Justifiée</span>
                                <?php elseif ($abs['justif_etat'] === 'en_attente'): ?>
                                    <span class="badge badge-orange">En attente</span>
                                <?php elseif ($abs['justif_etat'] === 'refusee'): ?>
                                    <span class="badge badge-red">Refusée</span>
                                <?php else: ?>
                                    <span class="badge badge-muted">Non justifiée</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php endif; ?>
                </div>
            </div>

            <div>
                <div class="card">
                    <div class="card-hd"><i class="ti ti-layout-grid"></i> Accès rapides</div>
                    <div class="card-bd">
                        <div class="quick-links">
                            <a href="mon_profil.php" class="quick-link"><i class="ti ti-user-circle"></i> Mon profil</a>
                            <a href="mes_absences.php" class="quick-link"><i class="ti ti-calendar-stats"></i> Mes absences</a>
                            <a href="justifications.php" class="quick-link"><i class="ti ti-file-check"></i> Justifications</a>
                            <a href="reclamations.php" class="quick-link"><i class="ti ti-message-report"></i> Réclamations</a>
                            <a href="permissions.php" class="quick-link"><i class="ti ti-send"></i> Permissions</a>
                            <a href="avertissements.php" class="quick-link"><i class="ti ti-alert-triangle"></i> Avertissements</a>
                            <a href="notifications.php" class="quick-link">
                                <i class="ti ti-bell"></i> Notifications
                                <?php if ($nb_notifs > 0): ?><span class="sb-badge"><?= $nb_notifs ?></span><?php endif; ?>
                            </a>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-hd"><i class="ti ti-id-badge"></i> Mes informations</div>
                    <div class="card-bd" style="padding:.8rem 1.3rem">
                        <div style="display:flex;flex-direction:column;gap:8px;font-size:13px">
                            <div style="display:flex;justify-content:space-between">
                                <span style="color:var(--muted)">Massar</span>
                                <span class="badge badge-blue"><?= htmlspecialchars($etudiant['massar']) ?></span>
                            </div>
                            <div style="display:flex;justify-content:space-between">
                                <span style="color:var(--muted)">CIN</span>
                                <strong><?= htmlspecialchars($etudiant['cin']) ?></strong>
                            </div>
                            <?php if (!empty($etudiant['classe_nom'])): ?>
                            <div style="display:flex;justify-content:space-between">
                                <span style="color:var(--muted)">Classe</span>
                                <span class="badge badge-green"><?= htmlspecialchars($etudiant['classe_nom']) ?></span>
                            </div>
                            <?php endif; ?>
                            <?php if (!empty($etudiant['filiere_nom'])): ?>
                            <div style="display:flex;justify-content:space-between">
                                <span style="color:var(--muted)">Filière</span>
                                <strong><?= htmlspecialchars($etudiant['filiere_nom']) ?></strong>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>