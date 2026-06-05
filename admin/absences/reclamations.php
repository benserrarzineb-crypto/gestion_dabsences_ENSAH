<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');
log_action();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $recl_id = (int)($_POST['recl_id'] ?? 0);
    $action  = $_POST['action'] ?? '';
    $reponse = trim($_POST['reponse'] ?? '');
    $etat_map = ['valide' => 'traitee', 'rejete' => 'refusee'];

    if ($recl_id > 0 && isset($etat_map[$action])) {
        $nouvel_etat = $etat_map[$action];

        // Mettre à jour la réclamation
        $pdo->prepare("UPDATE reclamations SET etat = ?, reponse = ?, traite_par = ?, traite_at = NOW() WHERE id = ?")
            ->execute([$nouvel_etat, $reponse ?: null, $_SESSION['utilisateur_id'], $recl_id]);

        log_action('reclamation_' . $action, "Réclamation #$recl_id");

        // Envoyer une notification à l'étudiant
        $recl = $pdo->prepare("SELECT etudiant_id FROM reclamations WHERE id = ?");
        $recl->execute([$recl_id]);
        $reclamation = $recl->fetch();

        if ($reclamation) {
            $msg_notif = $nouvel_etat === 'traitee'
                ? 'Votre réclamation a été acceptée et traitée.'
                : 'Votre réclamation a été refusée.';

            if (!empty($reponse)) {
                $msg_notif .= ' — ' . $reponse;
            }

            $stmt_user = $pdo->prepare("SELECT id FROM utilisateurs WHERE etudiant_id = ? LIMIT 1");
            $stmt_user->execute([$reclamation['etudiant_id']]);
            $user = $stmt_user->fetch();

            if ($user) {
                $pdo->prepare("
                    INSERT INTO notifications_app (user_id, type, message, lien, lu, created_at)
                    VALUES (?, 'reclamation', ?, 'modules/etudiants/reclamations.php', 0, NOW())
                ")->execute([$user['id'], $msg_notif]);
            }
        }
    }

    header('Location: reclamations.php?succes=1');
    exit;
}

$filtre_etat   = $_GET['etat'] ?? 'en_attente';
$etats_valides = ['en_attente', 'traitee', 'refusee', ''];
if (!in_array($filtre_etat, $etats_valides)) $filtre_etat = 'en_attente';

