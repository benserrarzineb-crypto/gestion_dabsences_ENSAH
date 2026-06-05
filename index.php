<?php
session_start();
require_once __DIR__ . '/includes/auth.php';
require_login();
require_once __DIR__ . '/db.php';

$role  = $_SESSION['role'] ?? 'etudiant';
$login = $_SESSION['login'] ?? '';

$stats = [];
try {
    if ($role === 'admin') {
        $stats['etudiants']  = $pdo->query("SELECT COUNT(*) FROM etudiants WHERE deleted_at IS NULL")->fetchColumn();
        $stats['absences']   = $pdo->query("SELECT COUNT(*) FROM absences WHERE etat = 'non_justifiee'")->fetchColumn();
        $stats['en_attente'] = $pdo->query("SELECT COUNT(*) FROM absences WHERE etat != 'annulee'")->fetchColumn();
        $stats['justifies']  = $pdo->query("SELECT COUNT(*) FROM justifications WHERE etat = 'validee'")->fetchColumn();

    } elseif ($role === 'enseignant') {
        $ens_id = $_SESSION['enseignant_id'] ?? 0;

        $s = $pdo->prepare("SELECT COUNT(*) FROM absences WHERE enseignant_id = ? AND etat != 'annulee'");
        $s->execute([$ens_id]);
        $stats['absences_saisies'] = $s->fetchColumn();

        $s = $pdo->prepare("SELECT COUNT(*) FROM absences WHERE enseignant_id = ? AND DATE(date_absence) = CURDATE()");
        $s->execute([$ens_id]);
        $stats['absences_today'] = $s->fetchColumn();

        $s = $pdo->prepare("SELECT COUNT(*) FROM demandes_permission WHERE enseignant_id = ? AND etat != 'annulee'");
        $s->execute([$ens_id]);
        $stats['permissions_attente'] = $s->fetchColumn();

        $s = $pdo->prepare("
            SELECT COUNT(*) FROM reclamations r
            JOIN absences a ON r.absence_id = a.id
            WHERE a.enseignant_id = ? AND r.etat != 'annulee'
        ");
        $s->execute([$ens_id]);
        $stats['reclamations'] = $s->fetchColumn();

    } elseif ($role === 'etudiant') {
        $etud_id = $_SESSION['etudiant_id'] ?? 0;

        $s = $pdo->prepare("SELECT COUNT(*) FROM absences WHERE etudiant_id = ? AND etat = 'non_justifiee'");
        $s->execute([$etud_id]);
        $stats['mes_absences'] = $s->fetchColumn();

        $s = $pdo->prepare("SELECT COUNT(*) FROM absences WHERE etudiant_id = ? AND etat = 'justifiee'");
        $s->execute([$etud_id]);
        $stats['justifiees'] = $s->fetchColumn();

        $s = $pdo->prepare("SELECT COUNT(*) FROM reclamations r JOIN absences a ON r.absence_id = a.id WHERE a.etudiant_id = ? AND r.etat != 'annulee'");
        $s->execute([$etud_id]);
        $stats['reclamations'] = $s->fetchColumn();

        $s = $pdo->prepare("SELECT COUNT(*) FROM demandes_permission WHERE etudiant_id = ? AND etat != 'annulee'");
        $s->execute([$etud_id]);
        $stats['permissions'] = $s->fetchColumn();
    }
} catch (Exception $e) {}

$page_title  = 'Tableau de bord';
$active_menu = 'dashboard';
require_once __DIR__ . '/includes/layout.php';
?>

<style>
.dashboard-header-band {
    background: #1565C0;
    margin: -4px -24px 24px -2px;
    padding: 15px 28px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    border-radius:14px;
}
.dashboard-header-band h1 {
    font-size: 18px; font-weight: 700; color: #fff; margin: 0;
    display: flex; align-items: center; gap: 10px;
}
.dashboard-header-band p {
    font-size: 13px; color: rgba(255,255,255,0.75); margin-top: 4px;
}
.dashboard-header-band .role-badge {
    background: rgba(255,255,255,0.2);
    color: #fff;
    border: 1.5px solid rgba(255,255,255,0.4);
    padding: 6px 14px;
    border-radius: 20px;
    font-size: 13px;
    font-weight: 600;
    display: flex; align-items: center; gap: 6px;
}
</style>

<div class="dashboard-header-band">
    <div>
        <h1>Bonjour, <?= htmlspecialchars($login) ?> 👋</h1>
        <p>Bienvenue sur votre espace <?= ucfirst($role) ?> — ENSAH Al Hoceima</p>
    </div>
    <span class="role-badge">
        <i class="ti ti-shield-check"></i>
        <?= ucfirst($role) ?>
    </span>
</div>

<?php if ($role === 'admin' && !empty($stats)): ?>
<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-icon blue"><i class="ti ti-users"></i></div>
        <div><div class="stat-value"><?= $stats['etudiants'] ?? 0 ?></div><div class="stat-label">Étudiants inscrits</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon red"><i class="ti ti-calendar-off"></i></div>
        <div><div class="stat-value"><?= $stats['absences'] ?? 0 ?></div><div class="stat-label">Absences enregistrées</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon amber"><i class="ti ti-clock"></i></div>
        <div><div class="stat-value"><?= $stats['en_attente'] ?? 0 ?></div><div class="stat-label">En attente</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green"><i class="ti ti-circle-check"></i></div>
        <div><div class="stat-value"><?= $stats['justifies'] ?? 0 ?></div><div class="stat-label">Justifiées</div></div>
    </div>
</div>
<?php endif; ?>

<?php if ($role === 'enseignant' && !empty($stats)): ?>
<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-icon red"><i class="ti ti-calendar-off"></i></div>
        <div>
            <div class="stat-value"><?= $stats['absences_saisies'] ?? 0 ?></div>
            <div class="stat-label">Total absences saisies</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon blue"><i class="ti ti-calendar-event"></i></div>
        <div>
            <div class="stat-value"><?= $stats['absences_today'] ?? 0 ?></div>
            <div class="stat-label">Absences aujourd'hui</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon amber"><i class="ti ti-writing"></i></div>
        <div>
            <div class="stat-value"><?= $stats['permissions_attente'] ?? 0 ?></div>
            <div class="stat-label">Permissions en attente</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green"><i class="ti ti-message-exclamation"></i></div>
        <div>
            <div class="stat-value"><?= $stats['reclamations'] ?? 0 ?></div>
            <div class="stat-label">Réclamations à traiter</div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if ($role === 'etudiant' && !empty($stats)): ?>
<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-icon red"><i class="ti ti-calendar-off"></i></div>
        <div><div class="stat-value"><?= $stats['mes_absences'] ?? 0 ?></div><div class="stat-label">Mes absences</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green"><i class="ti ti-circle-check"></i></div>
        <div><div class="stat-value"><?= $stats['justifiees'] ?? 0 ?></div><div class="stat-label">Justifiées</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon amber"><i class="ti ti-writing"></i></div>
        <div><div class="stat-value"><?= $stats['permissions'] ?? 0 ?></div><div class="stat-label">Permissions en attente</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon blue"><i class="ti ti-message-exclamation"></i></div>
        <div><div class="stat-value"><?= $stats['reclamations'] ?? 0 ?></div><div class="stat-label">Réclamations</div></div>
    </div>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <span class="card-title">
            <i class="ti ti-bolt" style="color:#ef9f27; vertical-align:-2px; margin-right:6px;"></i>
            Accès rapides
        </span>
    </div>

   <?php if ($role === 'admin'):
        $shortcuts = [
            ['modules/etudiants/liste.php',     'ti-users',               'Liste étudiants',   '#E3F2FD','#1565C0'],
            ['modules/etudiants/ajouter.php',   'ti-user-plus',           'Ajouter étudiant',  '#e8f5e9','#1d9e75'],
            ['modules/absences/saisie.php',     'ti-calendar-off',        'Saisie absences',   '#fce4ec','#c62828'],
            ['admin/absences/reclamations.php', 'ti-message-exclamation', 'Réclamations',      '#fff8e1','#b07b00'],
            ['modules/structure/classes.php',   'ti-chalkboard',          'Classes',           '#fff8e1','#b07b00'],
            ['admin/comptes/index.php',         'ti-user-cog',            'Comptes',           '#E3F2FD','#1565C0'],
        ];
    elseif ($role === 'enseignant'):
        $shortcuts = [
            ['modules/absences/saisie.php',        'ti-calendar-off',        'Saisie absences',      '#fce4ec','#c62828'],
            ['modules/absences/annuler.php',        'ti-x',                   'Annuler absence',      '#fff8e1','#b07b00'],
            ['modules/absences/permissions.php',    'ti-check',               'Permissions',          '#e8f5e9','#1d9e75'],
            ['modules/absences/fiche_etudiant.php', 'ti-user-search',         'Fiche étudiant',       '#E3F2FD','#1565C0'],
            ['admin/absences/reclamations.php',     'ti-message-exclamation', 'Réclamations',         '#fff3cd','#856404'],
            ['modules/etudiants/liste.php',         'ti-users',               'Liste étudiants',      '#e8f5e9','#1d9e75'],
        ];
    else:
        $shortcuts = [
            ['modules/absences/fiche_etudiant.php', 'ti-calendar-stats', 'Mes absences',        '#E3F2FD','#1565C0'],
            ['modules/absences/permissions.php',    'ti-writing',        'Demande permission',  '#fff8e1','#b07b00'],
            ['admin/absences/reclamations.php',     'ti-message-2',      'Mes réclamations',    '#fce4ec','#c62828'],
        ];
    endif; ?>

    <div style="display:grid; grid-template-columns:repeat(auto-fill,minmax(170px,1fr)); gap:12px;">
        <?php foreach ($shortcuts as [$url,$icon,$label,$bg,$color]): ?>
        <a href="<?= BASE_URL . $url ?>"
           style="display:flex;align-items:center;gap:10px;padding:12px 14px;background:<?= $bg ?>;border-radius:10px;text-decoration:none;transition:opacity 0.15s;"
           onmouseover="this.style.opacity='.8'" onmouseout="this.style.opacity='1'">
            <i class="ti <?= $icon ?>" style="font-size:20px;color:<?= $color ?>;"></i>
            <span style="font-size:13px;font-weight:600;color:<?= $color ?>;"><?= $label ?></span>
        </a>
        <?php endforeach; ?>
    </div>
</div>

<?php layout_end(); ?>