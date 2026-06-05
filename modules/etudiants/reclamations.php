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
$pdo->prepare("UPDATE reclamations SET vue_etudiant = 1 WHERE etudiant_id = ? AND reponse IS NOT NULL AND vue_etudiant = 0")
    ->execute([$etudiant_id]);
$annee = annee_en_cours();

$stmt = $pdo->prepare("SELECT e.* FROM etudiants e WHERE e.id = ?");
$stmt->execute([$etudiant_id]);
$etudiant = $stmt->fetch();

if (!$etudiant) {
    header('Location: ' . BASE_URL . 'login/index.php');
    exit;
}

$photo_url = !empty($etudiant['photo'])
    ? BASE_URL . 'assets/photos/' . $etudiant['photo']
    : BASE_URL . 'assets/photos/default.png';

$stmt = $pdo->prepare("SELECT COUNT(*) FROM reclamations WHERE etudiant_id = ? AND reponse IS NOT NULL AND vue_etudiant = 0");
$stmt->execute([$etudiant_id]);
$notifs_reclamations = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM demandes_permission WHERE etudiant_id = ? AND etat != 'en_attente'");
$stmt->execute([$etudiant_id]);
$notifs_permissions = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications_app WHERE user_id = (SELECT id FROM utilisateurs WHERE etudiant_id = ?) AND lu = 0");
$stmt->execute([$etudiant_id]); $nb_notifs = (int)$stmt->fetchColumn();

$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'envoyer_reclamation') {
        $absence_id = (int)($_POST['absence_id'] ?? 0);
        $message    = trim($_POST['message'] ?? '');
        if (!$absence_id || !$message) {
            $error = 'Veuillez sélectionner une absence et écrire un message.';
        } else {
            $stmt = $pdo->prepare("SELECT id FROM absences WHERE id = ? AND etudiant_id = ?");
            $stmt->execute([$absence_id, $etudiant_id]);
            if (!$stmt->fetch()) {
                $error = 'Absence invalide.';
            } else {
                $stmt = $pdo->prepare("SELECT id FROM reclamations WHERE absence_id = ? AND etudiant_id = ?");
                $stmt->execute([$absence_id, $etudiant_id]);
                if ($stmt->fetch()) {
                    $error = 'Une réclamation existe déjà pour cette absence.';
                } else {
                    $stmt = $pdo->prepare("INSERT INTO reclamations (absence_id, etudiant_id, message, etat, vue_etudiant, created_at) VALUES (?, ?, ?, 'en_attente', 0, NOW())");
                    $stmt->execute([$absence_id, $etudiant_id, $message]);
                    $success = "Votre réclamation a été envoyée à l'administrateur.";
                }
            }
        }
    }
}

