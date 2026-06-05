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
$success = $error = '';

$stmt = $pdo->prepare("SELECT * FROM etudiants WHERE id = ?");
$stmt->execute([$etudiant_id]);
$etudiant = $stmt->fetch();

if (!$etudiant) {
    header('Location: ' . BASE_URL . 'login/index.php');
    exit;
}

$photo_url = !empty($etudiant['photo'])
    ? BASE_URL . 'assets/photos/' . $etudiant['photo']
    : BASE_URL . 'assets/photos/default.png';

$pdo->prepare("UPDATE demandes_permission SET lu = 1 WHERE etudiant_id = ? AND etat != 'en_attente' AND lu = 0")
    ->execute([$etudiant_id]);


$stmt = $pdo->prepare("SELECT COUNT(*) FROM reclamations WHERE etudiant_id = ? AND reponse IS NOT NULL AND lu = 0");
$stmt->execute([$etudiant_id]); $notifs_reclamations = $stmt->fetchColumn();

$notifs_permissions = 0; 

$stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications_app WHERE user_id = (SELECT id FROM utilisateurs WHERE etudiant_id = ?) AND lu = 0");
$stmt->execute([$etudiant_id]); $nb_notifs = (int)$stmt->fetchColumn();

$enseignants = $pdo->query("SELECT id, nom_fr, prenom_fr FROM enseignants ORDER BY nom_fr")->fetchAll();
$elements = $pdo->query("SELECT id, titre FROM elements ORDER BY titre")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'nouvelle_permission') {
        $enseignant_id = intval($_POST['enseignant_id'] ?? 0);
        $element_id    = intval($_POST['element_id'] ?? 0);
        $message       = trim($_POST['message'] ?? '');
        if (!$enseignant_id || !$element_id || !$message) {
            $error = 'Veuillez remplir tous les champs.';
        } else {
            $pdo->prepare("INSERT INTO demandes_permission (etudiant_id, enseignant_id, element_id, message, etat, created_at) VALUES (?, ?, ?, ?, 'en_attente', NOW())")
                ->execute([$etudiant_id, $enseignant_id, $element_id, $message]);
            $success = 'Demande de permission envoyée avec succès.';
        }
    }
}

$stmt = $pdo->prepare("SELECT COUNT(*) FROM demandes_permission WHERE etudiant_id = ?");
$stmt->execute([$etudiant_id]); $total = $stmt->fetchColumn();
$stmt = $pdo->prepare("SELECT COUNT(*) FROM demandes_permission WHERE etudiant_id = ? AND etat = 'en_attente'");
$stmt->execute([$etudiant_id]); $en_attente = $stmt->fetchColumn();
$stmt = $pdo->prepare("SELECT COUNT(*) FROM demandes_permission WHERE etudiant_id = ? AND etat = 'accordee'");
$stmt->execute([$etudiant_id]); $accordees = $stmt->fetchColumn();
$stmt = $pdo->prepare("SELECT COUNT(*) FROM demandes_permission WHERE etudiant_id = ? AND etat = 'refusee'");
$stmt->execute([$etudiant_id]); $refusees = $stmt->fetchColumn();

