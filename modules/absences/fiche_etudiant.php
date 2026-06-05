<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../includes/auth.php';

if (!isset($_SESSION['utilisateur_id']) || !in_array($_SESSION['role'], ['enseignant', 'admin'])) {
    header('Location: ' . BASE_URL . 'login/index.php');
    exit;
}

$annee    = annee_en_cours();
$etudiant = null;
$absences = [];
$erreur   = '';

$search_massar = trim($_GET['massar'] ?? '');

if (!empty($_GET['id'])) {
    $stmt = $pdo->prepare("
        SELECT e.*, c.intitule AS classe_intitule, n.libelle AS niveau_libelle,
               f.alias AS filiere_alias, f.intitule AS filiere_intitule, i.annee_academique
        FROM etudiants e
        LEFT JOIN inscriptions i ON i.etudiant_id = e.id AND i.annee_academique = :annee
        LEFT JOIN classes c ON c.id = i.classe_id
        LEFT JOIN niveaux n ON n.id = c.niveau_id
        LEFT JOIN filieres f ON f.id = n.filiere_id
        WHERE e.id = :id AND e.deleted_at IS NULL LIMIT 1
    ");
    $stmt->execute(['annee' => $annee, 'id' => (int)$_GET['id']]);
    $etudiant = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$etudiant) $erreur = "Étudiant introuvable.";

} elseif ($search_massar !== '') {
    $stmt = $pdo->prepare("
        SELECT e.*, c.intitule AS classe_intitule, n.libelle AS niveau_libelle,
               f.alias AS filiere_alias, f.intitule AS filiere_intitule, i.annee_academique
        FROM etudiants e
        LEFT JOIN inscriptions i ON i.etudiant_id = e.id AND i.annee_academique = :annee
        LEFT JOIN classes c ON c.id = i.classe_id
        LEFT JOIN niveaux n ON n.id = c.niveau_id
        LEFT JOIN filieres f ON f.id = n.filiere_id
        WHERE e.massar = :massar AND e.deleted_at IS NULL LIMIT 1
    ");
    $stmt->execute(['annee' => $annee, 'massar' => $search_massar]);
    $etudiant = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$etudiant) $erreur = "Aucun étudiant trouvé avec le code Massar « " . htmlspecialchars($search_massar) . " ».";
}

