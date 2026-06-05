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

$stmt = $pdo->prepare("SELECT e.*, c.intitule as classe_nom FROM etudiants e
    LEFT JOIN inscriptions i ON i.etudiant_id = e.id AND i.annee_academique = ?
    LEFT JOIN classes c ON c.id = i.classe_id
    WHERE e.id = ?");
$stmt->execute([$annee, $etudiant_id]);
$etudiant = $stmt->fetch();

if (!$etudiant) {
    header('Location: ' . BASE_URL . 'login/index.php');
    exit;
}

$photo_url = !empty($etudiant['photo'])
    ? BASE_URL . 'assets/photos/' . $etudiant['photo']
    : BASE_URL . 'assets/photos/default.png';

$stmt = $pdo->prepare("SELECT COUNT(*) FROM reclamations WHERE etudiant_id = ? AND reponse IS NOT NULL AND vue_etudiant = 0");
$stmt->execute([$etudiant_id]); $notifs_reclamations = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM demandes_permission WHERE etudiant_id = ? AND etat != 'en_attente' AND lu = 0");
$stmt->execute([$etudiant_id]); $notifs_permissions = $stmt->fetchColumn();


$stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications_app WHERE user_id = (SELECT id FROM utilisateurs WHERE etudiant_id = ?) AND lu = 0");
$stmt->execute([$etudiant_id]); $nb_notifs = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) as total,
    SUM(CASE WHEN etat = 'non_justifiee' THEN 1 ELSE 0 END) as non_justifiees,
    SUM(CASE WHEN etat = 'justifiee' THEN 1 ELSE 0 END) as justifiees,
    SUM(CASE WHEN etat = 'annulee' THEN 1 ELSE 0 END) as annulees
    FROM absences WHERE etudiant_id = ? AND annee_academique = ?");
$stmt->execute([$etudiant_id, $annee]);
$stats = $stmt->fetch();

$stmt = $pdo->prepare("SELECT el.titre, COUNT(*) as nb FROM absences a
    JOIN elements el ON el.id = a.element_id
    WHERE a.etudiant_id = ? AND a.annee_academique = ? AND a.etat != 'annulee'
    GROUP BY el.id, el.titre HAVING nb >= 3");
$stmt->execute([$etudiant_id, $annee]);
$alertes = $stmt->fetchAll();

$annee_filtre = $_GET['annee'] ?? $annee;
$filtre_matiere = $_GET['matiere'] ?? '';
$filtre_etat = $_GET['etat'] ?? '';
$filtre_type = $_GET['type'] ?? '';

$sql = "SELECT a.*, el.titre as element_titre, ens.nom_fr as ens_nom, ens.prenom_fr as ens_prenom
    FROM absences a
    JOIN elements el ON el.id = a.element_id
    LEFT JOIN enseignants ens ON ens.id = a.enseignant_id
    WHERE a.etudiant_id = ? AND a.annee_academique = ?";
$params = [$etudiant_id, $annee_filtre];

if ($filtre_matiere) { $sql .= " AND el.titre = ?"; $params[] = $filtre_matiere; }
if ($filtre_etat)    { $sql .= " AND a.etat = ?";    $params[] = $filtre_etat; }
if ($filtre_type)    { $sql .= " AND a.type_seance = ?"; $params[] = $filtre_type; }

$sql .= " ORDER BY a.date_absence DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$absences = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT DISTINCT el.titre FROM absences a JOIN elements el ON el.id = a.element_id WHERE a.etudiant_id = ? ORDER BY el.titre");
$stmt->execute([$etudiant_id]);
$matieres = $stmt->fetchAll(PDO::FETCH_COLUMN);

$etat_badge = [
    'justifiee'     => ['label' => 'Justifiée',     'color' => '#1D9E75', 'bg' => '#e8f7f2'],
    'non_justifiee' => ['label' => 'Non justifiée', 'color' => '#e53e3e', 'bg' => '#fff5f5'],
    'en_attente'    => ['label' => 'En attente',    'color' => '#EF9F27', 'bg' => '#fff8e6'],
    'annulee'       => ['label' => 'Annulée',       'color' => '#888',    'bg' => '#f5f5f5'],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Mes Absences — ENSAH</title>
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
    transition:all .15s;margin-bottom:1px;position:relative}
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
.topbar-role{background:var(--blue-light);color:var(--blue);font-size:12px;
    font-weight:600;padding:4px 12px;border-radius:20px;border:1px solid #90CAF9;
    display:flex;align-items:center;gap:5px}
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


