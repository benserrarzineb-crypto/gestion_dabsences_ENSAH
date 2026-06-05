<?php
$currentPage = $_SERVER['REQUEST_URI'] ?? '';
function isActive($path) {
    global $currentPage;
    return strpos($currentPage, $path) !== false ? 'active' : '';
}
$reclCount = 0; $justifCount = 0; $permCount = 0;
if (isset($_SESSION['role'])) {
    if ($_SESSION['role'] === 'admin') {
        $reclCount   = $pdo->query("SELECT COUNT(*) FROM reclamations WHERE etat='en_attente'")->fetchColumn();
        $justifCount = $pdo->query("SELECT COUNT(*) FROM justifications WHERE etat='en_attente'")->fetchColumn();
    }
    if ($_SESSION['role'] === 'enseignant' && !empty($_SESSION['enseignant_id'])) {
        $st = $pdo->prepare("SELECT COUNT(*) FROM demandes_permission WHERE enseignant_id=? AND etat='en_attente'");
        $st->execute([$_SESSION['enseignant_id']]);
        $permCount = $st->fetchColumn();
    }
}
?>
<aside class="sidebar">
    <a class="sidebar-brand" href="/gestionabscencefinal/<?= $_SESSION['role'] === 'admin' ? 'admin/dashboard.php' : $_SESSION['role'] . '/dashboard.php' ?>">
        <div class="brand-icon"><i class="bi bi-mortarboard-fill"></i></div>
        <div class="brand-text">
            <h6>ENSAH</h6>
            <small><?php
                if ($_SESSION['role'] === 'admin') echo 'Gestion des absences';
                elseif ($_SESSION['role'] === 'enseignant') echo 'Espace enseignant';
                else echo 'Espace étudiant';
            ?></small>
        </div>
    </a>

    <div class="sidebar-section-label">MON ESPACE</div>
    <ul class="sidebar-nav">
    <?php if ($_SESSION['role'] === 'admin'): ?>
        <li><a href="/gestionabscencefinal/admin/dashboard.php" class="<?= isActive('admin/dashboard') ?>">
            <i class="bi bi-grid-1x2-fill"></i> Tableau de bord</a></li>
        <div class="sidebar-section-label">GESTION</div>
        <li><a href="/gestionabscencefinal/admin/comptes/index.php" class="<?= isActive('admin/comptes') ?>">
            <i class="bi bi-people-fill"></i> Comptes utilisateurs</a></li>
        <div class="sidebar-section-label">ABSENCES</div>
        <li><a href="/gestionabscencefinal/admin/absences/index.php" class="<?= isActive('absences/index') ?>">
            <i class="bi bi-calendar-x-fill"></i> Toutes les absences</a></li>
        <li><a href="/gestionabscencefinal/admin/absences/saisie_manuelle.php" class="<?= isActive('saisie_manuelle') ?>">
            <i class="bi bi-pencil-square"></i> Saisie manuelle</a></li>
        <li><a href="/gestionabscencefinal/admin/absences/valider_justification.php" class="<?= isActive('valider_justification') ?>">
            <i class="bi bi-check-circle-fill"></i> Justifications
            <?php if ($justifCount): ?><span class="sidebar-badge"><?= $justifCount ?></span><?php endif; ?></a></li>
        <li><a href="/gestionabscencefinal/admin/absences/reclamations.php" class="<?= isActive('reclamations') ?>">
            <i class="bi bi-chat-dots-fill"></i> Réclamations
            <?php if ($reclCount): ?><span class="sidebar-badge"><?= $reclCount ?></span><?php endif; ?></a></li>
        <div class="sidebar-section-label">HISTORIQUE</div>
        <li><a href="/gestionabscencefinal/admin/logs/connexions.php" class="<?= isActive('connexions') ?>">
            <i class="bi bi-clock-history"></i> Connexions</a></li>
        <li><a href="/gestionabscencefinal/admin/logs/actions.php" class="<?= isActive('logs/actions') ?>">
            <i class="bi bi-activity"></i> Actions</a></li>

    <?php elseif ($_SESSION['role'] === 'enseignant'): ?>
        <li><a href="/gestionabscencefinal/enseignant/dashboard.php" class="<?= isActive('enseignant/dashboard') ?>">
            <i class="bi bi-grid-1x2-fill"></i> Tableau de bord</a></li>
        <div class="sidebar-section-label">ABSENCES</div>
        <li><a href="/gestionabscencefinal/enseignant/absences/saisie.php" class="<?= isActive('absences/saisie') ?>">
            <i class="bi bi-pencil-square"></i> Saisir des absences</a></li>
        <li><a href="/gestionabscencefinal/enseignant/absences/permissions.php" class="<?= isActive('permissions') ?>">
            <i class="bi bi-envelope-fill"></i> Demandes de permission
            <?php if ($permCount): ?><span class="sidebar-badge"><?= $permCount ?></span><?php endif; ?></a></li>

    <?php else: ?>
        <li><a href="/gestionabscencefinal/etudiant/dashboard.php" class="<?= isActive('etudiant/dashboard') ?>">
            <i class="bi bi-grid-1x2-fill"></i> Tableau de bord</a></li>
        <div class="sidebar-section-label">MES ABSENCES</div>
        <li><a href="/gestionabscencefinal/etudiant/absences/fiche.php" class="<?= isActive('fiche') ?>">
            <i class="bi bi-calendar-x-fill"></i> Ma fiche d'absence</a></li>
        <li><a href="/gestionabscencefinal/etudiant/absences/justifier.php" class="<?= isActive('justifier') ?>">
            <i class="bi bi-file-earmark-check-fill"></i> Justifier une absence</a></li>
        <li><a href="/gestionabscencefinal/etudiant/absences/reclamer.php" class="<?= isActive('reclamer') ?>">
            <i class="bi bi-chat-dots-fill"></i> Réclamations</a></li>
    <?php endif; ?>
    </ul>

    <div class="sidebar-user">
        <div class="user-name"><?= htmlspecialchars($_SESSION['name']) ?></div>
        <div class="user-role"><?= ucfirst($_SESSION['role']) ?></div>
        <a href="/gestionabscencefinal/login/logout.php" class="logout-link">
            <i class="bi bi-box-arrow-right"></i> Déconnexion
        </a>
    </div>
</aside>
<div class="main-content"><div class="page-content">