if ($etudiant) {
    $stmtAbs = $pdo->prepare("
        SELECT a.*, el.titre AS element_titre, m.titre AS module_titre,
               en.nom_fr AS ens_nom, en.prenom_fr AS ens_prenom,
               j.etat AS justif_etat, j.commentaire_admin AS justif_motif
        FROM absences a
        LEFT JOIN elements el ON el.id = a.element_id
        LEFT JOIN modules m ON m.id = el.module_id
        LEFT JOIN enseignants en ON en.id = a.enseignant_id
        LEFT JOIN justifications j ON j.absence_id = a.id
        WHERE a.etudiant_id = :eid AND a.annee_academique = :annee
        ORDER BY a.date_absence DESC
    ");
    $stmtAbs->execute(['eid' => $etudiant['id'], 'annee' => $annee]);
    $absences = $stmtAbs->fetchAll(PDO::FETCH_ASSOC);
}

$total          = count($absences);
$non_justifiees = count(array_filter($absences, fn($a) => $a['etat'] === 'non_justifiee'));
$justifiees     = count(array_filter($absences, fn($a) => $a['etat'] === 'justifiee'));
$annulees       = count(array_filter($absences, fn($a) => $a['etat'] === 'annulee'));

function photo_f($e) {
    if (!empty($e['photo']) && file_exists(__DIR__ . '/../../assets/photos/' . $e['photo']))
        return BASE_URL . 'assets/photos/' . $e['photo'];
    return null;
}
function init_f($nom, $prenom) {
    return strtoupper(mb_substr($prenom, 0, 1) . mb_substr($nom, 0, 1));
}
function badge_etat_f($etat) {
    return match($etat) {
        'justifiee'     => ['Justifiée',     '#16a34a', '#dcfce7'],
        'non_justifiee' => ['Non justifiée', '#dc2626', '#fee2e2'],
        'annulee'       => ['Annulée',       '#6b7280', '#f3f4f6'],
        default         => [ucfirst($etat),  '#374151', '#f9fafb'],
    };
}
function badge_type_f($type) {
    return match(strtolower($type ?? '')) {
        'cours' => ['Cours', '#7c3aed', '#ede9fe'],
        'td'    => ['TD',    '#0369a1', '#e0f2fe'],
        'tp'    => ['TP',    '#b45309', '#fef3c7'],
        default => [ucfirst($type ?? ''), '#374151', '#f3f4f6'],
    };
}

$nom_etudiant = $etudiant
    ? htmlspecialchars($etudiant['prenom_fr'] . ' ' . $etudiant['nom_fr'])
    : 'Fiche étudiant';

$page_title  = 'Fiche — ' . $nom_etudiant;
$active_menu = 'abs_fiche';
require_once __DIR__ . '/../../includes/layout.php';
?>

<style>
.page-header-band {
    background: #1565C0;
    margin: 0 0 28px 0 !important;
    padding: 22px 32px !important;
    display: flex !important;
    flex-direction: row !important;
    align-items: center !important;
    justify-content: space-between !important;
    gap: 12px;
    flex-wrap: wrap;
    border-radius: var(--radius, 12px) !important;
}
.page-header-band h1 {
    font-size: 20px !important;
    font-weight: 700 !important;
    color: #fff !important;
    display: inline-flex !important;
    align-items: center !important;
    gap: 10px !important;
    margin: 0 !important;
}
.badge-count {
    background: rgba(255, 255, 255, .25);
    color: #fff;
    font-size: 13px;
    font-weight: 500;
    padding: 3px 12px;
    border-radius: 20px;
    margin-left: 8px;
}
.band-btn {
    background: rgba(255, 255, 255, .20);
    color: #fff;
    border: 1.5px solid rgba(255, 255, 255, .45);
    padding: 8px 18px;
    border-radius: 9px;
    font-size: 13px;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 7px;
    text-decoration: none;
    transition: all .15s;
    cursor: pointer;
}
.band-btn:hover {
    background: rgba(255, 255, 255, .32);
    color: #fff;
}
.search-card{background:#fff;border-radius:14px;border:1px solid var(--border);padding:20px 24px;margin-bottom:20px;box-shadow:0 1px 6px rgba(0,0,0,.05)}
.search-card h3{font-size:13px;font-weight:700;color:var(--text-muted);text-transform:uppercase;letter-spacing:.5px;margin-bottom:14px;display:flex;align-items:center;gap:7px}
.search-card h3 i{color:#1565C0}
.search-row{display:flex;gap:10px;align-items:center}
.search-row input{flex:1;padding:10px 14px;border:1.5px solid var(--border);border-radius:9px;font-size:13.5px;color:var(--text);outline:none;font-family:inherit;transition:border-color .15s}
.search-row input:focus{border-color:#1565C0;box-shadow:0 0 0 3px rgba(21,101,192,.12)}
.btn-search{background:#1565C0;color:#fff;border:none;padding:10px 22px;border-radius:9px;font-size:13px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:6px;font-family:inherit;white-space:nowrap}
.btn-search:hover{background:#0D47A1}
.profil-card{background:#fff;border-radius:14px;padding:24px 28px;box-shadow:0 2px 10px rgba(0,0,0,.06);border:1px solid var(--border);margin-bottom:20px;display:flex;align-items:center;gap:24px;flex-wrap:wrap}
.avatar{width:84px;height:84px;border-radius:50%;object-fit:cover;border:3px solid #E3F2FD;flex-shrink:0}
.avatar-init{width:84px;height:84px;border-radius:50%;background:linear-gradient(135deg,#1565C0,#1976D2);color:#fff;font-size:1.6rem;font-weight:700;display:flex;align-items:center;justify-content:center;border:3px solid #E3F2FD;flex-shrink:0}
.profil-nom{font-size:1.25rem;font-weight:700;color:var(--text);margin-bottom:4px}
.profil-nom-ar{font-size:.9rem;color:var(--text-muted);font-family:Arial}
.info-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-top:14px}
.info-item label{font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--text-muted);display:block;margin-bottom:3px}
.info-item .val{font-size:.88rem;font-weight:600;color:var(--text);display:flex;align-items:center;gap:5px}
.info-item .val i{color:#1565C0;font-size:15px}
.stats-row{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:20px}
.scard{background:#fff;border:1px solid var(--border);border-radius:12px;padding:16px;text-align:center;box-shadow:0 1px 6px rgba(0,0,0,.05)}
.scard-num{font-size:2rem;font-weight:800;line-height:1;margin-bottom:5px}
.scard-lbl{font-size:11px;color:var(--text-muted);font-weight:500}
.abs-card{background:#fff;border-radius:14px;border:1px solid var(--border);box-shadow:0 2px 10px rgba(0,0,0,.06);overflow:hidden}
.abs-card-header{padding:14px 20px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between}
.abs-card-header h3{font-size:14px;font-weight:700;display:flex;align-items:center;gap:8px;color:var(--text)}
.abs-card-header h3 i{color:#1565C0}
.pill{display:inline-flex;align-items:center;padding:3px 12px;border-radius:50px;font-size:11.5px;font-weight:600}
.pill-purple{background:#ede9fe;color:#7c3aed}
.pill-gray{background:#f1f5f9;color:#475569}
.empty-state{text-align:center;padding:48px 20px;color:var(--text-muted)}
.empty-state i{font-size:2.4rem;margin-bottom:10px;display:block;color:#cbd5e1}
.empty-state p{font-size:13px}
@media(max-width:700px){.stats-row{grid-template-columns:repeat(2,1fr)}.info-grid{grid-template-columns:repeat(2,1fr)}.profil-card{flex-direction:column}}
@media print{.page-header-band,.sidebar,.topbar,.search-card{display:none !important}body{background:#fff}.abs-card,.scard,.profil-card{box-shadow:none;border:1px solid #e2e8f0}}
</style>

<div class="page-header-band">
    <h1>
        <i class="ti ti-clipboard-list"></i>
        Fiche d'absence — <?= $nom_etudiant ?>
        <?php if ($etudiant && $total > 0): ?>
        <span class="badge-count"><?= $total ?> absence<?= $total > 1 ? 's' : '' ?></span>
        <?php endif; ?>
    </h1>
    <div style="display:flex;gap:10px;flex-wrap:wrap">
        <?php if ($etudiant): ?>
        <a href="javascript:window.print()" class="band-btn"><i class="ti ti-printer"></i> Imprimer</a>
        <?php endif; ?>
    </div>
</div>

<div class="search-card">
    <h3><i class="ti ti-search"></i> Rechercher un étudiant par Code Massar</h3>
    <form method="GET" action="">
        <div class="search-row">
            <input type="text" name="massar" value="<?= htmlspecialchars($search_massar) ?>" placeholder="Ex: TDIA3000008 — Entrez le code Massar de l'étudiant" required>
            <button type="submit" class="btn-search"><i class="ti ti-search"></i> Rechercher</button>
            <?php if ($etudiant || $search_massar): ?>
            <a href="?" class="band-btn" style="background:#f1f5f9;color:#475569;border:1px solid #e2e8f0"><i class="ti ti-x"></i> Réinitialiser</a>
            <?php endif; ?>
        </div>
    </form>
    <?php if ($erreur): ?>
    <div style="background:#fff5f5;border:1px solid #fca5a5;border-radius:8px;padding:10px 14px;margin-top:12px;font-size:13px;color:#dc2626;display:flex;align-items:center;gap:7px">
        <i class="ti ti-alert-circle"></i> <?= $erreur ?>
    </div>
    <?php endif; ?>
</div>

<?php if ($etudiant): ?>
<div class="profil-card">
    <?php $photo = photo_f($etudiant); ?>
    <?php if ($photo): ?>
        <img src="<?= $photo ?>" class="avatar" alt="Photo">
    <?php else: ?>
        <div class="avatar-init"><?= init_f($etudiant['nom_fr'], $etudiant['prenom_fr']) ?></div>
    <?php endif; ?>
    <div style="flex:1">
        <div class="profil-nom"><?= htmlspecialchars($etudiant['prenom_fr'] . ' ' . $etudiant['nom_fr']) ?></div>
        <div class="profil-nom-ar"><?= htmlspecialchars($etudiant['prenom_ar'] . ' ' . $etudiant['nom_ar']) ?></div>
        <div class="info-grid">
            <div class="info-item"><label>Massar</label><div class="val"><i class="ti ti-id-badge"></i><?= htmlspecialchars($etudiant['massar']) ?></div></div>
            <div class="info-item"><label>CIN</label><div class="val"><i class="ti ti-id-badge-2"></i><?= htmlspecialchars($etudiant['cin'] ?? '—') ?></div></div>
            <div class="info-item"><label>Classe</label><div class="val"><i class="ti ti-school"></i><?= htmlspecialchars($etudiant['classe_intitule'] ?? '—') ?></div></div>
            <div class="info-item"><label>Filière</label><div class="val"><i class="ti ti-building"></i><?= htmlspecialchars($etudiant['filiere_intitule'] ?? '—') ?></div></div>
            <div class="info-item"><label>Email</label><div class="val"><i class="ti ti-mail"></i><?= htmlspecialchars($etudiant['email'] ?? '—') ?></div></div>
            <div class="info-item"><label>Téléphone</label><div class="val"><i class="ti ti-phone"></i><?= htmlspecialchars($etudiant['telephone'] ?? '—') ?></div></div>
        </div>
    </div>
</div>

<div class="stats-row">
    <div class="scard"><div class="scard-num" style="color:#1565C0"><?= $total ?></div><div class="scard-lbl">Total absences</div></div>
    <div class="scard"><div class="scard-num" style="color:var(--danger)"><?= $non_justifiees ?></div><div class="scard-lbl">Non justifiées</div></div>
    <div class="scard"><div class="scard-num" style="color:var(--success)"><?= $justifiees ?></div><div class="scard-lbl">Justifiées</div></div>
    <div class="scard"><div class="scard-num" style="color:#6b7280"><?= $annulees ?></div><div class="scard-lbl">Annulées</div></div>
</div>

<div class="abs-card">
    <div class="abs-card-header">
        <h3><i class="ti ti-calendar-x"></i> Historique des absences</h3>
        <div style="display:flex;gap:8px;align-items:center">
            <span class="pill pill-gray"><?= $total ?> absence<?= $total > 1 ? 's' : '' ?></span>
            <span class="pill pill-purple"><?= $annee ?></span>
        </div>
    </div>
    <?php if (empty($absences)): ?>
    <div class="empty-state"><i class="ti ti-circle-check"></i><p>Aucune absence enregistrée pour cet étudiant cette année.</p></div>
    <?php else: ?>
    <div class="table-wrap">
        <table class="tbl">
            <thead>
                <tr><th>Date</th><th>Élément / Module</th><th>Enseignant</th><th>Séance</th><th>État</th><th>Justification</th></tr>
            </thead>
            <tbody>
            <?php foreach ($absences as $abs):
                [$el, $ec, $eb] = badge_etat_f($abs['etat']);
                [$tl, $tc, $tb] = badge_type_f($abs['type_seance']);
            ?>
            <tr>
                <td style="white-space:nowrap"><div style="font-weight:600"><?= date('d/m/Y', strtotime($abs['date_absence'])) ?></div></td>
                <td>
                    <div style="font-weight:600;color:var(--text)"><?= htmlspecialchars($abs['element_titre'] ?? '—') ?></div>
                    <?php if (!empty($abs['module_titre'])): ?><div style="font-size:12px;color:var(--text-muted)"><?= htmlspecialchars($abs['module_titre']) ?></div><?php endif; ?>
                </td>
                <td style="font-weight:500"><?= !empty($abs['ens_prenom']) ? htmlspecialchars($abs['ens_prenom'] . ' ' . $abs['ens_nom']) : '—' ?></td>
                <td><span class="badge" style="background:<?= $tb ?>;color:<?= $tc ?>"><?= $tl ?></span></td>
                <td><span class="badge" style="background:<?= $eb ?>;color:<?= $ec ?>"><?= $el ?></span></td>
                <td style="font-size:12px">
                    <?php if (!empty($abs['justif_etat'])): ?>
                        <?php if ($abs['justif_etat'] === 'acceptee'): ?><span class="badge badge-success"><i class="ti ti-check"></i> Acceptée</span>
                        <?php elseif ($abs['justif_etat'] === 'en_attente'): ?><span class="badge badge-warning"><i class="ti ti-clock"></i> En attente</span>
                        <?php elseif ($abs['justif_etat'] === 'refusee'): ?><span class="badge badge-danger"><i class="ti ti-x"></i> Refusée</span>
                        <?php endif; ?>
                    <?php else: ?><span style="color:var(--text-muted)">—</span><?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>
<?php layout_end(); ?>