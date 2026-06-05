<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../includes/auth.php';

if (!isset($_SESSION['utilisateur_id']) || !in_array($_SESSION['role'], ['enseignant', 'admin'])) {
    header('Location: ' . BASE_URL . 'login/index.php');
    exit;
}

$enseignant_id = $_SESSION['enseignant_id'] ?? null;
$erreur = null;
$succes = null;


if (isset($_POST['demande_id'], $_POST['reponse'])) {
    $demande_id = (int)$_POST['demande_id'];
    $reponse    = $_POST['reponse'];
    $message    = trim($_POST['message_reponse'] ?? '');
    $etat       = $reponse === 'OK' ? 'accordee' : 'refusee';

    try {
        $pdo->prepare('UPDATE demandes_permission SET etat=?, reponse=?, traite_at=NOW() WHERE id=?')
            ->execute([$etat, $message, $demande_id]);

        // ── Créer notification automatique pour l'étudiant ──
        $stmt = $pdo->prepare("SELECT dp.etudiant_id, e.titre as element_titre, et.prenom_fr, et.nom_fr
            FROM demandes_permission dp
            JOIN elements e ON e.id = dp.element_id
            JOIN etudiants et ON et.id = dp.etudiant_id
            WHERE dp.id = ?");
        $stmt->execute([$demande_id]);
        $info = $stmt->fetch();

        if ($info) {
            $stmt2 = $pdo->prepare("SELECT id FROM utilisateurs WHERE etudiant_id = ? LIMIT 1");
            $stmt2->execute([$info['etudiant_id']]);
            $user = $stmt2->fetch();

            if ($user) {
                $emoji   = $etat === 'accordee' ? '✅' : '❌';
                $statut  = $etat === 'accordee' ? 'accordée' : 'refusée';
                $msg_notif = "Votre demande de permission pour « {$info['element_titre']} » a été $statut $emoji.";
                if (!empty($message)) {
                    $msg_notif .= " Réponse : $message";
                }

                $pdo->prepare("INSERT INTO notifications_app (user_id, type, message, lien, lu, created_at)
                    VALUES (?, 'permission', ?, 'modules/etudiants/permissions.php', 0, NOW())")
                    ->execute([$user['id'], $msg_notif]);
            }
        }

        $succes = 'Demande traitée avec succès !';
    } catch (PDOException $e) {
        $erreur = 'Erreur : ' . $e->getMessage();
    }
}

if ($_SESSION['role'] === 'enseignant') {
    $stmt = $pdo->prepare('
        SELECT dp.*, e.nom_fr, e.prenom_fr, e.massar, e.photo,
               el.titre AS element_titre, el.code AS element_code
        FROM demandes_permission dp
        JOIN etudiants e  ON dp.etudiant_id = e.id
        JOIN elements  el ON dp.element_id  = el.id
        WHERE dp.enseignant_id = ?
        ORDER BY dp.id DESC
    ');
    $stmt->execute([$enseignant_id]);
} else {
    $stmt = $pdo->query('
        SELECT dp.*, e.nom_fr, e.prenom_fr, e.massar, e.photo,
               el.titre AS element_titre, el.code AS element_code
        FROM demandes_permission dp
        JOIN etudiants e  ON dp.etudiant_id = e.id
        JOIN elements  el ON dp.element_id  = el.id
        ORDER BY dp.id DESC
    ');
}
$demandes   = $stmt->fetchAll();
$en_attente = array_filter($demandes, fn($d) => $d['etat'] === 'en_attente');
$traitees   = array_filter($demandes, fn($d) => $d['etat'] !== 'en_attente');

$page_title  = 'Demandes de permission';
$active_menu = 'abs_permissions';
require_once __DIR__ . '/../../includes/layout.php';
?>

<style>
.page-header-band{background:#1565C0;margin:-24px -24px 24px -3px;padding:20px 28px;display:flex;align-items:center;gap:12px}
.page-header-band h1{font-size:18px;font-weight:700;color:#fff;display:flex;align-items:center;gap:10px;margin:0}
.alert-s{background:#e8f5e9;border:1px solid #a5d6a7;border-radius:10px;padding:10px 16px;margin-bottom:16px;font-size:13px;color:#1D9E75;display:flex;align-items:center;gap:8px}
.alert-e{background:#fff5f5;border:1px solid #fca5a5;border-radius:10px;padding:10px 16px;margin-bottom:16px;font-size:13px;color:#dc2626;display:flex;align-items:center;gap:8px}
.perm-card{background:#fff;border-radius:14px;border:1px solid #e8eaf0;margin-bottom:20px;overflow:hidden}
.perm-card-header{padding:14px 20px;border-bottom:1px solid #e8eaf0;display:flex;align-items:center;gap:8px;font-size:14px;font-weight:600;color:#1a1f36}
.perm-card-header i{color:#1565C0}
.notif-badge{background:#dc2626;color:#fff;padding:2px 8px;border-radius:20px;font-size:11px;margin-left:4px}
.demande-item{border:1px solid #f1f5f9;border-radius:12px;padding:14px 16px;margin:12px 16px;transition:border-color .2s}
.demande-item:hover{border-color:#90CAF9}
.dem-header{display:flex;align-items:center;gap:12px;margin-bottom:10px}
.avatar{width:42px;height:42px;border-radius:50%;background:#E3F2FD;display:flex;align-items:center;justify-content:center;font-size:15px;font-weight:700;color:#1565C0;flex-shrink:0;overflow:hidden}
.avatar img{width:42px;height:42px;object-fit:cover}
.dem-name{font-size:14px;font-weight:600;color:#1a1f36;margin:0}
.dem-sub{font-size:12px;color:#94a3b8;margin:2px 0 0}
.badge{padding:3px 10px;border-radius:20px;font-size:11px;font-weight:600;display:inline-flex;align-items:center;gap:4px}
.badge-en_attente{background:#fff8e1;color:#b45309}
.badge-accordee{background:#dcfce7;color:#16a34a}
.badge-refusee{background:#fee2e2;color:#dc2626}
.dem-message{background:#f8fafc;border-radius:10px;padding:10px 14px;font-size:13px;color:#475569;margin-bottom:10px;line-height:1.6}
.reponse-form{display:flex;flex-direction:column;gap:8px;padding-top:10px;border-top:1px solid #f1f5f9}
.reponse-form textarea{width:100%;border:1.5px solid #e2e8f0;border-radius:10px;padding:8px 12px;font-size:13px;outline:none;resize:vertical;min-height:60px;font-family:inherit;transition:border-color .2s}
.reponse-form textarea:focus{border-color:#1565C0}
.btn-row{display:flex;gap:8px}
.btn-ok{background:#16a34a;color:#fff;border:none;padding:8px 18px;border-radius:8px;font-size:13px;cursor:pointer;display:flex;align-items:center;gap:6px;font-weight:600;transition:background .2s}
.btn-ok:hover{background:#15803d}
.btn-non{background:#dc2626;color:#fff;border:none;padding:8px 18px;border-radius:8px;font-size:13px;cursor:pointer;display:flex;align-items:center;gap:6px;font-weight:600;transition:background .2s}
.btn-non:hover{background:#b91c1c}
.reponse-box{background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;padding:8px 14px;font-size:13px;color:#166534;margin-top:8px}
.reponse-box.refus{background:#fef2f2;border-color:#fecaca;color:#991b1b}
.empty{text-align:center;padding:40px 20px;color:#94a3b8}
.empty i{font-size:2.5rem;display:block;margin-bottom:10px;color:#cbd5e1}
.notif-info{background:#E3F2FD;border:1px solid #90CAF9;border-radius:10px;padding:10px 16px;margin-bottom:16px;font-size:13px;color:#1565C0;display:flex;align-items:center;gap:8px}
</style>

<div class="page-header-band">
    <h1><i class="ti ti-mail"></i> Demandes de permission</h1>
</div>

<?php if ($succes): ?>
<div class="alert-s"><i class="ti ti-check"></i> <?= htmlspecialchars($succes) ?> <span style="opacity:.7;font-size:12px">(Une notification a été envoyée à l'étudiant)</span></div>
<?php endif; ?>
<?php if ($erreur): ?>
<div class="alert-e"><i class="ti ti-alert-circle"></i> <?= htmlspecialchars($erreur) ?></div>
<?php endif; ?>

<div class="perm-card">
    <div class="perm-card-header">
        <i class="ti ti-clock" style="color:#b45309"></i>
        Demandes en attente
        <?php if (count($en_attente) > 0): ?>
            <span class="notif-badge"><?= count($en_attente) ?></span>
        <?php endif; ?>
    </div>

    <?php if (empty($en_attente)): ?>
    <div class="empty">
        <i class="ti ti-circle-check" style="color:#16a34a"></i>
        <p>Aucune demande en attente</p>
    </div>
    <?php else: ?>
        <?php foreach ($en_attente as $d): ?>
        <div class="demande-item">
            <div class="dem-header">
                <div class="avatar">
                    <?php if (!empty($d['photo']) && file_exists(__DIR__ . '/../../assets/photos/' . $d['photo'])): ?>
                        <img src="<?= BASE_URL ?>assets/photos/<?= htmlspecialchars($d['photo']) ?>">
                    <?php else: ?>
                        <?= strtoupper(substr($d['prenom_fr'],0,1) . substr($d['nom_fr'],0,1)) ?>
                    <?php endif; ?>
                </div>
                <div style="flex:1">
                    <div class="dem-name"><?= htmlspecialchars($d['prenom_fr'] . ' ' . $d['nom_fr']) ?></div>
                    <div class="dem-sub">
                        <?= htmlspecialchars($d['massar']) ?> —
                        <?= htmlspecialchars($d['element_titre']) ?>
                    </div>
                </div>
                <span class="badge badge-en_attente"><i class="ti ti-clock"></i> En attente</span>
            </div>
            <div class="dem-message"><?= nl2br(htmlspecialchars($d['message'])) ?></div>
            <form method="POST" class="reponse-form">
                <input type="hidden" name="demande_id" value="<?= $d['id'] ?>">
                <textarea name="message_reponse" placeholder="Message de réponse optionnel (sera inclus dans la notification)..."></textarea>
                <div class="btn-row">
                    <button type="submit" name="reponse" value="OK" class="btn-ok">
                        <i class="ti ti-check"></i> Accorder
                    </button>
                    <button type="submit" name="reponse" value="Non" class="btn-non">
                        <i class="ti ti-x"></i> Refuser
                    </button>
                </div>
            </form>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php if (!empty($traitees)): ?>
<div class="perm-card">
    <div class="perm-card-header">
        <i class="ti ti-history"></i>
        Demandes traitées (<?= count($traitees) ?>)
    </div>
    <?php foreach ($traitees as $d): ?>
    <div class="demande-item">
        <div class="dem-header">
            <div class="avatar">
                <?php if (!empty($d['photo']) && file_exists(__DIR__ . '/../../assets/photos/' . $d['photo'])): ?>
                    <img src="<?= BASE_URL ?>assets/photos/<?= htmlspecialchars($d['photo']) ?>">
                <?php else: ?>
                    <?= strtoupper(substr($d['prenom_fr'],0,1) . substr($d['nom_fr'],0,1)) ?>
                <?php endif; ?>
            </div>
            <div style="flex:1">
                <div class="dem-name"><?= htmlspecialchars($d['prenom_fr'] . ' ' . $d['nom_fr']) ?></div>
                <div class="dem-sub"><?= htmlspecialchars($d['element_titre']) ?></div>
            </div>
            <span class="badge badge-<?= $d['etat'] ?>">
                <?= $d['etat'] === 'accordee' ? '✅ Accordée' : '❌ Refusée' ?>
            </span>
        </div>
        <?php if ($d['reponse']): ?>
        <div class="reponse-box <?= $d['etat'] === 'refusee' ? 'refus' : '' ?>">
            <i class="ti ti-message-reply"></i>
            <?= nl2br(htmlspecialchars($d['reponse'])) ?>
        </div>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php layout_end(); ?>