.alerts{margin-bottom:1.2rem;display:flex;flex-direction:column;gap:7px}
.alert-item{background:#fff8e6;border:1px solid #f6c26b;border-radius:9px;
    padding:10px 14px;display:flex;align-items:center;gap:9px;font-size:13px;color:#7a4f00}
.alert-item i{color:var(--orange);flex-shrink:0}

.stats{display:grid;grid-template-columns:repeat(4,1fr);gap:1rem;margin-bottom:1.4rem}
.stat{background:var(--white);border-radius:var(--radius);padding:1.2rem 1.4rem;
    box-shadow:var(--shadow);border:1px solid #f0f2f8;display:flex;align-items:center;gap:1rem}
.stat-ic{width:48px;height:48px;border-radius:12px;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.stat-ic i{font-size:24px}
.stat-v{font-size:28px;font-weight:800;line-height:1}
.stat-l{font-size:12px;color:var(--muted);margin-top:3px}

.year-tabs{display:flex;gap:8px;margin-bottom:1.2rem;flex-wrap:wrap}
.year-tab{padding:6px 16px;border-radius:8px;border:1px solid #e2e5f0;
    background:var(--white);font-size:13px;font-weight:500;color:#555;
    cursor:pointer;transition:all .15s;text-decoration:none}
.year-tab.active{background:var(--blue);color:#fff;border-color:var(--blue)}
.year-tab:hover:not(.active){border-color:var(--blue);color:var(--blue)}

.filters-bar{background:var(--white);border-radius:var(--radius);border:1px solid #f0f2f8;
    padding:14px 18px;display:flex;gap:12px;flex-wrap:wrap;align-items:center;
    margin-bottom:1.2rem;box-shadow:var(--shadow)}
.filters-bar label{font-size:13px;color:var(--muted);font-weight:500}
.filters-bar select{border:1px solid #e2e5f0;border-radius:8px;padding:7px 12px;
    font-size:13px;color:var(--text);background:#fafbfc;outline:none;cursor:pointer}
.filters-bar select:focus{border-color:var(--blue)}

.table-card{background:var(--white);border-radius:var(--radius);
    border:1px solid #f0f2f8;overflow:hidden;box-shadow:var(--shadow)}
.table-hd{padding:14px 18px;display:flex;align-items:center;
    justify-content:space-between;border-bottom:1px solid #f5f6fa}
.table-hd h2{font-size:14px;font-weight:700;display:flex;align-items:center;gap:7px}
.table-hd h2 i{color:var(--blue);font-size:16px}
.btn-export{background:var(--blue);color:#fff;border:none;border-radius:8px;
    padding:7px 14px;font-size:12px;font-weight:600;cursor:pointer;
    display:flex;align-items:center;gap:5px;transition:background .2s;text-decoration:none}
.btn-export:hover{background:#0D47A1}
table{width:100%;border-collapse:collapse}
thead th{padding:10px 14px;font-size:11px;font-weight:700;color:var(--muted);
    text-transform:uppercase;letter-spacing:.5px;background:#fafbfc;
    text-align:left;border-bottom:1px solid #f0f2f8}
tbody tr{border-bottom:1px solid #f5f6fa;transition:background .15s}
tbody tr:last-child{border:none}
tbody tr:hover{background:#E3F2FD}
tbody td{padding:12px 14px;font-size:13.5px;color:var(--text)}

.badge{display:inline-flex;align-items:center;gap:4px;
    font-size:11px;font-weight:600;padding:3px 9px;border-radius:20px}
.badge::before{content:'';width:5px;height:5px;border-radius:50%;
    background:currentColor;display:inline-block}
.session-tag{background:var(--blue-light);color:var(--blue);
    padding:3px 9px;border-radius:6px;font-size:12px;font-weight:500}

.action-btns{display:flex;gap:5px}
.btn-sm{padding:5px 10px;border-radius:7px;font-size:12px;font-weight:500;
    border:1px solid;cursor:pointer;transition:all .15s;text-decoration:none;display:inline-flex;align-items:center;gap:4px}
.btn-detail{background:#f5f6fa;color:var(--muted);border-color:#e2e5f0}
.btn-detail:hover{background:#e2e5f0}
.btn-justify{background:var(--blue-light);color:var(--blue);border-color:#90CAF9}
.btn-justify:hover{background:var(--blue);color:#fff}
.btn-reclaim{background:#fff5f5;color:var(--red);border-color:#fca5a5}
.btn-reclaim:hover{background:var(--red);color:#fff}
.btn-suivre{background:#fff8e6;color:var(--orange);border-color:#f6c26b}
.btn-suivre:hover{background:var(--orange);color:#fff}

.empty{text-align:center;padding:3rem;color:var(--muted);font-size:13px}
.empty i{font-size:40px;display:block;margin-bottom:8px;opacity:.3}

@media(max-width:960px){.stats{grid-template-columns:repeat(2,1fr)}}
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
        <a href="mes_absences.php" class="sb-link active"><i class="ti ti-calendar-stats"></i> Mes absences</a>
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
        <div class="topbar-bc">ENSAH &rsaquo; <strong>Mes absences</strong></div>
        <div class="topbar-right">
            <span class="topbar-role"><i class="ti ti-user-circle"></i> Étudiant</span>
            <a href="<?= BASE_URL ?>logout.php" class="topbar-logout"><i class="ti ti-logout" style="font-size:16px"></i></a>
        </div>
    </div>

    <div class="page">
        <div class="page-header-band">
            <h1><i class="ti ti-calendar-stats"></i> Mes absences</h1>
            <p>Consultez et gérez vos absences — Année <?= htmlspecialchars($annee_filtre) ?></p>
        </div>

        <?php if (!empty($alertes)): ?>
        <div class="alerts">
            <?php foreach ($alertes as $al): ?>
            <div class="alert-item">
                <i class="ti ti-alert-triangle" style="font-size:17px"></i>
                <div><strong>Avertissement :</strong> Vous avez dépassé le seuil d'absences autorisé (<?= $al['nb'] ?>) dans la matière <strong><?= htmlspecialchars($al['titre']) ?></strong>.</div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <div class="stats">
            <div class="stat">
                <div class="stat-ic" style="background:var(--blue-light)"><i class="ti ti-calendar-stats" style="color:var(--blue)"></i></div>
                <div><div class="stat-v" style="color:var(--blue)"><?= $stats['total'] ?? 0 ?></div><div class="stat-l">Total absences</div></div>
            </div>
            <div class="stat">
                <div class="stat-ic" style="background:#e8f7f2"><i class="ti ti-circle-check" style="color:var(--green)"></i></div>
                <div><div class="stat-v" style="color:var(--green)"><?= $stats['justifiees'] ?? 0 ?></div><div class="stat-l">Justifiées</div></div>
            </div>
            <div class="stat">
                <div class="stat-ic" style="background:#fff5f5"><i class="ti ti-circle-x" style="color:var(--red)"></i></div>
                <div><div class="stat-v" style="color:var(--red)"><?= $stats['non_justifiees'] ?? 0 ?></div><div class="stat-l">Non justifiées</div></div>
            </div>
            <div class="stat">
                <div class="stat-ic" style="background:#fff8e6"><i class="ti ti-clock" style="color:var(--orange)"></i></div>
                <div><div class="stat-v" style="color:var(--orange)"><?= $stats['en_attente'] ?? 0 ?></div><div class="stat-l">En attente</div></div>
            </div>
        </div>

        <div class="year-tabs">
            <?php
            $year_start = (int)date('Y');
            for ($i = 0; $i < 3; $i++):
                $y = ($year_start - $i) . '/' . ($year_start - $i + 1);
                $active = ($y === $annee_filtre) ? 'active' : '';
            ?>
            <a href="?annee=<?= urlencode($y) ?>" class="year-tab <?= $active ?>"><?= $y ?></a>
            <?php endfor; ?>
        </div>

        <div class="filters-bar">
            <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:center">
                <input type="hidden" name="annee" value="<?= htmlspecialchars($annee_filtre) ?>">
                <label>Matière :</label>
                <select name="matiere" onchange="this.form.submit()">
                    <option value="">Toutes</option>
                    <?php foreach ($matieres as $m): ?>
                    <option value="<?= htmlspecialchars($m) ?>" <?= $filtre_matiere === $m ? 'selected' : '' ?>><?= htmlspecialchars($m) ?></option>
                    <?php endforeach; ?>
                </select>
                <label>État :</label>
                <select name="etat" onchange="this.form.submit()">
                    <option value="">Tous</option>
                    <option value="non_justifiee" <?= $filtre_etat === 'non_justifiee' ? 'selected' : '' ?>>Non justifiée</option>
                    <option value="justifiee" <?= $filtre_etat === 'justifiee' ? 'selected' : '' ?>>Justifiée</option>
                    <option value="en_attente" <?= $filtre_etat === 'en_attente' ? 'selected' : '' ?>>En attente</option>
                    <option value="annulee" <?= $filtre_etat === 'annulee' ? 'selected' : '' ?>>Annulée</option>
                </select>
                <label>Type :</label>
                <select name="type" onchange="this.form.submit()">
                    <option value="">Tous</option>
                    <option value="Cours" <?= $filtre_type === 'Cours' ? 'selected' : '' ?>>Cours</option>
                    <option value="TD" <?= $filtre_type === 'TD' ? 'selected' : '' ?>>TD</option>
                    <option value="TP" <?= $filtre_type === 'TP' ? 'selected' : '' ?>>TP</option>
                </select>
            </form>
        </div>

        <div class="table-card">
            <div class="table-hd">
                <h2><i class="ti ti-list"></i> Fiche des absences</h2>
                <a href="?annee=<?= urlencode($annee_filtre) ?>&export=csv" class="btn-export">
                    <i class="ti ti-download" style="font-size:14px"></i> Exporter CSV
                </a>
            </div>
            <?php if (empty($absences)): ?>
            <div class="empty"><i class="ti ti-calendar-off"></i>Aucune absence trouvée</div>
            <?php else: ?>
            <table>
                <thead>
                    <tr><th>#</th><th>Date</th><th>Matière</th><th>Type</th><th>État</th><th>Actions</th></tr>
                </thead>
                <tbody>
                <?php foreach ($absences as $i => $abs):
                    $b = $etat_badge[$abs['etat']] ?? $etat_badge['non_justifiee'];
                ?>
                <tr>
                    <td style="color:#ccc;font-size:12px"><?= $i + 1 ?></td>
                    <td><strong><?= date('d/m/Y', strtotime($abs['date_absence'])) ?></strong></td>
                    <td><?= htmlspecialchars($abs['element_titre']) ?></td>
                    <td><span class="session-tag"><?= htmlspecialchars($abs['type_seance']) ?></span></td>
                    <td><span class="badge" style="background:<?= $b['bg'] ?>;color:<?= $b['color'] ?>"><?= $b['label'] ?></span></td>
                    <td>
                        <div class="action-btns">
                            <?php if ($abs['etat'] === 'non_justifiee'): ?>
                            <a href="justifications.php?absence_id=<?= $abs['id'] ?>" class="btn-sm btn-justify">
                                <i class="ti ti-file-plus" style="font-size:12px"></i> Justifier
                            </a>
                            <a href="reclamations.php?absence_id=<?= $abs['id'] ?>" class="btn-sm btn-reclaim">
                                <i class="ti ti-message-report" style="font-size:12px"></i> Réclamation
                            </a>
                            <?php endif; ?>
                            <?php if ($abs['etat'] === 'en_attente'): ?>
                            <a href="justifications.php?absence_id=<?= $abs['id'] ?>" class="btn-sm btn-suivre">
                                <i class="ti ti-clock" style="font-size:12px"></i> Suivre
                            </a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>
</div>

</body>
</html>