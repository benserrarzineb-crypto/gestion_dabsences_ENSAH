<?php
if (!defined('BASE_URL')) {
    require_once __DIR__ . '/../config.php';
}
if (!isset($page_title))  $page_title  = 'ENSAH';
if (!isset($active_menu)) $active_menu = '';
if (!isset($hide_sidebar)) $hide_sidebar = false;

$role  = $_SESSION['role']  ?? 'etudiant';
$login = $_SESSION['login'] ?? '';

$base = BASE_URL;

$nb_justif_attente = 0;
$nb_recl_attente = 0;
if ($role === 'admin') {
    try {
        $nb_justif_attente = (int)$pdo->query("SELECT COUNT(*) FROM justifications WHERE etat = 'en_attente'")->fetchColumn();
        $nb_recl_attente   = (int)$pdo->query("SELECT COUNT(*) FROM reclamations WHERE etat = 'en_attente'")->fetchColumn();
    } catch (Exception $e) { $nb_justif_attente = 0; $nb_recl_attente = 0; }
}

function layout_end() {
    echo '</main></div></div></body></html>';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?> — ENSAH</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
    <style>
        :root {
            --primary:       #1565C0;
            --primary-dark:  #0D47A1;
            --primary-light: #E3F2FD;
            --primary-muted: rgba(21,101,192,0.10);
            --sidebar-w:     255px;
            --topbar-h:      56px;
            --text:          #1a1f36;
            --text-muted:    #7b809a;
            --bg:            #f5f6fa;
            --white:         #ffffff;
            --border:        #e8eaf0;
            --radius:        10px;
            --success:       #1d9e75;
            --warning:       #ef9f27;
            --danger:        #dc3545;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Segoe UI', system-ui, sans-serif; background: var(--bg); color: var(--text); min-height: 100vh; }

        .app-shell { display: flex; min-height: 100vh; }

        .sidebar {
            width: var(--sidebar-w);
            background: #1565C0;
            display: flex;
            flex-direction: column;
            position: fixed;
            top: 0; left: 0;
            height: 100vh;
            z-index: 100;
            overflow-y: auto;
            overflow-x: hidden;
        }
        .sidebar-brand {
            padding: 0 20px;
            height: var(--topbar-h);
            display: flex;
            align-items: center;
            gap: 10px;
            border-bottom: 1px solid rgba(255,255,255,0.18);
            flex-shrink: 0;
        }
        .brand-logo {
            width: 32px; height: 32px;
            background: rgba(255,255,255,0.2);
            border-radius: 8px;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
        }
        .brand-logo i { color: #fff; font-size: 17px; }
        .brand-name { font-size: 13px; font-weight: 700; color: #fff; line-height: 1.2; }
        .brand-name span { display: block; font-size: 11px; font-weight: 400; color: rgba(255,255,255,0.7); }

        .sidebar-nav { padding: 12px 0; flex: 1; }
        .nav-section { margin-bottom: 4px; }
        .nav-label {
            font-size: 10px; font-weight: 700;
            letter-spacing: 0.8px; text-transform: uppercase;
            color: rgba(255,255,255,0.55);
            padding: 12px 20px 6px;
        }
        .nav-item {
            display: flex; align-items: center; gap: 10px;
            padding: 9px 20px; font-size: 13.5px;
            color: rgba(255,255,255,0.75);
            text-decoration: none;
            transition: all 0.15s; margin: 1px 8px;
            border-radius: 8px; cursor: pointer;
        }
        .nav-item:hover  { background: rgba(255,255,255,0.15); color: #fff; }
        .nav-item.active { background: rgba(255,255,255,0.22); color: #fff; font-weight: 600; }
        .nav-item i { font-size: 18px; flex-shrink: 0; width: 20px; text-align: center; }
        .nav-badge {
            margin-left: auto;
            background: #ff4d4d;
            color: #fff;
            font-size: 10px; font-weight: 700;
            padding: 2px 7px;
            border-radius: 20px;
            min-width: 18px; text-align: center;
        }

        .sidebar-footer {
            border-top: 1px solid rgba(255,255,255,0.18);
            padding: 12px 8px;
        }
        .sidebar-user {
            display: flex; align-items: center; gap: 10px;
            padding: 8px 12px; border-radius: 8px;
        }
        .user-avatar {
            width: 32px; height: 32px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 13px; font-weight: 700; color: #fff; flex-shrink: 0;
        }
        .user-info { flex: 1; min-width: 0; }
        .user-name { font-size: 13px; font-weight: 600; color: #fff; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .user-role { font-size: 11px; color: rgba(255,255,255,0.65); }
        .sidebar-user a { color: rgba(255,255,255,0.65); font-size: 16px; text-decoration: none; flex-shrink: 0; }
        .sidebar-user a:hover { color: #ffd0d0; }

        .main-area { margin-left: var(--sidebar-w); flex: 1; display: flex; flex-direction: column; min-height: 100vh; }
        .main-area.no-sidebar { margin-left: 0; }

        .topbar {
            height: var(--topbar-h); background: var(--white);
            border-bottom: 1px solid var(--border);
            display: flex; align-items: center; padding: 0 24px; gap: 16px;
            position: sticky; top: 0; z-index: 50;
        }
        .topbar-toggle { display: none; background: none; border: none; font-size: 22px; color: var(--text-muted); cursor: pointer; padding: 4px; }
        .topbar-breadcrumb { flex: 1; font-size: 13px; color: var(--text-muted); }
        .topbar-breadcrumb strong { color: var(--text); font-weight: 600; }
        .topbar-actions { display: flex; align-items: center; gap: 8px; }
        .topbar-icon-btn {
            width: 34px; height: 34px; border-radius: 8px;
            display: flex; align-items: center; justify-content: center;
            color: var(--text-muted); text-decoration: none;
            transition: background 0.15s, color 0.15s;
            font-size: 18px; cursor: pointer; border: none; background: none;
        }
        .topbar-icon-btn:hover { background: var(--primary-muted); color: var(--primary); }

        .page-content { flex: 1; padding: 0 24px 24px 24px; }
        .page-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 24px; flex-wrap: wrap; gap: 12px; }
        .page-header h1 { font-size: 20px; font-weight: 700; color: var(--text); }
        .page-header p  { font-size: 13px; color: var(--text-muted); margin-top: 2px; }

        .card { background: var(--white); border-radius: var(--radius); border: 1px solid var(--border); padding: 20px; }
        .card-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px; padding-bottom: 16px; border-bottom: 1px solid var(--border); }
        .card-title { font-size: 15px; font-weight: 600; color: var(--text); display: flex; align-items: center; gap: 8px; }

        .stat-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 24px; }
        .stat-card { background: var(--white); border-radius: var(--radius); border: 1px solid var(--border); padding: 16px 20px; display: flex; align-items: center; gap: 16px; }
        .stat-icon { width: 44px; height: 44px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 22px; flex-shrink: 0; }
        .stat-icon.blue  { background: #E3F2FD; color: var(--primary); }
        .stat-icon.green { background: #e8f5e9; color: var(--success); }
        .stat-icon.amber { background: #fff8e1; color: var(--warning); }
        .stat-icon.red   { background: #fce4ec; color: var(--danger);  }
        .stat-value { font-size: 24px; font-weight: 700; color: var(--text); line-height: 1; }
        .stat-label { font-size: 12px; color: var(--text-muted); margin-top: 3px; }

        .btn { display: inline-flex; align-items: center; gap: 6px; padding: 8px 16px; border-radius: 8px; font-size: 13px; font-weight: 500; text-decoration: none; cursor: pointer; border: none; transition: all 0.15s; font-family: inherit; }
        .btn-primary { background: var(--primary); color: #fff; }
        .btn-primary:hover { background: var(--primary-dark); }
        .btn-outline { background: transparent; color: var(--primary); border: 1px solid var(--primary); }
        .btn-outline:hover { background: var(--primary-light); }
        .btn-sm { padding: 5px 12px; font-size: 12px; }
        .btn-danger  { background: var(--danger);  color: #fff; }
        .btn-success { background: var(--success); color: #fff; }
        .btn-danger:hover  { background: #b71c1c; }
        .btn-success:hover { background: #178a65; }

        .table-wrap { overflow-x: auto; }
        table.tbl { width: 100%; border-collapse: collapse; font-size: 13.5px; }
        table.tbl th { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: var(--text-muted); padding: 10px 14px; border-bottom: 1px solid var(--border); background: #fafbff; text-align: left; }
        table.tbl td { padding: 11px 14px; border-bottom: 1px solid var(--border); color: var(--text); vertical-align: middle; }
        table.tbl tr:last-child td { border-bottom: none; }
        table.tbl tr:hover td { background: #E3F2FD; }

        .badge { display: inline-flex; align-items: center; gap: 4px; padding: 3px 10px; border-radius: 20px; font-size: 11.5px; font-weight: 600; }
        .badge-success   { background: #e8f5e9; color: #1d9e75; }
        .badge-warning   { background: #fff8e1; color: #b07b00; }
        .badge-danger    { background: #fce4ec; color: #c62828; }
        .badge-secondary { background: #f1f3f5; color: #555; }
        .badge-info      { background: #E3F2FD; color: var(--primary); }

        .alert { padding: 12px 16px; border-radius: 8px; font-size: 13px; margin-bottom: 16px; display: flex; align-items: flex-start; gap: 10px; }
        .alert-success { background: #e8f5e9; color: #1a5c38; border-left: 3px solid var(--success); }
        .alert-danger  { background: #fce4ec; color: #7f1d1d; border-left: 3px solid var(--danger);  }
        .alert-warning { background: #fff8e1; color: #78530a; border-left: 3px solid var(--warning); }
        .alert-info    { background: #E3F2FD; color: #1565C0;  border-left: 3px solid var(--primary); }

        .form-group { margin-bottom: 16px; }
        .form-label { font-size: 13px; font-weight: 600; color: var(--text); margin-bottom: 6px; display: block; }
        .form-control { width: 100%; padding: 9px 12px; border: 1px solid var(--border); border-radius: 8px; font-size: 13.5px; color: var(--text); background: var(--white); transition: border-color 0.15s, box-shadow 0.15s; font-family: inherit; }
        .form-control:focus { outline: none; border-color: var(--primary); box-shadow: 0 0 0 3px rgba(21,101,192,0.15); }
        .form-text { font-size: 12px; color: var(--text-muted); margin-top: 4px; }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; }

        .sidebar-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.4); z-index: 99; }

        /* PAGE HEADER BAND */
        .page-header-band {
            background: #1565C0;
            padding: 20px 28px;
            display: flex;
            flex-direction: row;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin: 0 0 24px 0 !important;
            border-radius: var(--radius, 10px) !important;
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

        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); transition: transform 0.25s; }
            .sidebar.open { transform: translateX(0); }
            .sidebar-overlay.open { display: block; }
            .main-area { margin-left: 0; }
            .topbar-toggle { display: flex; }
            .page-content { padding: 16px; }
            .page-header-band { flex-direction: column; align-items: flex-start; }
        }
    </style>
</head>
<body>

<div class="app-shell">

    <aside class="sidebar" id="sidebar" <?= $hide_sidebar ? 'style="display:none"' : '' ?>>

        <div class="sidebar-brand">
            <div class="brand-logo"><i class="ti ti-school"></i></div>
            <div class="brand-name">ENSAH <span>Gestion des absences</span></div>
        </div>

        <nav class="sidebar-nav">

            <div class="nav-section">
                <a href="<?= BASE_URL ?>index.php" class="nav-item <?= $active_menu === 'dashboard' ? 'active' : '' ?>">
                    <i class="ti ti-layout-dashboard"></i> Tableau de bord
                </a>
            </div>

            <?php if ($role === 'admin' || $role === 'enseignant'): ?>
            <div class="nav-section">
                <div class="nav-label">Absences</div>
                <a href="<?= BASE_URL ?>modules/absences/saisie.php" class="nav-item <?= $active_menu === 'abs_saisie' ? 'active' : '' ?>">
                    <i class="ti ti-calendar-off"></i> Saisie des absences
                </a>
                <a href="<?= BASE_URL ?>modules/absences/annuler.php" class="nav-item <?= $active_menu === 'abs_annuler' ? 'active' : '' ?>">
                    <i class="ti ti-x"></i> Annuler une absence
                </a>
                <?php if ($role === 'admin'): ?>
                <a href="<?= BASE_URL ?>admin/absences/index.php" class="nav-item <?= $active_menu === 'abs_admin' ? 'active' : '' ?>">
                    <i class="ti ti-pencil"></i> Modifier une absence
                </a>
                <?php endif; ?>
                <a href="<?= BASE_URL ?>modules/absences/permissions.php" class="nav-item <?= $active_menu === 'abs_permissions' ? 'active' : '' ?>">
                    <i class="ti ti-check"></i> Permissions
                </a>
                <?php if ($role === 'admin'): ?>
                <a href="<?= BASE_URL ?>admin/absences/justifications.php" class="nav-item <?= $active_menu === 'admin_justif' ? 'active' : '' ?>">
                    <i class="ti ti-file-check"></i> Justifications
                    <?php if ($nb_justif_attente > 0): ?>
                        <span class="nav-badge"><?= $nb_justif_attente ?></span>
                    <?php endif; ?>
                </a>
                <a href="<?= BASE_URL ?>admin/absences/reclamations.php" class="nav-item <?= $active_menu === 'admin_recl' ? 'active' : '' ?>">
    <i class="ti ti-message-exclamation"></i> Réclamations
    <?php if ($nb_recl_attente > 0): ?>
        <span class="nav-badge"><?= $nb_recl_attente ?></span>
    <?php endif; ?>
</a>
                <?php elseif ($role === 'enseignant'): ?>
                <a href="<?= BASE_URL ?>modules/absences/reclamations_enseignant.php" class="nav-item <?= $active_menu === 'admin_recl' ? 'active' : '' ?>">
                    <i class="ti ti-message-exclamation"></i> Réclamations
                </a>
                <a href="<?= BASE_URL ?>modules/absences/fiche_etudiant.php" class="nav-item <?= $active_menu === 'abs_fiche' ? 'active' : '' ?>">
                    <i class="ti ti-user-search"></i> Fiche étudiant
                </a>
                <a href="<?= BASE_URL ?>modules/etudiants/liste.php" class="nav-item <?= $active_menu === 'etud_liste' ? 'active' : '' ?>">
                    <i class="ti ti-users"></i> Liste des étudiants
                </a>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <?php if ($role === 'admin'): ?>
            <div class="nav-section">
                <div class="nav-label">Étudiants</div>
                <a href="<?= BASE_URL ?>modules/etudiants/liste.php" class="nav-item <?= $active_menu === 'etud_liste' ? 'active' : '' ?>">
                    <i class="ti ti-users"></i> Liste des étudiants
                </a>
                <a href="<?= BASE_URL ?>modules/absences/fiche_etudiant.php" class="nav-item <?= $active_menu === 'abs_fiche' ? 'active' : '' ?>">
                    <i class="ti ti-user-search"></i> Fiche étudiant
                </a>
                <a href="<?= BASE_URL ?>modules/etudiants/ajouter.php" class="nav-item <?= $active_menu === 'etud_ajouter' ? 'active' : '' ?>">
                    <i class="ti ti-user-plus"></i> Ajouter un étudiant
                </a>
                <a href="<?= BASE_URL ?>modules/etudiants/recherche.php" class="nav-item <?= $active_menu === 'etud_recherche' ? 'active' : '' ?>">
                    <i class="ti ti-search"></i> Recherche
                </a>
                <a href="<?= BASE_URL ?>modules/etudiants/corbeille.php" class="nav-item <?= $active_menu === 'etud_corbeille' ? 'active' : '' ?>">
                    <i class="ti ti-trash"></i> Corbeille
                </a>
            </div>

            <div class="nav-section">
                <div class="nav-label">Structure pédagogique</div>
                <a href="<?= BASE_URL ?>modules/structure/filieres.php" class="nav-item <?= $active_menu === 'struct_filieres' ? 'active' : '' ?>">
                    <i class="ti ti-building"></i> Filières
                </a>
                <a href="<?= BASE_URL ?>modules/structure/niveaux.php" class="nav-item <?= $active_menu === 'struct_niveaux' ? 'active' : '' ?>">
                    <i class="ti ti-stack"></i> Niveaux
                </a>
                <a href="<?= BASE_URL ?>modules/structure/classes.php" class="nav-item <?= $active_menu === 'struct_classes' ? 'active' : '' ?>">
                    <i class="ti ti-chalkboard"></i> Classes
                </a>
                <a href="<?= BASE_URL ?>modules/structure/modules.php" class="nav-item <?= $active_menu === 'struct_modules' ? 'active' : '' ?>">
                    <i class="ti ti-book"></i> Modules
                </a>
                <a href="<?= BASE_URL ?>modules/structure/elements.php" class="nav-item <?= $active_menu === 'struct_elements' ? 'active' : '' ?>">
                    <i class="ti ti-list"></i> Éléments
                </a>
            </div>

            <div class="nav-section">
                <div class="nav-label">Administration</div>
                <a href="<?= BASE_URL ?>admin/comptes/index.php" class="nav-item <?= $active_menu === 'admin_comptes' ? 'active' : '' ?>">
                    <i class="ti ti-user-cog"></i> Comptes utilisateurs
                </a>
                <a href="<?= BASE_URL ?>admin/logs/connexions.php" class="nav-item <?= $active_menu === 'admin_logs' ? 'active' : '' ?>">
                    <i class="ti ti-activity"></i> Logs connexions
                </a>
                <a href="<?= BASE_URL ?>admin/logs/actions.php" class="nav-item <?= $active_menu === 'admin_logs_actions' ? 'active' : '' ?>">
                    <i class="ti ti-history"></i> Logs actions
                </a>
            </div>
            <?php endif; ?>

            <?php if ($role === 'etudiant'): ?>
            <div class="nav-section">
                <div class="nav-label">Mon espace</div>
                <a href="<?= BASE_URL ?>modules/etudiants/profil.php" class="nav-item <?= $active_menu === 'etud_profil' ? 'active' : '' ?>">
                    <i class="ti ti-layout-dashboard"></i> Tableau de bord
                </a>
                <a href="<?= BASE_URL ?>modules/etudiants/mon_profil.php" class="nav-item <?= $active_menu === 'etud_mon_profil' ? 'active' : '' ?>">
                    <i class="ti ti-user-circle"></i> Mon profil
                </a>
                <a href="<?= BASE_URL ?>modules/etudiants/mes_absences.php" class="nav-item <?= $active_menu === 'etud_mes_absences' ? 'active' : '' ?>">
                    <i class="ti ti-calendar-stats"></i> Mes absences
                </a>
                <a href="<?= BASE_URL ?>modules/etudiants/justifications.php" class="nav-item <?= $active_menu === 'etud_justifications' ? 'active' : '' ?>">
                    <i class="ti ti-file-check"></i> Justifications
                </a>
                <a href="<?= BASE_URL ?>modules/etudiants/reclamations.php" class="nav-item <?= $active_menu === 'etud_reclamations' ? 'active' : '' ?>">
                    <i class="ti ti-message-report"></i> Réclamations
                </a>
                <a href="<?= BASE_URL ?>modules/etudiants/permissions.php" class="nav-item <?= $active_menu === 'etud_permissions' ? 'active' : '' ?>">
                    <i class="ti ti-send"></i> Permissions
                </a>
                <a href="<?= BASE_URL ?>modules/etudiants/avertissements.php" class="nav-item <?= $active_menu === 'etud_avertissements' ? 'active' : '' ?>">
                    <i class="ti ti-alert-triangle"></i> Avertissements
                </a>
                <a href="<?= BASE_URL ?>modules/etudiants/notifications.php" class="nav-item <?= $active_menu === 'etud_notifications' ? 'active' : '' ?>">
                    <i class="ti ti-bell"></i> Notifications
                </a>
            </div>
            <?php endif; ?>

        </nav>

        <div class="sidebar-footer">
            <div class="sidebar-user">
                <div class="user-avatar"><?= strtoupper(substr($login, 0, 2)) ?></div>
                <div class="user-info">
                    <div class="user-name"><?= htmlspecialchars($login) ?></div>
                    <div class="user-role"><?= ucfirst($role) ?></div>
                </div>
                <a href="<?= BASE_URL ?>logout.php" title="Déconnexion"><i class="ti ti-logout"></i></a>
            </div>
        </div>

    </aside>

    <div class="sidebar-overlay" id="sidebar-overlay" onclick="closeSidebar()"></div>

    <div class="main-area <?= $hide_sidebar ? 'no-sidebar' : '' ?>">

        <header class="topbar" <?= $hide_sidebar ? 'style="display:none"' : '' ?>>
            <button class="topbar-toggle" onclick="openSidebar()"><i class="ti ti-menu-2"></i></button>
            <div class="topbar-breadcrumb">
                ENSAH &rsaquo; <strong><?= htmlspecialchars($page_title) ?></strong>
            </div>
            <div class="topbar-actions">
                <a href="<?= BASE_URL ?>logout.php" class="topbar-icon-btn" title="Déconnexion">
                    <i class="ti ti-logout"></i>
                </a>
            </div>
        </header>

        <main class="page-content" <?= $hide_sidebar ? 'style="padding:0"' : '' ?>>

<script>
function openSidebar()  { document.getElementById('sidebar').classList.add('open'); document.getElementById('sidebar-overlay').classList.add('open'); }
function closeSidebar() { document.getElementById('sidebar').classList.remove('open'); document.getElementById('sidebar-overlay').classList.remove('open'); }
</script>