$where  = [];
$params = [];
if ($filtre_etat !== '') {
    $where[]  = 'r.etat = ?';
    $params[] = $filtre_etat;
}
$whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = $pdo->prepare("
    SELECT r.*,
           e.nom_fr, e.prenom_fr, e.massar,
           a.date_absence, a.type_seance,
           el.titre AS element_libelle
    FROM reclamations r
    JOIN etudiants e  ON e.id  = r.etudiant_id
    LEFT JOIN absences a  ON a.id  = r.absence_id
    LEFT JOIN elements el ON el.id = a.element_id
    $whereSQL
    ORDER BY r.created_at DESC
");
$stmt->execute($params);
$reclamations = $stmt->fetchAll();

$compteurs = $pdo->query("SELECT etat, COUNT(*) AS nb FROM reclamations GROUP BY etat")
                 ->fetchAll(PDO::FETCH_KEY_PAIR);

$page_title  = 'Réclamations';
$active_menu = 'admin_recl';
require_once __DIR__ . '/../../includes/layout.php';
?>
<style>
.recl-header{background:#1565C0;margin:-2px -24px 24px -4px;padding:22px 28px;display:flex;align-items:center;justify-content:space-between;color:#fff;border-radius:14px;}
.recl-header h1{font-size:19px;font-weight:700;color:#fff;display:flex;align-items:center;gap:10px;margin:0}
.recl-tabs{display:flex;gap:8px;margin-bottom:20px;flex-wrap:wrap}
.recl-tab{display:inline-flex;align-items:center;gap:7px;padding:9px 18px;border-radius:10px;font-size:13px;font-weight:500;text-decoration:none;border:1.5px solid var(--border);background:#fff;color:var(--text-muted);transition:all .15s}
.recl-tab:hover{border-color:#1565C0;color:#1565C0;background:#E3F2FD}
.recl-tab.active{background:#1565C0;color:#fff;border-color:#1565C0}
.tab-count{background:rgba(255,255,255,.25);padding:1px 7px;border-radius:20px;font-size:11px;font-weight:700}
.recl-tab:not(.active) .tab-count{background:#f1f3f5;color:var(--text-muted)}
.empty-state{text-align:center;padding:48px;color:#94a3b8}
.empty-state i{font-size:40px;display:block;margin-bottom:12px;opacity:.35}
.modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:200;align-items:center;justify-content:center}
.modal-overlay.open{display:flex}
.modal-box{background:#fff;border-radius:14px;width:460px;max-width:95vw;padding:28px;box-shadow:0 20px 60px rgba(0,0,0,.2)}
.modal-box h3{font-size:16px;font-weight:700;margin-bottom:16px;display:flex;align-items:center;gap:8px}
</style>

<div class="recl-header">
    <h1><i class="ti ti-message-exclamation"></i> Réclamations</h1>
</div>

<?php if (isset($_GET['succes'])): ?>
<div class="alert alert-success"><i class="ti ti-check"></i> Action effectuée avec succès. L'étudiant a été notifié.</div>
<?php endif; ?>

<div class="recl-tabs">
    <?php
    $onglets = [
        'en_attente' => ['En attente', 'ti-clock'],
        'traitee'    => ['Traitées',   'ti-circle-check'],
        'refusee'    => ['Refusées',   'ti-circle-x'],
        ''           => ['Toutes',     'ti-list'],
    ];
    foreach ($onglets as $key => $o):
        $actif = ($filtre_etat === $key) ? 'active' : '';
        $nb    = $compteurs[$key] ?? 0;
    ?>
    <a href="?etat=<?= urlencode($key) ?>" class="recl-tab <?= $actif ?>">
        <i class="ti <?= $o[1] ?>"></i> <?= $o[0] ?>
        <?php if ($nb > 0): ?><span class="tab-count"><?= $nb ?></span><?php endif; ?>
    </a>
    <?php endforeach; ?>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="tbl">
            <thead>
                <tr>
                    <th>Étudiant</th><th>Absence</th><th>Message</th>
                    <th>Date</th><th>État</th><th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($reclamations)): ?>
                <tr><td colspan="6"><div class="empty-state"><i class="ti ti-mood-empty"></i><p>Aucune réclamation</p></div></td></tr>
            <?php endif; ?>
            <?php foreach ($reclamations as $r): ?>
                <tr>
                    <td>
                        <strong><?= htmlspecialchars($r['prenom_fr'] . ' ' . $r['nom_fr']) ?></strong><br>
                        <small style="color:#94a3b8"><?= htmlspecialchars($r['massar'] ?? '') ?></small>
                    </td>
                    <td>
                        <?= $r['date_absence'] ? date('d/m/Y', strtotime($r['date_absence'])) : '—' ?>
                        <?php if ($r['element_libelle']): ?>
                            <br><small style="color:#94a3b8"><?= htmlspecialchars($r['element_libelle']) ?></small>
                        <?php endif; ?>
                    </td>
                    <td style="max-width:180px">
                        <div style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="<?= htmlspecialchars($r['message'] ?? '') ?>">
                            <?= htmlspecialchars($r['message'] ?? '—') ?>
                        </div>
                    </td>
                    <td style="white-space:nowrap;color:#94a3b8;font-size:12px">
                        <?= $r['created_at'] ? date('d/m/Y H:i', strtotime($r['created_at'])) : '—' ?>
                    </td>
                    <td>
                        <?php
                        $bmap = ['en_attente' => ['badge-warning','En attente'], 'traitee' => ['badge-success','Traitée'], 'refusee' => ['badge-danger','Refusée']];
                        [$bc,$bl] = $bmap[$r['etat']] ?? ['badge-secondary', $r['etat']];
                        ?>
                        <span class="badge <?= $bc ?>"><?= $bl ?></span>
                    </td>
                    <td>
                        <?php if ($r['etat'] === 'en_attente'): ?>
                        <div style="display:flex;gap:6px">
                            <!-- Bouton Valider avec modal pour ajouter une réponse -->
                            <button class="btn btn-sm btn-success" onclick="openModalValide(<?= $r['id'] ?>)">
                                <i class="ti ti-check"></i>
                            </button>
                            <!-- Bouton Refuser avec modal -->
                            <button class="btn btn-sm btn-danger" onclick="openModalRefus(<?= $r['id'] ?>)">
                                <i class="ti ti-x"></i>
                            </button>
                        </div>
                        <?php elseif ($r['reponse']): ?>
                            <small style="color:#94a3b8" title="<?= htmlspecialchars($r['reponse']) ?>">
                                <i class="ti ti-note"></i> Réponse donnée
                            </small>
                        <?php else: ?>—<?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Valider -->
<div class="modal-overlay" id="modal-valide" onclick="if(event.target===this)closeModals()">
    <div class="modal-box">
        <form method="POST">
            <input type="hidden" name="recl_id" id="modal-valide-id">
            <input type="hidden" name="action"  value="valide">
            <h3><i class="ti ti-circle-check" style="color:#2e7d32"></i> Accepter la réclamation</h3>
            <div class="form-group">
                <label class="form-label">Réponse pour l'étudiant <span style="font-weight:400;color:#aaa">(optionnel)</span></label>
                <textarea name="reponse" class="form-control" rows="3" placeholder="Ex : Absence annulée suite à vérification…"></textarea>
            </div>
            <div style="display:flex;gap:10px;margin-top:16px">
                <button type="button" class="btn btn-outline" onclick="closeModals()">Annuler</button>
                <button class="btn btn-success"><i class="ti ti-check"></i> Confirmer</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Refuser -->
<div class="modal-overlay" id="modal-refus" onclick="if(event.target===this)closeModals()">
    <div class="modal-box">
        <form method="POST">
            <input type="hidden" name="recl_id" id="modal-refus-id">
            <input type="hidden" name="action"  value="rejete">
            <h3><i class="ti ti-circle-x" style="color:#dc3545"></i> Refuser la réclamation</h3>
            <div class="form-group">
                <label class="form-label">Réponse / motif <span style="font-weight:400;color:#aaa">(optionnel)</span></label>
                <textarea name="reponse" class="form-control" rows="3" placeholder="Ex : Justificatif insuffisant…"></textarea>
            </div>
            <div style="display:flex;gap:10px;margin-top:16px">
                <button type="button" class="btn btn-outline" onclick="closeModals()">Annuler</button>
                <button class="btn btn-danger"><i class="ti ti-circle-x"></i> Refuser</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModalValide(id) {
    document.getElementById('modal-valide-id').value = id;
    document.getElementById('modal-valide').classList.add('open');
}
function openModalRefus(id) {
    document.getElementById('modal-refus-id').value = id;
    document.getElementById('modal-refus').classList.add('open');
}
function closeModals() {
    document.getElementById('modal-valide').classList.remove('open');
    document.getElementById('modal-refus').classList.remove('open');
}
</script>
<?php layout_end(); ?>