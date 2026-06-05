<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../includes/auth.php';
demarrer_session();
if (!est_connecte() || $_SESSION['role'] !== 'etudiant') {
    header('Location: ' . BASE_URL . 'login/index.php');
    exit;
}

$etudiant_id    = $_SESSION['etudiant_id'];
$utilisateur_id = $_SESSION['utilisateur_id'];
$annee          = annee_en_cours();

if (isset($_GET['tout_lire'])) {
    $pdo->prepare("UPDATE notifications_app SET lu = 1 WHERE user_id = ?")
        ->execute([$utilisateur_id]);
    header('Location: notifications.php');
    exit;
}

if (isset($_GET['lire'])) {
    $pdo->prepare("UPDATE notifications_app SET lu = 1 WHERE id = ? AND user_id = ?")
        ->execute([(int)$_GET['lire'], $utilisateur_id]);
    header('Location: notifications.php');
    exit;
}

$stmt = $pdo->prepare("SELECT e.*, c.intitule as classe_nom FROM etudiants e
    LEFT JOIN inscriptions i ON i.etudiant_id = e.id AND i.annee_academique = ?
    LEFT JOIN classes c ON c.id = i.classe_id WHERE e.id = ?");
$stmt->execute([$annee, $etudiant_id]);
$etudiant = $stmt->fetch();

$photo_url = !empty($etudiant['photo'])
    ? BASE_URL . 'assets/photos/' . $etudiant['photo']
    : BASE_URL . 'assets/photos/default.png';

$stmt = $pdo->prepare("SELECT COUNT(*) FROM reclamations WHERE etudiant_id = ? AND reponse IS NOT NULL AND vue_etudiant = 0");
$stmt->execute([$etudiant_id]); $notifs_reclamations = $stmt->fetchColumn();
$stmt = $pdo->prepare("SELECT COUNT(*) FROM demandes_permission WHERE etudiant_id = ? AND etat != 'en_attente'");
$stmt->execute([$etudiant_id]); $notifs_permissions = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT * FROM notifications_app WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$utilisateur_id]);
$notifications = $stmt->fetchAll();

$nb_non_lues = count(array_filter($notifications, fn($n) => !$n['lu']));
$nb_total    = count($notifications);

if ($nb_non_lues > 0) {
    $pdo->prepare("UPDATE notifications_app SET lu = 1 WHERE user_id = ? AND lu = 0")
        ->execute([$utilisateur_id]);
}
$nb_notifs = 0;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Notifications — ENSAH</title>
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
.page-header-band {
    background: #1565C0;
    padding: 20px 28px;
    display: flex;
    flex-direction: column;
    gap: 4px;
    margin-bottom: 1.4rem;
    border-radius: var(--radius, 12px);
}
.page-header-band h1 {
    font-size: 18px;
    font-weight: 700;
    color: #fff;
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 0;
}
.page-header-band p {
    font-size: 13px;
    color: rgba(255,255,255,0.75);
    margin: 0;
}