$filtre = $_GET['etat'] ?? 'tous';
$where = $filtre !== 'tous' ? "AND dp.etat = " . $pdo->quote($filtre) : '';
$stmt = $pdo->prepare("SELECT dp.*, e.titre as element_titre, ens.nom_fr as ens_nom, ens.prenom_fr as ens_prenom FROM demandes_permission dp JOIN elements e ON e.id = dp.element_id JOIN enseignants ens ON ens.id = dp.enseignant_id WHERE dp.etudiant_id = ? $where ORDER BY dp.created_at DESC");
$stmt->execute([$etudiant_id]);
$permissions = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Permissions — ENSAH</title>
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
.msg-ok,.msg-err{border-radius:9px;padding:9px 14px;font-size:13px;display:flex;align-items:center;gap:7px;margin-bottom:.9rem}
.msg-ok{background:#e8f7f2;border:1px solid #a7e3cb;color:var(--green)}
.msg-err{background:#fff5f5;border:1px solid #fca5a5;color:var(--red)}
.page-header-band{background:#1565C0;padding:20px 28px;display:flex;flex-direction:column;gap:4px;margin-bottom:1.4rem;border-radius:var(--radius)}
.page-header-band h1{font-size:18px;font-weight:700;color:#fff;display:flex;align-items:center;gap:10px;margin:0}
.page-header-band p{font-size:13px;color:rgba(255,255,255,0.75);margin:0}

.stats{display:grid;grid-template-columns:repeat(4,1fr);gap:1rem;margin-bottom:1.4rem}
.stat{background:var(--white);border-radius:var(--radius);padding:1.2rem 1.4rem;box-shadow:var(--shadow);border:1px solid #f0f2f8;display:flex;align-items:center;gap:1rem}
.stat-ic{width:46px;height:46px;border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.stat-ic i{font-size:22px}
.stat-v{font-size:28px;font-weight:800;line-height:1}
.stat-l{font-size:12px;color:var(--muted);margin-top:3px}

.cg{display:grid;grid-template-columns:1fr 1fr;gap:1.2rem}
.card{background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);border:1px solid #f0f2f8;overflow:hidden}
.card-hd{padding:.9rem 1.3rem;border-bottom:1px solid #f5f6fa;display:flex;align-items:center;gap:8px;font-size:14px;font-weight:700;color:var(--text)}
.card-hd i{color:var(--blue);font-size:16px}
.card-bd{padding:1rem 1.3rem}

.fg{margin-bottom:12px}
.fg label{display:block;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--muted);margin-bottom:4px}
.fg select,.fg textarea{width:100%;border:1.5px solid #e8eaf0;border-radius:8px;padding:8px 12px;font-size:13.5px;color:var(--text);background:#fafbfc;outline:none;transition:border-color .15s;font-family:inherit}
.fg select:focus,.fg textarea:focus{border-color:var(--blue);background:#fff}
.fg textarea{resize:vertical;min-height:90px}
.btn-save{background:var(--blue);color:#fff;border:none;border-radius:8px;padding:9px 20px;font-size:13px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:6px}
.btn-save:hover{background:#0D47A1}

.filter-bar{display:flex;align-items:center;gap:8px;margin-bottom:12px}
.filter-bar label{font-size:12px;color:var(--muted);font-weight:500}
.filter-bar select{border:1px solid #e8eaf0;border-radius:8px;padding:5px 10px;font-size:12px;color:var(--text);background:#fafbfc;outline:none}

.perm-list{display:flex;flex-direction:column;gap:10px}
.perm-item{border:1px solid #f0f2f8;border-radius:10px;padding:14px;transition:border-color .15s}
.perm-item:hover{border-color:var(--blue)}
.perm-item-top{display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:8px}
.perm-item-title{font-size:13.5px;font-weight:600;color:var(--text)}
.perm-item-sub{font-size:11.5px;color:var(--muted);margin-top:2px}
.perm-msg{font-size:13px;color:#555;background:#E3F2FD;border-radius:7px;padding:8px 11px;margin-bottom:7px;border-left:3px solid var(--blue)}
.perm-rep{font-size:13px;color:#1a5c3a;background:#e8f7f2;border-radius:7px;padding:8px 11px;border-left:3px solid var(--green)}
.perm-rep.refus{color:#7a1a1a;background:#fff5f5;border-left-color:var(--red)}
.perm-date{font-size:11px;color:var(--muted);margin-top:6px}
.badge{display:inline-flex;align-items:center;gap:3px;font-size:11px;font-weight:600;padding:3px 9px;border-radius:20px}
.badge-attente{background:#fff8e6;color:#b45309}
.badge-accordee{background:#e8f7f2;color:var(--green)}
.badge-refusee{background:#fff5f5;color:var(--red)}
.empty{text-align:center;padding:2rem;color:var(--muted);font-size:13px}
.empty i{font-size:34px;display:block;margin-bottom:7px;opacity:.35}

@media(max-width:960px){.stats{grid-template-columns:repeat(2,1fr)}.cg{grid-template-columns:1fr}}
@media(max-width:640px){.sidebar{display:none}.page{padding:1rem}}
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
        <a href="permissions.php" class="sb-link active">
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
        <div class="topbar-bc">ENSAH › <strong>Permissions</strong></div>
        <div class="topbar-right">
            <span class="topbar-role"><i class="ti ti-user-circle"></i> Étudiant</span>
            <a href="<?= BASE_URL ?>logout.php" class="topbar-logout" title="Déconnexion">
                <i class="ti ti-logout" style="font-size:16px"></i>
            </a>
        </div>
    </div>

    <div class="page">
        <div class="page-header-band">
            <h1><i class="ti ti-send"></i> Permissions</h1>
            <p>Envoyez une demande à un enseignant — Année <?= htmlspecialchars($annee) ?></p>
        </div>

        <?php if ($success): ?><div class="msg-ok"><i class="ti ti-check"></i> <?= htmlspecialchars($success) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="msg-err"><i class="ti ti-alert-circle"></i> <?= htmlspecialchars($error) ?></div><?php endif; ?>

        <div class="stats">
            <div class="stat">
                <div class="stat-ic" style="background:var(--blue-light)"><i class="ti ti-send" style="color:var(--blue)"></i></div>
                <div><div class="stat-v" style="color:var(--blue)"><?= $total ?></div><div class="stat-l">Total envoyées</div></div>
            </div>
            <div class="stat">
                <div class="stat-ic" style="background:#fff8e6"><i class="ti ti-clock" style="color:var(--orange)"></i></div>
                <div><div class="stat-v" style="color:var(--orange)"><?= $en_attente ?></div><div class="stat-l">En attente</div></div>
            </div>
            <div class="stat">
                <div class="stat-ic" style="background:#e8f7f2"><i class="ti ti-circle-check" style="color:var(--green)"></i></div>
                <div><div class="stat-v" style="color:var(--green)"><?= $accordees ?></div><div class="stat-l">Accordées</div></div>
            </div>
            <div class="stat">
                <div class="stat-ic" style="background:#fff5f5"><i class="ti ti-circle-x" style="color:var(--red)"></i></div>
                <div><div class="stat-v" style="color:var(--red)"><?= $refusees ?></div><div class="stat-l">Refusées</div></div>
            </div>
        </div>

        <div class="cg">
            <div class="card">
                <div class="card-hd"><i class="ti ti-plus-circle"></i> Nouvelle demande de permission</div>
                <div class="card-bd">
                    <form method="POST">
                        <input type="hidden" name="action" value="nouvelle_permission">
                        <div class="fg">
                            <label>Enseignant *</label>
                            <select name="enseignant_id" required>
                                <option value="">-- Choisir un enseignant --</option>
                                <?php foreach ($enseignants as $ens): ?>
                                <option value="<?= $ens['id'] ?>"><?= htmlspecialchars($ens['prenom_fr'] . ' ' . $ens['nom_fr']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="fg">
                            <label>Élément / Matière *</label>
                            <select name="element_id" required>
                                <option value="">-- Choisir une matière --</option>
                                <?php foreach ($elements as $el): ?>
                                <option value="<?= $el['id'] ?>"><?= htmlspecialchars($el['titre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="fg">
                            <label>Message *</label>
                            <textarea name="message" placeholder="Expliquez la raison de votre demande..." required></textarea>
                        </div>
                        <button type="submit" class="btn-save"><i class="ti ti-send"></i> Envoyer la demande</button>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-hd"><i class="ti ti-list"></i> Mes demandes</div>
                <div class="card-bd">
                    <div class="filter-bar">
                        <label>État :</label>
                        <select onchange="window.location='permissions.php?etat='+this.value">
                            <option value="tous" <?= $filtre==='tous'?'selected':'' ?>>Tous</option>
                            <option value="en_attente" <?= $filtre==='en_attente'?'selected':'' ?>>En attente</option>
                            <option value="accordee" <?= $filtre==='accordee'?'selected':'' ?>>Accordées</option>
                            <option value="refusee" <?= $filtre==='refusee'?'selected':'' ?>>Refusées</option>
                        </select>
                    </div>
                    <?php if (empty($permissions)): ?>
                    <div class="empty"><i class="ti ti-inbox"></i> Aucune demande de permission</div>
                    <?php else: ?>
                    <div class="perm-list">
                        <?php foreach ($permissions as $p):
                            $badge = match($p['etat']) {
                                'accordee' => ['class'=>'badge-accordee','icon'=>'ti-circle-check','label'=>'Accordée'],
                                'refusee'  => ['class'=>'badge-refusee','icon'=>'ti-circle-x','label'=>'Refusée'],
                                default    => ['class'=>'badge-attente','icon'=>'ti-clock','label'=>'En attente'],
                            };
                        ?>
                        <div class="perm-item">
                            <div class="perm-item-top">
                                <div>
                                    <div class="perm-item-title"><?= htmlspecialchars($p['element_titre']) ?></div>
                                    <div class="perm-item-sub"><i class="ti ti-user" style="font-size:12px"></i> <?= htmlspecialchars($p['ens_prenom'] . ' ' . $p['ens_nom']) ?></div>
                                </div>
                                <span class="badge <?= $badge['class'] ?>"><i class="ti <?= $badge['icon'] ?>"></i> <?= $badge['label'] ?></span>
                            </div>
                            <div class="perm-msg"><i class="ti ti-quote" style="margin-right:5px;color:var(--blue)"></i><?= htmlspecialchars($p['message']) ?></div>
                            <?php if ($p['reponse']): ?>
                            <div class="perm-rep <?= $p['etat']==='refusee'?'refus':'' ?>">
                                <i class="ti ti-arrow-back-up" style="margin-right:5px"></i><strong>Réponse :</strong> <?= htmlspecialchars($p['reponse']) ?>
                            </div>
                            <?php endif; ?>
                            <div class="perm-date">
                                <i class="ti ti-calendar" style="font-size:11px"></i>
                                Envoyée le <?= date('d/m/Y à H:i', strtotime($p['created_at'])) ?>
                                <?php if ($p['traite_at']): ?> — Traitée le <?= date('d/m/Y', strtotime($p['traite_at'])) ?><?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>