$stmt = $pdo->prepare("
    SELECT a.id, a.date_absence, a.type_seance, el.titre as element_titre
    FROM absences a
    JOIN elements el ON el.id = a.element_id
    LEFT JOIN reclamations r ON r.absence_id = a.id AND r.etudiant_id = a.etudiant_id
    WHERE a.etudiant_id = ? AND a.annee_academique = ?
    AND a.etat != 'annulee' AND r.id IS NULL
    ORDER BY a.date_absence DESC
");
$stmt->execute([$etudiant_id, $annee]);
$absences_disponibles = $stmt->fetchAll();

$preselect_absence = (int)($_GET['absence_id'] ?? 0);

$filtre_etat = $_GET['etat'] ?? '';
$sql = "SELECT r.*, a.date_absence, a.type_seance, el.titre as element_titre
    FROM reclamations r
    JOIN absences a ON a.id = r.absence_id
    JOIN elements el ON el.id = a.element_id
    WHERE r.etudiant_id = ?";
$params = [$etudiant_id];
if ($filtre_etat) { $sql .= " AND r.etat = ?"; $params[] = $filtre_etat; }
$sql .= " ORDER BY r.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reclamations = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT COUNT(*) as total,
    SUM(CASE WHEN etat = 'en_attente' THEN 1 ELSE 0 END) as en_attente,
    SUM(CASE WHEN etat = 'traitee' THEN 1 ELSE 0 END) as traitees,
    SUM(CASE WHEN reponse IS NOT NULL AND vue_etudiant = 0 THEN 1 ELSE 0 END) as non_lues
    FROM reclamations WHERE etudiant_id = ?");
$stmt->execute([$etudiant_id]);
$stats = $stmt->fetch();

$etat_badge = [
    'en_attente' => ['label' => 'En attente', 'color' => '#EF9F27', 'bg' => '#fff8e6'],
    'traitee'    => ['label' => 'Traitée',    'color' => '#1D9E75', 'bg' => '#e8f7f2'],
    'refusee'    => ['label' => 'Rejetée',    'color' => '#e53e3e', 'bg' => '#fff5f5'],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Réclamations — ENSAH</title>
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
.cg{display:grid;grid-template-columns:420px 1fr;gap:1.2rem}
.card{background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);border:1px solid #f0f2f8;overflow:hidden;margin-bottom:1.2rem}
.card:last-child{margin-bottom:0}
.card-hd{padding:.9rem 1.3rem;border-bottom:1px solid #f5f6fa;display:flex;align-items:center;justify-content:space-between}
.card-hd h3{font-size:14px;font-weight:700;display:flex;align-items:center;gap:7px}
.card-hd h3 i{color:var(--blue);font-size:16px}
.card-bd{padding:1rem 1.3rem}
.fg{margin-bottom:.9rem}
.fg label{display:block;font-size:11px;font-weight:700;color:var(--muted);margin-bottom:4px;text-transform:uppercase;letter-spacing:.4px}
.fg select,.fg textarea{width:100%;border:1.5px solid #e8eaf0;border-radius:8px;padding:8px 12px;font-size:13.5px;outline:none;background:#fafbfc;color:var(--text);font-family:inherit}
.fg select:focus,.fg textarea:focus{border-color:var(--blue);background:#fff}
.fg textarea{resize:vertical;min-height:110px;line-height:1.6}
.btn-send{background:var(--red);color:#fff;border:none;border-radius:8px;padding:9px 20px;font-size:13px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:6px;transition:background .2s;width:100%}
.btn-send:hover{background:#c53030}
.abs-info{background:var(--blue-light);border:1px solid #90CAF9;border-radius:8px;padding:10px 13px;margin-bottom:.9rem;font-size:13px;display:none;align-items:center;gap:9px}
.abs-info.show{display:flex}
.abs-info i{color:var(--blue);font-size:16px;flex-shrink:0}
.filters-bar{background:var(--white);border-radius:var(--radius);border:1px solid #f0f2f8;padding:12px 16px;display:flex;gap:12px;flex-wrap:wrap;align-items:center;margin-bottom:1rem;box-shadow:var(--shadow)}
.filters-bar label{font-size:13px;color:var(--muted);font-weight:500}
.filters-bar select{border:1px solid #e2e5f0;border-radius:8px;padding:6px 12px;font-size:13px;color:var(--text);background:#fafbfc;outline:none;cursor:pointer}
.rec-list{display:flex;flex-direction:column;gap:10px}
.rec-card{background:var(--white);border-radius:var(--radius);border:1px solid #f0f2f8;box-shadow:var(--shadow);overflow:hidden}
.rec-card.new-reply{border-left:3px solid var(--orange)}
.rec-head{padding:12px 16px;display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid #f5f6fa;cursor:pointer;user-select:none}
.rec-head:hover{background:var(--blue-light)}
.rec-head-left{display:flex;align-items:center;gap:10px}
.rec-ic{width:36px;height:36px;border-radius:9px;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.rec-meta strong{display:block;font-size:13px;color:var(--text)}
.rec-meta span{font-size:11.5px;color:var(--muted)}
.rec-head-right{display:flex;align-items:center;gap:8px}
.badge{display:inline-flex;align-items:center;gap:4px;font-size:11px;font-weight:600;padding:3px 9px;border-radius:20px}
.badge::before{content:'';width:5px;height:5px;border-radius:50%;background:currentColor;display:inline-block}
.new-dot{width:8px;height:8px;border-radius:50%;background:var(--orange);flex-shrink:0}
.rec-body{padding:14px 16px;display:none}
.rec-body.open{display:block}
.rec-msg-box{background:#fafbfc;border-radius:8px;padding:11px 13px;font-size:13px;color:var(--text);line-height:1.6;margin-bottom:10px;border:1px solid #f0f2f8}
.rec-msg-box .msg-label{font-size:10px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.5px;margin-bottom:5px}
.rec-reply{background:#e8f7f2;border-radius:8px;padding:11px 13px;font-size:13px;color:#065f46;line-height:1.6;border:1px solid #a7e3cb}
.rec-reply .msg-label{font-size:10px;font-weight:700;color:var(--green);text-transform:uppercase;letter-spacing:.5px;margin-bottom:5px}
.rec-no-reply{background:#fff8e6;border-radius:8px;padding:10px 13px;font-size:13px;color:#7a4f00;border:1px solid #f6c26b;display:flex;align-items:center;gap:7px}
.empty{text-align:center;padding:3rem;color:var(--muted);font-size:13px}
.empty i{font-size:40px;display:block;margin-bottom:8px;opacity:.3}
@media(max-width:960px){.cg{grid-template-columns:1fr}.stats{grid-template-columns:repeat(2,1fr)}}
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
        <a href="reclamations.php" class="sb-link active">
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
        <div class="topbar-bc">ENSAH &rsaquo; <strong>Réclamations</strong></div>
        <div class="topbar-right">
            <span class="topbar-role"><i class="ti ti-user-circle"></i> Étudiant</span>
            <a href="<?= BASE_URL ?>logout.php" class="topbar-logout"><i class="ti ti-logout" style="font-size:16px"></i></a>
        </div>
    </div>
    <div class="page">
        <div class="page-header-band">
            <h1><i class="ti ti-message-report"></i> Réclamations</h1>
            <p>Gérez vos réclamations d'absence — Année <?= htmlspecialchars($annee) ?></p>
        </div>

        <?php if ($success): ?><div class="msg-ok"><i class="ti ti-check"></i> <?= htmlspecialchars($success) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="msg-err"><i class="ti ti-alert-circle"></i> <?= htmlspecialchars($error) ?></div><?php endif; ?>

        <div class="stats">
            <div class="stat">
                <div class="stat-ic" style="background:var(--blue-light)"><i class="ti ti-message-report" style="color:var(--blue)"></i></div>
                <div><div class="stat-v" style="color:var(--blue)"><?= $stats['total'] ?? 0 ?></div><div class="stat-l">Total envoyées</div></div>
            </div>
            <div class="stat">
                <div class="stat-ic" style="background:#fff8e6"><i class="ti ti-clock" style="color:var(--orange)"></i></div>
                <div><div class="stat-v" style="color:var(--orange)"><?= $stats['en_attente'] ?? 0 ?></div><div class="stat-l">En attente</div></div>
            </div>
            <div class="stat">
                <div class="stat-ic" style="background:#e8f7f2"><i class="ti ti-circle-check" style="color:var(--green)"></i></div>
                <div><div class="stat-v" style="color:var(--green)"><?= $stats['traitees'] ?? 0 ?></div><div class="stat-l">Traitées</div></div>
            </div>
            <div class="stat">
                <div class="stat-ic" style="background:#fff5f5"><i class="ti ti-bell" style="color:var(--red)"></i></div>
                <div><div class="stat-v" style="color:var(--red)"><?= $stats['non_lues'] ?? 0 ?></div><div class="stat-l">Réponses reçues</div></div>
            </div>
        </div>

        <div class="cg">
            <div>
                <div class="card">
                    <div class="card-hd"><h3><i class="ti ti-message-plus"></i> Nouvelle réclamation</h3></div>
                    <div class="card-bd">
                        <?php if (empty($absences_disponibles)): ?>
                        <div class="empty" style="padding:1.5rem"><i class="ti ti-mood-happy"></i> Toutes vos absences ont déjà une réclamation.</div>
                        <?php else: ?>
                        <form method="POST">
                            <input type="hidden" name="action" value="envoyer_reclamation">
                            <div class="fg">
                                <label>Sélectionner une absence</label>
                                <select name="absence_id" id="absSelect" onchange="showAbsInfo(this)" required>
                                    <option value="">-- Choisir une absence --</option>
                                    <?php foreach ($absences_disponibles as $abs): ?>
                                    <option value="<?= $abs['id'] ?>"
                                        data-date="<?= date('d/m/Y', strtotime($abs['date_absence'])) ?>"
                                        data-type="<?= htmlspecialchars($abs['type_seance']) ?>"
                                        data-mat="<?= htmlspecialchars($abs['element_titre']) ?>"
                                        <?= $preselect_absence == $abs['id'] ? 'selected' : '' ?>>
                                        <?= date('d/m/Y', strtotime($abs['date_absence'])) ?> — <?= htmlspecialchars($abs['element_titre']) ?> (<?= htmlspecialchars($abs['type_seance']) ?>)
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="abs-info" id="absInfo">
                                <i class="ti ti-calendar-event"></i>
                                <div id="absInfoText"></div>
                            </div>
                            <div class="fg">
                                <label>Message de réclamation</label>
                                <textarea name="message" placeholder="Expliquez les raisons de votre réclamation..." required></textarea>
                            </div>
                            <button type="submit" class="btn-send"><i class="ti ti-send"></i> Envoyer la réclamation</button>
                        </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div>
                <div class="filters-bar">
                    <label>État :</label>
                    <form method="GET">
                        <select name="etat" onchange="this.form.submit()">
                            <option value="">Tous</option>
                            <option value="en_attente" <?= $filtre_etat === 'en_attente' ? 'selected' : '' ?>>En attente</option>
                            <option value="traitee"    <?= $filtre_etat === 'traitee'    ? 'selected' : '' ?>>Traitée</option>
                            <option value="refusee"    <?= $filtre_etat === 'refusee'    ? 'selected' : '' ?>>Rejetée</option>
                        </select>
                    </form>
                </div>

                <?php if (empty($reclamations)): ?>
                <div class="empty" style="background:var(--white);border-radius:var(--radius);padding:3rem;box-shadow:var(--shadow)">
                    <i class="ti ti-message-off"></i> Aucune réclamation envoyée
                </div>
                <?php else: ?>
                <div class="rec-list">
                    <?php foreach ($reclamations as $rec):
                        $b = $etat_badge[$rec['etat']] ?? $etat_badge['en_attente'];
                        $has_new = (bool)$rec['reponse'] && !$rec['vue_etudiant'];
                    ?>
                    <div class="rec-card <?= $has_new ? 'new-reply' : '' ?>" id="card-<?= $rec['id'] ?>">
                        <div class="rec-head" onclick="toggleRec(<?= $rec['id'] ?>, <?= $rec['vue_etudiant'] ? 1 : 0 ?>)">
                            <div class="rec-head-left">
                                <div class="rec-ic" style="background:<?= $b['bg'] ?>">
                                    <i class="ti ti-message-report" style="color:<?= $b['color'] ?>;font-size:16px"></i>
                                </div>
                                <div class="rec-meta">
                                    <strong><?= htmlspecialchars($rec['element_titre']) ?></strong>
                                    <span><?= date('d/m/Y', strtotime($rec['date_absence'])) ?> · <?= htmlspecialchars($rec['type_seance']) ?> · Envoyée le <?= date('d/m/Y', strtotime($rec['created_at'])) ?></span>
                                </div>
                            </div>
                            <div class="rec-head-right">
                                <?php if ($has_new): ?><div class="new-dot" id="dot-<?= $rec['id'] ?>" title="Réponse reçue"></div><?php endif; ?>
                                <span class="badge" style="background:<?= $b['bg'] ?>;color:<?= $b['color'] ?>"><?= $b['label'] ?></span>
                                <i class="ti ti-chevron-down" id="arr-<?= $rec['id'] ?>" style="font-size:15px;color:var(--muted);transition:transform .2s"></i>
                            </div>
                        </div>
                        <div class="rec-body" id="body-<?= $rec['id'] ?>">
                            <div class="rec-msg-box">
                                <div class="msg-label"><i class="ti ti-user" style="font-size:11px"></i> Votre message</div>
                                <?= nl2br(htmlspecialchars($rec['message'])) ?>
                            </div>
                            <?php if ($rec['reponse']): ?>
                            <div class="rec-reply">
                                <div class="msg-label"><i class="ti ti-shield" style="font-size:11px"></i> Réponse de l'administration</div>
                                <?= nl2br(htmlspecialchars($rec['reponse'])) ?>
                            </div>
                            <?php else: ?>
                            <div class="rec-no-reply"><i class="ti ti-clock" style="font-size:16px;flex-shrink:0"></i> En attente de réponse de l'administration…</div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
function toggleRec(id, dejavu) {
    const body = document.getElementById('body-' + id);
    const arr  = document.getElementById('arr-' + id);
    const open = body.classList.toggle('open');
    arr.style.transform = open ? 'rotate(180deg)' : '';

    if (open && !dejavu) {
        fetch('marquer_lu.php?id=' + id, {method: 'POST'});
        const dot  = document.getElementById('dot-' + id);
        const card = document.getElementById('card-' + id);
        if (dot)  dot.remove();
        if (card) card.classList.remove('new-reply');
    }
}
function showAbsInfo(sel) {
    const opt  = sel.options[sel.selectedIndex];
    const info = document.getElementById('absInfo');
    const txt  = document.getElementById('absInfoText');
    if (sel.value) {
        txt.innerHTML = '<strong>' + opt.dataset.mat + '</strong> · ' + opt.dataset.date + ' · ' + opt.dataset.type;
        info.classList.add('show');
    } else {
        info.classList.remove('show');
    }
}
<?php if ($preselect_absence): ?>
document.addEventListener('DOMContentLoaded', function() {
    const sel = document.getElementById('absSelect');
    if (sel) showAbsInfo(sel);
});
<?php endif; ?>
</script>
</body>
</html>