.stats{display:grid;grid-template-columns:repeat(3,1fr);gap:1rem;margin-bottom:1.4rem}
.stat{background:var(--white);border-radius:var(--radius);padding:1.2rem 1.4rem;
    box-shadow:var(--shadow);border:1px solid #f0f2f8;display:flex;align-items:center;gap:1rem}
.stat-ic{width:48px;height:48px;border-radius:12px;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.stat-ic i{font-size:24px}
.stat-v{font-size:28px;font-weight:800;line-height:1}
.stat-l{font-size:12px;color:var(--muted);margin-top:3px}

.notif-card{background:var(--white);border-radius:var(--radius);
    box-shadow:var(--shadow);border:1px solid #f0f2f8;overflow:hidden}
.notif-hd{padding:14px 18px;border-bottom:1px solid #f0f2f8;
    display:flex;align-items:center;justify-content:space-between}
.notif-hd h3{font-size:14px;font-weight:700;display:flex;align-items:center;gap:7px}
.notif-hd h3 i{color:var(--blue)}
.btn-tout-lire{background:var(--blue-light);color:var(--blue);border:none;
    padding:6px 14px;border-radius:8px;font-size:12px;font-weight:600;
    cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:5px}
.btn-tout-lire:hover{background:var(--blue);color:#fff}

.notif-item{display:flex;align-items:flex-start;gap:14px;padding:14px 18px;
    border-bottom:1px solid #f5f6fa;transition:background .15s;text-decoration:none;color:inherit}
.notif-item:last-child{border-bottom:none}
.notif-item:hover{background:#E3F2FD}
.notif-item.non-lue{background:#E3F2FD;border-left:3px solid var(--blue)}
.notif-item.non-lue:hover{background:#BBDEFB}

.notif-icon{width:42px;height:42px;border-radius:10px;display:flex;
    align-items:center;justify-content:center;flex-shrink:0;font-size:20px}
.notif-icon.permission{background:#e8f7f2;color:var(--green)}
.notif-icon.reclamation{background:#fff8e6;color:var(--orange)}
.notif-icon.justification{background:var(--blue-light);color:var(--blue)}
.notif-icon.avertissement{background:#fff5f5;color:var(--red)}
.notif-icon.info{background:#f3f4f6;color:var(--muted)}

.notif-content{flex:1}
.notif-msg{font-size:13.5px;color:var(--text);line-height:1.5;margin-bottom:4px}
.notif-item.non-lue .notif-msg{font-weight:600}
.notif-time{font-size:11.5px;color:var(--muted)}
.notif-dot{width:8px;height:8px;border-radius:50%;background:var(--blue);flex-shrink:0;margin-top:6px}

.empty{text-align:center;padding:3rem;color:var(--muted);font-size:13px}
.empty i{font-size:40px;display:block;margin-bottom:8px;opacity:.3}

@media(max-width:640px){.sidebar{display:none}.page{padding:1rem}.stats{grid-template-columns:1fr 1fr}}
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
        <a href="notifications.php" class="sb-link active">
            <i class="ti ti-bell"></i> Notifications
            <?php if ($nb_non_lues > 0): ?><span class="sb-badge"><?= $nb_non_lues ?></span><?php endif; ?>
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
        <div class="topbar-bc">ENSAH › <strong>Notifications</strong></div>
        <div class="topbar-right">
            <span class="topbar-role"><i class="ti ti-user-circle"></i> Étudiant</span>
            <a href="<?= BASE_URL ?>logout.php" class="topbar-logout"><i class="ti ti-logout" style="font-size:16px"></i></a>
        </div>
    </div>

    <div class="page">
        <div class="page-header-band">
            <h1><i class="ti ti-bell"></i> Notifications</h1>
            <p>Vos notifications — Année <?= htmlspecialchars($annee) ?></p>
        </div>

        <div class="stats">
            <div class="stat">
                <div class="stat-ic" style="background:var(--blue-light)"><i class="ti ti-bell" style="color:var(--blue)"></i></div>
                <div><div class="stat-v" style="color:var(--blue)"><?= $nb_total ?></div><div class="stat-l">Total</div></div>
            </div>
            <div class="stat">
                <div class="stat-ic" style="background:#fff8e6"><i class="ti ti-bell-ringing" style="color:var(--orange)"></i></div>
                <div><div class="stat-v" style="color:var(--orange)"><?= $nb_non_lues ?></div><div class="stat-l">Non lues</div></div>
            </div>
            <div class="stat">
                <div class="stat-ic" style="background:#e8f7f2"><i class="ti ti-bell-check" style="color:var(--green)"></i></div>
                <div><div class="stat-v" style="color:var(--green)"><?= $nb_total - $nb_non_lues ?></div><div class="stat-l">Lues</div></div>
            </div>
        </div>

        <div class="notif-card">
            <div class="notif-hd">
                <h3><i class="ti ti-bell"></i> Toutes les notifications</h3>
                <?php if ($nb_non_lues > 0): ?>
                <a href="?tout_lire=1" class="btn-tout-lire"><i class="ti ti-checks"></i> Tout marquer comme lu</a>
                <?php endif; ?>
            </div>
            <?php if (empty($notifications)): ?>
            <div class="empty"><i class="ti ti-bell-off"></i>Aucune notification pour le moment</div>
            <?php else: ?>
            <?php foreach ($notifications as $n):
                $type = $n['type'] ?? 'info';
                $icon_class = match($type) {
                    'permission'    => 'permission',
                    'reclamation'   => 'reclamation',
                    'justification' => 'justification',
                    'avertissement' => 'avertissement',
                    default         => 'info',
                };
                $icon = match($type) {
                    'permission'    => 'ti-send',
                    'reclamation'   => 'ti-message-report',
                    'justification' => 'ti-file-check',
                    'avertissement' => 'ti-alert-triangle',
                    default         => 'ti-info-circle',
                };
            ?>
            <a href="notifications.php?lire=<?= $n['id'] ?>" class="notif-item <?= !$n['lu'] ? 'non-lue' : '' ?>">
                <div class="notif-icon <?= $icon_class ?>"><i class="ti <?= $icon ?>"></i></div>
                <div class="notif-content">
                    <div class="notif-msg"><?= htmlspecialchars($n['message']) ?></div>
                    <div class="notif-time"><i class="ti ti-clock" style="font-size:12px"></i> <?= date('d/m/Y à H:i', strtotime($n['created_at'])) ?></div>
                </div>
                <?php if (!$n['lu']): ?><div class="notif-dot"></div><?php endif; ?>
            </a>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

</body>
</html>