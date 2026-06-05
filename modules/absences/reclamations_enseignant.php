<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../includes/auth.php';

if (!isset($_SESSION['utilisateur_id']) || $_SESSION['role'] !== 'enseignant') {
    header('Location: ' . BASE_URL . 'login/index.php');
    exit;
}

$enseignant_id = $_SESSION['enseignant_id'];
$erreur = null;
$succes = null;

if (isset($_POST['reclamation_id'], $_POST['reponse'])) {
    $reclamation_id = (int)$_POST['reclamation_id'];
    $reponse  = $_POST['reponse'];
    $message  = trim($_POST['message_reponse'] ?? '');
    $etat     = $reponse === 'OK' ? 'traitee' : 'refusee';

    try {
        $pdo->prepare("UPDATE reclamations SET etat=?, reponse=?, traite_at=NOW() WHERE id=?")
            ->execute([$etat, $message, $reclamation_id]);
        $succes = 'Réclamation traitée avec succès !';
    } catch (PDOException $e) {
        $erreur = 'Erreur : ' . $e->getMessage();
    }
}

$stmt = $pdo->prepare("
    SELECT r.*, e.nom_fr, e.prenom_fr, e.massar, e.photo,
           a.date_absence, a.type_seance,
           el.titre AS element_titre, el.code AS element_code
    FROM reclamations r
    JOIN absences  a  ON r.absence_id  = a.id
    JOIN etudiants e  ON r.etudiant_id = e.id
    JOIN elements  el ON a.element_id  = el.id
    WHERE a.enseignant_id = ?
    ORDER BY r.id DESC
");
$stmt->execute([$enseignant_id]);
$reclamations = $stmt->fetchAll();

$en_attente = array_filter($reclamations, fn($r) => $r['etat'] === 'en_attente');
$traitees   = array_filter($reclamations, fn($r) => $r['etat'] !== 'en_attente');

$page_title  = 'Réclamations';
$active_menu = 'admin_recl';
require_once __DIR__ . '/../../includes/layout.php';
?>

<style>
.page-header-band{background:#1565C0;margin:-24px -24px 24px -2px;padding:20px 28px;display:flex;align-items:center;gap:12px}
.page-header-band h1{font-size:18px;font-weight:700;color:#fff;display:flex;align-items:center;gap:10px;margin:0}
.alert-s{background:#e8f5e9;border:1px solid #a5d6a7;border-radius:10px;padding:10px 16px;margin-bottom:16px;font-size:13px;color:#1D9E75;display:flex;align-items:center;gap:8px}
.alert-e{background:#fff5f5;border:1px solid #fca5a5;border-radius:10px;padding:10px 16px;margin-bottom:16px;font-size:13px;color:#dc2626;display:flex;align-items:center;gap:8px}
.stats-row{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-bottom:20px}
.stat-box{background:#fff;border-radius:12px;padding:14px 18px;display:flex;align-items:center;gap:12px;border:1px solid #e8eaf0}
.stat-icon{width:40px;height:40px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0}
.stat-icon.amber{background:#fff8e1;color:#b45309}
.stat-icon.green{background:#dcfce7;color:#16a34a}
.stat-icon.red{background:#fee2e2;color:#dc2626}
.stat-value{font-size:22px;font-weight:700;color:#1a1f36;line-height:1}
.stat-label{font-size:12px;color:#94a3b8;margin-top:2px}
.recl-card-wrap{background:#fff;border-radius:14px;border:1px solid #e8eaf0;margin-bottom:20px;overflow:hidden}
.recl-card-header{padding:14px 20px;border-bottom:1px solid #e8eaf0;display:flex;align-items:center;gap:8px;font-size:14px;font-weight:600;color:#1a1f36}
.recl-card-header i{color:#1565C0}
.notif-badge{background:#dc2626;color:#fff;padding:2px 8px;border-radius:20px;font-size:11px;margin-left:4px}
.recl-item{border:1px solid #f1f5f9;border-radius:12px;padding:14px 16px;margin:12px 16px;transition:border-color .2s}
.recl-item:hover{border-color:#90CAF9}
.recl-header{display:flex;align-items:center;gap:12px;margin-bottom:10px}
.avatar{width:42px;height:42px;border-radius:50%;background:#E3F2FD;display:flex;align-items:center;justify-content:center;font-size:15px;font-weight:700;color:#1565C0;flex-shrink:0;overflow:hidden}
.avatar img{width:42px;height:42px;object-fit:cover}
.recl-name{font-size:14px;font-weight:600;color:#1a1f36;margin:0}
.recl-sub{font-size:12px;color:#94a3b8;margin:2px 0 0}
.badge{padding:3px 10px;border-radius:20px;font-size:11px;font-weight:600;display:inline-flex;align-items:center;gap:4px}
.badge-en_attente{background:#fff8e1;color:#b45309}
.badge-acceptee{background:#dcfce7;color:#16a34a}
.badge-refusee{background:#fee2e2;color:#dc2626}
.abs-info{background:#f8fafc;border-radius:8px;padding:8px 12px;font-size:12px;color:#475569;margin-bottom:8px;display:flex;gap:16px;flex-wrap:wrap}
.abs-info span{display:flex;align-items:center;gap:4px}
.recl-msg{background:#fff8f0;border-left:3px solid #f59e0b;border-radius:0 8px 8px 0;padding:10px 12px;font-size:13px;color:#475569;margin-bottom:10px;line-height:1.6}
.reponse-form{display:flex;flex-direction:column;gap:8px;padding-top:10px;border-top:1px solid #f1f5f9}
.reponse-form textarea{width:100%;border:1.5px solid #e2e8f0;border-radius:10px;padding:8px 12px;font-size:13px;outline:none;resize:vertical;min-height:60px;font-family:inherit;transition:border-color .2s}
.reponse-form textarea:focus{border-color:#1565C0}
.btn-row{display:flex;gap:8px;flex-wrap:wrap}
.btn-ok{background:#16a34a;color:#fff;border:none;padding:8px 18px;border-radius:8px;font-size:13px;cursor:pointer;display:flex;align-items:center;gap:6px;font-weight:600;transition:background .2s}
.btn-ok:hover{background:#15803d}
.btn-non{background:#dc2626;color:#fff;border:none;padding:8px 18px;border-radius:8px;font-size:13px;cursor:pointer;display:flex;align-items:center;gap:6px;font-weight:600;transition:background .2s}
.btn-non:hover{background:#b91c1c}
.reponse-box{background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;padding:8px 14px;font-size:13px;color:#166534;margin-top:8px;display:flex;align-items:flex-start;gap:6px}
.reponse-box.refus{background:#fef2f2;border-color:#fecaca;color:#991b1b}
.empty{text-align:center;padding:40px 20px;color:#94a3b8}
.empty i{font-size:2.5rem;display:block;margin-bottom:10px;color:#cbd5e1}
</style>

<div class="page-header-band">
    <h1><i class="ti ti-message-exclamation"></i> Réclamations des étudiants</h1>
</div>

<?php if ($succes): ?>
<div class="alert-s"><i class="ti ti-check"></i> <?= htmlspecialchars($succes) ?></div>
<?php endif; ?>
<?php if ($erreur): ?>
<div class="alert-e"><i class="ti ti-alert-circle"></i> <?= htmlspecialchars($erreur) ?></div>
<?php endif; ?>

<div class="stats-row">
    <div class="stat-box">
        <div class="stat-icon amber"><i class="ti ti-clock"></i></div>
        <div><div class="stat-value"><?= count($en_attente) ?></div><div class="stat-label">En attente</div></div>
    </div>
    <div class="stat-box">
        <div class="stat-icon green"><i class="ti ti-check"></i></div>
        <div><div class="stat-value"><?= count(array_filter($reclamations, fn($r) => $r['etat'] === 'traitee')) ?></div><div class="stat-label">Acceptées</div></div>
    </div>
    <div class="stat-box">
        <div class="stat-icon red"><i class="ti ti-x"></i></div>
        <div><div class="stat-value"><?= count(array_filter($reclamations, fn($r) => $r['etat'] === 'refusee')) ?></div><div class="stat-label">Refusées</div></div>
    </div>
</div>

<div class="recl-card-wrap">
    <div class="recl-card-header">
        <i class="ti ti-clock" style="color:#b45309"></i>
        Réclamations en attente
        <?php if (count($en_attente) > 0): ?>
            <span class="notif-badge"><?= count($en_attente) ?></span>
        <?php endif; ?>
    </div>
    <?php if (empty($en_attente)): ?>
    <div class="empty"><i class="ti ti-circle-check" style="color:#16a34a"></i><p>Aucune réclamation en attente</p></div>
    <?php else: ?>
        <?php foreach ($en_attente as $r): ?>
        <div class="recl-item">
            <div class="recl-header">
                <div class="avatar">
                    <?php if (!empty($r['photo']) && file_exists(__DIR__ . '/../../assets/photos/' . $r['photo'])): ?>
                        <img src="<?= BASE_URL ?>assets/photos/<?= htmlspecialchars($r['photo']) ?>">
                    <?php else: ?>
                        <?= strtoupper(substr($r['prenom_fr'],0,1) . substr($r['nom_fr'],0,1)) ?>
                    <?php endif; ?>
                </div>
                <div style="flex:1">
                    <div class="recl-name"><?= htmlspecialchars($r['prenom_fr'] . ' ' . $r['nom_fr']) ?></div>
                    <div class="recl-sub">Massar : <?= htmlspecialchars($r['massar']) ?></div>
                </div>
                <span class="badge badge-en_attente"><i class="ti ti-clock"></i> En attente</span>
            </div>
            <div class="abs-info">
                <span><i class="ti ti-book"></i><?= htmlspecialchars($r['element_code'] . ' — ' . $r['element_titre']) ?></span>
                <span><i class="ti ti-calendar"></i><?= date('d/m/Y', strtotime($r['date_absence'])) ?></span>
                <span><i class="ti ti-clock"></i><?= htmlspecialchars($r['type_seance']) ?></span>
            </div>
            <div class="recl-msg"><?= nl2br(htmlspecialchars($r['message'])) ?></div>
            <form method="POST" class="reponse-form">
                <input type="hidden" name="reclamation_id" value="<?= $r['id'] ?>">
                <textarea name="message_reponse" placeholder="Message de réponse (optionnel)..."></textarea>
                <div class="btn-row">
                    <button type="submit" name="reponse" value="OK" class="btn-ok"><i class="ti ti-check"></i> Accepter</button>
                    <button type="submit" name="reponse" value="Non" class="btn-non"><i class="ti ti-x"></i> Refuser</button>
                </div>
            </form>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>


<?php if (!empty($traitees)): ?>
<div class="recl-card-wrap">
    <div class="recl-card-header">
        <i class="ti ti-history"></i> Réclamations traitées (<?= count($traitees) ?>)
    </div>
    <?php foreach ($traitees as $r): ?>
    <div class="recl-item">
        <div class="recl-header">
            <div class="avatar">
                <?php if (!empty($r['photo']) && file_exists(__DIR__ . '/../../assets/photos/' . $r['photo'])): ?>
                    <img src="<?= BASE_URL ?>assets/photos/<?= htmlspecialchars($r['photo']) ?>">
                <?php else: ?>
                    <?= strtoupper(substr($r['prenom_fr'],0,1) . substr($r['nom_fr'],0,1)) ?>
                <?php endif; ?>
            </div>
            <div style="flex:1">
                <div class="recl-name"><?= htmlspecialchars($r['prenom_fr'] . ' ' . $r['nom_fr']) ?></div>
                <div class="recl-sub"><?= htmlspecialchars($r['element_code'] . ' — ' . $r['element_titre']) ?> · <?= date('d/m/Y', strtotime($r['date_absence'])) ?></div>
            </div>
            <span class="badge badge-<?= $r['etat'] ?>"><?= $r['etat'] === 'traitee' ? '✅ Acceptée' : '❌ Refusée' ?></span>
        </div>
        <?php if (!empty($r['message'])): ?>
        <div class="recl-msg"><?= nl2br(htmlspecialchars($r['message'])) ?></div>
        <?php endif; ?>
        <?php if (!empty($r['reponse'])): ?>
        <div class="reponse-box <?= $r['etat'] === 'refusee' ? 'refus' : '' ?>">
            <i class="ti ti-message-reply"></i><?= nl2br(htmlspecialchars($r['reponse'])) ?>
        </div>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php layout_end(); ?>