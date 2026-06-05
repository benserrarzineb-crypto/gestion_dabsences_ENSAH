<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../config.php';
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

$stmt = $pdo->prepare("
    SELECT el.id, el.titre as matiere, COUNT(a.id) as nb_absences, 3 as seuil, MAX(a.date_absence) as derniere_absence
    FROM elements el
    JOIN absences a ON a.element_id = el.id
    WHERE a.etudiant_id = ? AND a.etat = 'non_justifiee' AND a.annee_academique = ?
    GROUP BY el.id, el.titre
    HAVING COUNT(a.id) > 3
    ORDER BY derniere_absence DESC
");
$stmt->execute([$etudiant_id, $annee]);
$rows = $stmt->fetchAll();

$avertissements = [];
foreach ($rows as $i => $row) {
    $num = $i + 1;
    if ($num === 1)     { $niveauKey = 'n1'; $niveauLabel = '1er avertissement'; }
    elseif ($num === 2) { $niveauKey = 'n2'; $niveauLabel = '2ème avertissement'; }
    else                { $niveauKey = 'n3'; $niveauLabel = '3ème avertissement'; }
    $avertissements[] = [
        'id'          => $num,
        'element_id'  => (int)$row['id'],
        'date'        => date('d/m/Y', strtotime($row['derniere_absence'])),
        'matiere'     => $row['matiere'],
        'abs'         => (int)$row['nb_absences'],
        'seuil'       => (int)$row['seuil'],
        'niveauKey'   => $niveauKey,
        'niveauLabel' => $niveauLabel,
        'etat'        => $num >= 2 ? 'Confirmé' : 'Envoyé',
        'detail'      => 'Vous avez dépassé le seuil autorisé d\'absences en ' . $row['matiere'] . '. Nombre d\'absences non justifiées : ' . $row['nb_absences'] . ' (seuil autorisé : ' . $row['seuil'] . '). Veuillez contacter l\'administration.',
    ];
}

$nb_avertissements = count($avertissements);
$nb_absences_total = array_sum(array_column($avertissements, 'abs'));
$nb_resolus        = 0;
$matieres_filtre   = array_unique(array_column($avertissements, 'matiere'));

$photo_url = !empty($etudiant['photo'])
    ? BASE_URL . 'assets/photos/' . $etudiant['photo']
    : BASE_URL . 'assets/photos/default.png';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Avertissements — ENSAH</title>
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
.sb-link{display:flex;align-items:center;gap:9px;padding:9px 10px;border-radius:8px;text-decoration:none;color:rgba(255,255,255,.75);font-size:13.5px;font-weight:500;transition:all .15s;margin-bottom:1px}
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

.warn-banner{background:#fff7ed;border:1px solid #fed7aa;border-radius:10px;padding:14px 18px;margin-bottom:22px;display:flex;align-items:flex-start;gap:12px}
.warn-banner i{color:#f59e0b;font-size:18px;flex-shrink:0;margin-top:1px}
.warn-banner-text{font-size:13px;color:#92400e;line-height:1.6}
.warn-banner-text strong{font-weight:600}

.page-header-band{background:#1565C0;padding:20px 28px;display:flex;flex-direction:column;gap:4px;margin-bottom:1.4rem;border-radius:var(--radius)}
.page-header-band h1{font-size:18px;font-weight:700;color:#fff;display:flex;align-items:center;gap:10px;margin:0}
.page-header-band p{font-size:13px;color:rgba(255,255,255,0.75);margin:0}

.stats-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:22px}
.stat-card{background:var(--white);border:1px solid #e8eaf0;border-radius:var(--radius);box-shadow:var(--shadow);padding:20px;display:flex;align-items:center;gap:16px}
.stat-icon{width:48px;height:48px;border-radius:12px;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.stat-icon i{font-size:24px}
.stat-icon.orange{background:#fff8ec;color:var(--orange)}
.stat-icon.red{background:#fff5f5;color:var(--red)}
.stat-icon.green{background:#e8f7f2;color:var(--green)}
.stat-num{font-size:26px;font-weight:700;color:var(--text)}
.stat-label{font-size:13px;color:var(--muted);margin-top:2px}

.filter-bar{background:var(--white);border:1px solid #e8eaf0;border-radius:var(--radius);padding:14px 18px;margin-bottom:18px;display:flex;gap:10px;align-items:center;flex-wrap:wrap;box-shadow:var(--shadow)}
.filter-label{font-size:13px;font-weight:500;color:var(--muted)}
.filter-bar select{border:1px solid #e8eaf0;border-radius:8px;padding:7px 12px;font-size:13px;color:#374151;background:#f9fafb;outline:none;cursor:pointer}
.filter-bar select:focus{border-color:var(--blue)}

.table-card{background:var(--white);border:1px solid #e8eaf0;border-radius:var(--radius);overflow:hidden;box-shadow:var(--shadow)}
.table-header{padding:15px 20px;border-bottom:1px solid #e8eaf0;display:flex;align-items:center;gap:10px}
.table-title{font-size:15px;font-weight:700;color:var(--text)}
.count-pill{background:var(--blue-light);color:var(--blue);font-size:12px;font-weight:600;padding:3px 10px;border-radius:20px}
table{width:100%;border-collapse:collapse}
thead tr{background:#f9fafb}
th{padding:10px 16px;text-align:left;font-size:11px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.05em;border-bottom:1px solid #e8eaf0}
td{padding:14px 16px;font-size:13px;color:#374151;border-bottom:1px solid #f3f4f6;vertical-align:middle}
tr:last-child td{border-bottom:none}
tr:hover td{background:var(--blue-light)}

.matiere-badge{display:inline-block;background:var(--blue-light);color:var(--blue);font-size:12px;font-weight:500;padding:4px 10px;border-radius:6px}
.prog-wrap{display:flex;align-items:center;gap:10px}
.prog-track{flex:1;height:7px;background:#f3f4f6;border-radius:10px;overflow:hidden;min-width:90px}
.prog-fill{height:100%;border-radius:10px}
.prog-fill.danger{background:var(--red)}
.prog-fill.critical{background:#7f1d1d}
.prog-count{font-size:13px;font-weight:600;min-width:32px;text-align:right}
.prog-count.danger{color:var(--red)}
.prog-count.critical{color:#7f1d1d}
.niveau-pill{display:inline-flex;align-items:center;gap:6px;padding:4px 12px;border-radius:20px;font-size:12px;font-weight:600}
.niveau-pill .dot{width:7px;height:7px;border-radius:50%;background:currentColor}
.niveau-pill.n1{background:#fff7ed;color:#c2410c}
.niveau-pill.n2{background:#fff5f5;color:#b91c1c}
.niveau-pill.n3{background:#450a0a;color:#fca5a5}
.etat-pill{display:inline-block;padding:3px 10px;border-radius:20px;font-size:12px;font-weight:500}
.etat-pill.envoye{background:#fff7ed;color:#c2410c}
.etat-pill.confirme{background:#fff5f5;color:#b91c1c}
.etat-pill.resolu{background:#e8f7f2;color:#15803d}
.btn-action{background:none;border:1px solid #e8eaf0;border-radius:7px;padding:5px 10px;font-size:12px;color:var(--muted);cursor:pointer;font-family:'Segoe UI',sans-serif;transition:all .15s}
.btn-action:hover{background:var(--blue-light);color:var(--blue);border-color:#90CAF9}
.empty-state{text-align:center;padding:48px;color:var(--muted)}
.empty-state i{font-size:44px;display:block;margin-bottom:10px}
.empty-state p{font-size:14px}

/* Modal détail */
#modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.3);z-index:1000;align-items:center;justify-content:center}
.modal-box{background:var(--white);border-radius:14px;width:480px;max-width:94vw;padding:26px;position:relative}
.modal-title{font-size:16px;font-weight:700;color:var(--text);margin-bottom:20px}
.modal-row{display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid #f3f4f6;font-size:13.5px}
.modal-row:last-of-type{border-bottom:none}
.modal-row-label{color:var(--muted)}
.modal-desc{background:#f9fafb;border:1px solid #e8eaf0;border-radius:8px;padding:12px;font-size:13px;color:#374151;line-height:1.6;margin-top:14px}
.modal-footer{display:flex;gap:10px;justify-content:flex-end;margin-top:20px}
.btn-close{background:none;border:1px solid #e8eaf0;border-radius:8px;padding:8px 18px;font-size:13px;color:var(--muted);cursor:pointer;font-family:'Segoe UI',sans-serif}
.btn-reclam{background:var(--blue);color:#fff;border:none;border-radius:8px;padding:8px 18px;font-size:13px;font-weight:500;cursor:pointer;font-family:'Segoe UI',sans-serif;display:flex;align-items:center;gap:6px}
.btn-reclam:hover{background:#0D47A1}

/* Modal réclamation */
#modal-reclam-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.35);z-index:1100;align-items:center;justify-content:center}

@keyframes spin{to{transform:rotate(360deg)}}
@media(max-width:640px){.sidebar{display:none}.page{padding:1rem}.stats-grid{grid-template-columns:repeat(2,1fr)}}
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
        <a href="avertissements.php" class="sb-link active"><i class="ti ti-alert-triangle"></i> Avertissements</a>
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
        <div class="topbar-bc">ENSAH › <strong>Avertissements</strong></div>
        <div class="topbar-right">
            <span class="topbar-role"><i class="ti ti-user-circle"></i> Étudiant</span>
            <a href="<?= BASE_URL ?>logout.php" class="topbar-logout" title="Déconnexion">
                <i class="ti ti-logout" style="font-size:16px"></i>
            </a>
        </div>
    </div>

    <div class="page">
        <div class="page-header-band">
            <h1><i class="ti ti-alert-triangle"></i> Avertissements</h1>
            <p>Consultez vos avertissements pédagogiques liés aux absences — Année <?= htmlspecialchars($annee) ?></p>
        </div>

        <div class="warn-banner">
            <i class="ti ti-info-circle"></i>
            <div class="warn-banner-text">
                <strong>Seuil d'avertissement :</strong> Un avertissement est émis automatiquement dès que vos absences dépassent
                <strong>3 séances</strong> par matière. Au-delà de <strong>2 avertissements</strong>,
                un dossier disciplinaire peut être ouvert. Contactez l'administration pour toute réclamation.
            </div>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon orange"><i class="ti ti-alert-triangle"></i></div>
                <div><div class="stat-num"><?= $nb_avertissements ?></div><div class="stat-label">Avertissements actifs</div></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon red"><i class="ti ti-calendar-x"></i></div>
                <div><div class="stat-num"><?= $nb_absences_total ?></div><div class="stat-label">Absences concernées</div></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon green"><i class="ti ti-circle-check"></i></div>
                <div><div class="stat-num"><?= $nb_resolus ?></div><div class="stat-label">Résolus</div></div>
            </div>
        </div>

        <div class="filter-bar">
            <span class="filter-label">Filtrer :</span>
            <select id="f-matiere" onchange="filtrer()">
                <option value="">Toutes les matières</option>
                <?php foreach ($matieres_filtre as $m): ?>
                <option value="<?= htmlspecialchars($m) ?>"><?= htmlspecialchars($m) ?></option>
                <?php endforeach; ?>
            </select>
            <select id="f-niveau" onchange="filtrer()">
                <option value="">Tous les niveaux</option>
                <option value="n1">1er avertissement</option>
                <option value="n2">2ème avertissement</option>
                <option value="n3">3ème avertissement</option>
            </select>
            <select id="f-etat" onchange="filtrer()">
                <option value="">Tous les états</option>
                <option value="Envoyé">Envoyé</option>
                <option value="Confirmé">Confirmé</option>
                <option value="Résolu">Résolu</option>
            </select>
        </div>

        <div class="table-card">
            <div class="table-header">
                <div class="table-title">Liste des avertissements</div>
                <span class="count-pill" id="count-pill"><?= $nb_avertissements ?> avertissement<?= $nb_avertissements !== 1 ? 's' : '' ?></span>
            </div>
            <?php if ($nb_avertissements > 0): ?>
            <table>
                <thead>
                    <tr><th>#</th><th>Date</th><th>Matière</th><th>Absences / Seuil</th><th>Niveau</th><th>État</th><th>Actions</th></tr>
                </thead>
                <tbody id="tbody"></tbody>
            </table>
            <?php endif; ?>
            <div class="empty-state" id="empty" <?= $nb_avertissements > 0 ? 'style="display:none;"' : '' ?>>
                <i class="ti ti-circle-check" style="color:var(--green)"></i>
                <p>Aucun avertissement — vous n'avez dépassé le seuil dans aucune matière.</p>
            </div>
        </div>
    </div>
</div>

<div id="modal-overlay">
    <div class="modal-box">
        <button onclick="fermerModal()" style="position:absolute;top:14px;right:14px;background:none;border:none;cursor:pointer;color:var(--muted)">
            <i class="ti ti-x" style="font-size:18px"></i>
        </button>
        <div class="modal-title">Détail de l'avertissement</div>
        <div id="modal-body"></div>
        <div class="modal-footer">
            <button class="btn-close" onclick="fermerModal()">Fermer</button>
            <button class="btn-reclam" id="btn-vers-reclam" onclick="versModalReclam()">
                <i class="ti ti-send"></i> Envoyer une réclamation
            </button>
        </div>
    </div>
</div>

<div id="modal-reclam-overlay">
    <div style="background:#fff;border-radius:14px;width:460px;max-width:94vw;padding:26px;position:relative">
        <button onclick="fermerModalReclam()" style="position:absolute;top:14px;right:14px;background:none;border:none;cursor:pointer;color:#94a3b8">
            <i class="ti ti-x" style="font-size:18px"></i>
        </button>
        <div style="font-size:16px;font-weight:700;color:#0d1b3e;margin-bottom:6px;display:flex;align-items:center;gap:8px">
            <i class="ti ti-message-report" style="color:#1565C0"></i> Envoyer une réclamation
        </div>
        <div style="font-size:13px;color:#6b7280;margin-bottom:18px">
            Matière : <strong id="reclam-matiere-label"></strong>
        </div>
        <div style="margin-bottom:14px">
            <label style="font-size:13px;font-weight:500;color:#374151;display:block;margin-bottom:6px">
                Votre message <span style="color:#e53e3e">*</span>
            </label>
            <textarea id="reclam-message" rows="4" placeholder="Expliquez votre situation..."
                style="width:100%;border:1.5px solid #e8eaf0;border-radius:10px;padding:10px 12px;font-size:13px;font-family:'Segoe UI',sans-serif;outline:none;resize:vertical;transition:border-color .2s"
                onfocus="this.style.borderColor='#1565C0'" onblur="this.style.borderColor='#e8eaf0'"></textarea>
        </div>
        <div id="reclam-alert" style="display:none;padding:10px 14px;border-radius:8px;font-size:13px;margin-bottom:12px"></div>
        <div style="display:flex;gap:10px;justify-content:flex-end">
            <button onclick="fermerModalReclam()" style="background:none;border:1px solid #e8eaf0;border-radius:8px;padding:8px 18px;font-size:13px;color:#6b7280;cursor:pointer;font-family:'Segoe UI',sans-serif">
                Annuler
            </button>
            <button id="btn-envoyer-reclam" onclick="envoyerReclamation()"
                style="background:#1565C0;color:#fff;border:none;border-radius:8px;padding:8px 20px;font-size:13px;font-weight:600;cursor:pointer;font-family:'Segoe UI',sans-serif;display:flex;align-items:center;gap:6px">
                <i class="ti ti-send"></i> Envoyer
            </button>
        </div>
    </div>
</div>

<script>
const avertissements = <?= json_encode(array_values($avertissements), JSON_UNESCAPED_UNICODE) ?>;
let currentMatiere = '';

function niveauPill(key,label){return`<span class="niveau-pill ${key}"><span class="dot"></span>${label}</span>`}
function etatPill(e){const m={'Envoyé':'envoye','Confirmé':'confirme','Résolu':'resolu'};return`<span class="etat-pill ${m[e]||''}">${e}</span>`}
function progCls(abs,seuil){return abs>seuil+1?'critical':'danger'}

function afficher(liste){
    const tbody = document.getElementById('tbody');
    const empty = document.getElementById('empty');
    const pill  = document.getElementById('count-pill');
    if(pill) pill.textContent = liste.length + ' avertissement' + (liste.length !== 1 ? 's' : '');
    if(!liste.length){
        if(tbody) tbody.innerHTML = '';
        if(empty) empty.style.display = 'block';
        return;
    }
    if(empty) empty.style.display = 'none';
    const max = r => Math.min((r.abs / (r.seuil + 3)) * 100, 100);
    const cls = r => progCls(r.abs, r.seuil);
    if(tbody) tbody.innerHTML = liste.map(r => `
        <tr>
            <td style="color:var(--muted);font-size:12px">#${String(r.id).padStart(3,'0')}</td>
            <td>${r.date}</td>
            <td><span class="matiere-badge">${r.matiere}</span></td>
            <td><div class="prog-wrap"><div class="prog-track"><div class="prog-fill ${cls(r)}" style="width:${max(r)}%"></div></div><span class="prog-count ${cls(r)}">${r.abs}/${r.seuil}</span></div></td>
            <td>${niveauPill(r.niveauKey, r.niveauLabel)}</td>
            <td>${etatPill(r.etat)}</td>
            <td><button class="btn-action" onclick="ouvrirModal(${r.id})">Détail</button></td>
        </tr>`).join('');
}

function filtrer(){
    const mat  = document.getElementById('f-matiere').value;
    const niv  = document.getElementById('f-niveau').value;
    const etat = document.getElementById('f-etat').value;
    afficher(avertissements.filter(r =>
        (!mat  || r.matiere   === mat)  &&
        (!niv  || r.niveauKey === niv)  &&
        (!etat || r.etat      === etat)
    ));
}

function ouvrirModal(id){
    const r = avertissements.find(d => d.id === id);
    if(!r) return;
    currentMatiere = r.matiere;
    const cls = progCls(r.abs, r.seuil);
    const pct = Math.min((r.abs / (r.seuil + 3)) * 100, 100);
    document.getElementById('modal-body').innerHTML = `
        <div class="modal-row"><span class="modal-row-label">Matière</span><span class="matiere-badge">${r.matiere}</span></div>
        <div class="modal-row"><span class="modal-row-label">Date</span><strong>${r.date}</strong></div>
        <div class="modal-row"><span class="modal-row-label">Niveau</span>${niveauPill(r.niveauKey, r.niveauLabel)}</div>
        <div class="modal-row"><span class="modal-row-label">État</span>${etatPill(r.etat)}</div>
        <div class="modal-row" style="flex-direction:column;align-items:flex-start;gap:8px">
            <span class="modal-row-label">Absences (${r.abs}/${r.seuil})</span>
            <div class="prog-track" style="width:100%;height:8px">
                <div class="prog-fill ${cls}" style="width:${pct}%;height:8px"></div>
            </div>
        </div>
        <div class="modal-desc">${r.detail}</div>`;
    document.getElementById('modal-overlay').style.display = 'flex';
}

function fermerModal(){
    document.getElementById('modal-overlay').style.display = 'none';
}

function versModalReclam(){
    fermerModal();
    document.getElementById('reclam-matiere-label').textContent = currentMatiere;
    document.getElementById('reclam-message').value = '';
    document.getElementById('reclam-alert').style.display = 'none';
    const btn = document.getElementById('btn-envoyer-reclam');
    btn.disabled = false;
    btn.style.display = 'flex';
    btn.innerHTML = '<i class="ti ti-send"></i> Envoyer';
    document.getElementById('modal-reclam-overlay').style.display = 'flex';
}

function fermerModalReclam(){
    document.getElementById('modal-reclam-overlay').style.display = 'none';
}

function envoyerReclamation(){
    const message = document.getElementById('reclam-message').value.trim();
    const alertEl = document.getElementById('reclam-alert');
    const btn     = document.getElementById('btn-envoyer-reclam');

    if(!message){
        alertEl.style.display = 'block';
        alertEl.style.background = '#fff5f5';
        alertEl.style.border = '1px solid #fca5a5';
        alertEl.style.color = '#dc2626';
        alertEl.textContent = 'Veuillez écrire un message.';
        return;
    }

    btn.disabled = true;
    btn.innerHTML = '<i class="ti ti-loader" style="animation:spin 1s linear infinite"></i> Envoi...';

    const fd = new FormData();
    fd.append('matiere', currentMatiere);
    fd.append('message', message);

    fetch('envoyer_reclamation.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            alertEl.style.display = 'block';
            if(data.success){
                alertEl.style.background = '#f0fdf4';
                alertEl.style.border = '1px solid #bbf7d0';
                alertEl.style.color = '#16a34a';
                alertEl.textContent = '✅ ' + data.message;
                btn.style.display = 'none';
                setTimeout(() => fermerModalReclam(), 2000);
            } else {
                alertEl.style.background = '#fff5f5';
                alertEl.style.border = '1px solid #fca5a5';
                alertEl.style.color = '#dc2626';
                alertEl.textContent = '❌ ' + data.message;
                btn.disabled = false;
                btn.innerHTML = '<i class="ti ti-send"></i> Envoyer';
            }
        })
        .catch(() => {
            alertEl.style.display = 'block';
            alertEl.style.background = '#fff5f5';
            alertEl.style.border = '1px solid #fca5a5';
            alertEl.style.color = '#dc2626';
            alertEl.textContent = '❌ Erreur réseau, réessayez.';
            btn.disabled = false;
            btn.innerHTML = '<i class="ti ti-send"></i> Envoyer';
        });
}

document.getElementById('modal-overlay').addEventListener('click', function(e){ if(e.target===this) fermerModal(); });
document.getElementById('modal-reclam-overlay').addEventListener('click', function(e){ if(e.target===this) fermerModalReclam(); });

afficher(avertissements);
</script>
</body>
</html>