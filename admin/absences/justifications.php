<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role(['admin']);

$filtre_statut = $_GET['statut'] ?? 'tous';
$search        = $_GET['search'] ?? '';

$where  = "WHERE 1=1";
$params = [];

if ($filtre_statut !== 'tous') {
    $where .= " AND j.etat = :statut";
    $params[':statut'] = $filtre_statut;
}
if ($search !== '') {
    $where .= " AND (e.nom_fr LIKE :search OR e.prenom_fr LIKE :search OR e.massar LIKE :search)";
    $params[':search'] = "%$search%";
}

$page     = max(1, (int)($_GET['page'] ?? 1));
$per_page = 10;
$offset   = ($page - 1) * $per_page;

$count_stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM justifications j
    JOIN absences  a ON a.id = j.absence_id
    JOIN etudiants e ON e.id = a.etudiant_id
    $where
");
$count_stmt->execute($params);
$total       = $count_stmt->fetchColumn();
$total_pages = ceil($total / $per_page);

$stmt = $pdo->prepare("
    SELECT j.*,
           a.etudiant_id,
           a.date_absence,
           e.nom_fr    AS nom,
           e.prenom_fr AS prenom,
           e.massar    AS code_massar,
           c.intitule  AS classe,
           f.intitule  AS filiere,
           el.titre    AS element
    FROM justifications j
    JOIN absences    a  ON a.id  = j.absence_id
    JOIN etudiants   e  ON e.id  = a.etudiant_id
    LEFT JOIN inscriptions i ON i.etudiant_id = e.id
    LEFT JOIN classes      c ON c.id = i.classe_id
    LEFT JOIN niveaux      n ON n.id = c.niveau_id
    LEFT JOIN filieres     f ON f.id = n.filiere_id
    LEFT JOIN elements    el ON el.id = a.element_id
    $where
    ORDER BY j.created_at DESC
    LIMIT $per_page OFFSET $offset
");
$stmt->execute($params);
$justifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

$counts = $pdo->query("
    SELECT etat, COUNT(*) FROM justifications GROUP BY etat
")->fetchAll(PDO::FETCH_KEY_PAIR);

$page_title  = 'Justifications';
$active_menu = 'admin_justif';
require_once __DIR__ . '/../../includes/layout.php';
?>
<style>
.page-header-band{background:#1565C0;margin:-24px -24px 24px -24px;padding:20px 28px;display:flex;align-items:center;gap:12px}
.page-header-band h1{font-size:18px;font-weight:700;color:#fff;display:flex;align-items:center;gap:10px;margin:0}

.stats-row{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-bottom:20px}
.stat-card{background:#fff;border-radius:12px;padding:16px 20px;display:flex;align-items:center;gap:14px;border:1px solid #eee}
.stat-icon{width:44px;height:44px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:18px}
.stat-icon.orange{background:#fff3e0;color:#f57c00}
.stat-icon.green{background:#e8f5e9;color:#2e7d32}
.stat-icon.red{background:#ffebee;color:#c62828}
.stat-card .val{font-size:24px;font-weight:700;color:#1a1a2e}
.stat-card .lbl{font-size:12px;color:#888;margin-top:2px}

.filters-bar{background:#fff;border-radius:12px;padding:16px 20px;display:flex;gap:12px;align-items:center;margin-bottom:20px;border:1px solid #eee;flex-wrap:wrap}
.filters-bar label{font-size:12px;font-weight:600;color:#555;text-transform:uppercase;letter-spacing:.5px}
.search-box{flex:1;min-width:200px;display:flex;align-items:center;border:1.5px solid #e0e0e0;border-radius:8px;overflow:hidden;background:#fafafa}
.search-box input{border:none;outline:none;padding:8px 12px;font-size:13.5px;background:transparent;flex:1}
.search-box i{padding:0 12px;color:#aaa}
select.filter-select{border:1.5px solid #e0e0e0;border-radius:8px;padding:8px 12px;font-size:13.5px;outline:none;background:#fafafa;color:#333;cursor:pointer}

.table-card{background:#fff;border-radius:14px;border:1px solid #eee;overflow:hidden}
.table-header{padding:16px 20px;display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid #f0f0f0}
.table-header h3{font-size:15px;font-weight:700;color:#1a1a2e;display:flex;align-items:center;gap:8px}
table{width:100%;border-collapse:collapse}
thead th{background:#f8f9fc;padding:11px 16px;text-align:left;font-size:11px;font-weight:700;color:#888;text-transform:uppercase;letter-spacing:.5px;border-bottom:1px solid #eee}
tbody tr{border-bottom:1px solid #f5f5f5;transition:background .12s}
tbody tr:hover{background:#E3F2FD}
tbody tr:last-child{border-bottom:none}
td{padding:12px 16px;font-size:13.5px;color:#2d2d2d;vertical-align:middle}

.avatar{width:34px;height:34px;border-radius:50%;background:#dbe4ff;color:#1565C0;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700}
.student-info{display:flex;align-items:center;gap:10px}
.student-name{font-weight:600;font-size:13.5px}
.student-code{font-size:11.5px;color:#999}

.file-link{display:inline-flex;align-items:center;gap:5px;color:#1565C0;text-decoration:none;font-size:13px;font-weight:500;padding:4px 10px;background:#E3F2FD;border-radius:6px;transition:background .15s}
.file-link:hover{background:#BBDEFB}
.actions-cell{display:flex;gap:6px;flex-wrap:wrap}

.modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:999;align-items:center;justify-content:center}
.modal-overlay.open{display:flex}
.modal{background:#fff;border-radius:16px;padding:28px;width:460px;max-width:95vw;box-shadow:0 20px 60px rgba(0,0,0,.15)}
.modal h3{font-size:17px;font-weight:700;margin-bottom:6px;display:flex;align-items:center;gap:8px}
.modal p{font-size:13.5px;color:#555;margin-bottom:16px}
.modal textarea{width:100%;border:1.5px solid #e0e0e0;border-radius:8px;padding:10px 12px;font-size:13.5px;font-family:inherit;resize:vertical;min-height:90px;outline:none;color:#333;margin-bottom:18px}
.modal textarea:focus{border-color:#1565C0}
.modal-btns{display:flex;gap:10px;justify-content:flex-end}

.notif{position:fixed;top:20px;right:20px;padding:12px 20px;border-radius:10px;font-size:13.5px;font-weight:600;color:#fff;z-index:9999;display:flex;align-items:center;gap:8px;animation:slideIn .3s ease;transition:opacity .5s}
.notif.success{background:#2e7d32}
.notif.error{background:#c62828}
@keyframes slideIn{from{transform:translateX(100px);opacity:0}to{transform:translateX(0);opacity:1}}

.pagination{display:flex;gap:6px;justify-content:center;padding:16px;border-top:1px solid #f0f0f0}
.pagination a,.pagination span{padding:6px 12px;border-radius:7px;font-size:13px;border:1px solid #e0e0e0;color:#1565C0;text-decoration:none;transition:all .15s}
.pagination a:hover{background:#E3F2FD}
.pagination .current{background:#1565C0;color:#fff;border-color:#1565C0;font-weight:600}

.empty-state{text-align:center;padding:48px 24px;color:#aaa}
.empty-state i{font-size:48px;margin-bottom:12px;display:block}
</style>

<div class="page-header-band">
    <h1><i class="ti ti-file-check"></i> Justifications d'absence</h1>
</div>

<div class="stats-row">
    <div class="stat-card">
        <div class="stat-icon orange"><i class="ti ti-clock"></i></div>
        <div>
            <div class="val"><?= (int)($counts['en_attente'] ?? 0) ?></div>
            <div class="lbl">En attente</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green"><i class="ti ti-circle-check"></i></div>
        <div>
            <div class="val"><?= (int)($counts['acceptee'] ?? 0) ?></div>
            <div class="lbl">Acceptées</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon red"><i class="ti ti-circle-x"></i></div>
        <div>
            <div class="val"><?= (int)($counts['refusee'] ?? 0) ?></div>
            <div class="lbl">Refusées</div>
        </div>
    </div>
</div>

<form method="GET" class="filters-bar">
    <div class="search-box">
        <i class="ti ti-search"></i>
        <input type="text" name="search"
               placeholder="Nom, prénom, code Massar..."
               value="<?= htmlspecialchars($search) ?>">
    </div>
    <label>Statut :</label>
    <select name="statut" class="filter-select">
        <option value="tous"       <?= $filtre_statut === 'tous'       ? 'selected' : '' ?>>Tous</option>
        <option value="en_attente" <?= $filtre_statut === 'en_attente' ? 'selected' : '' ?>>En attente</option>
        <option value="acceptee"   <?= $filtre_statut === 'acceptee'   ? 'selected' : '' ?>>Acceptées</option>
        <option value="refusee"    <?= $filtre_statut === 'refusee'    ? 'selected' : '' ?>>Refusées</option>
    </select>
    <button type="submit" class="btn btn-primary"><i class="ti ti-filter"></i> Filtrer</button>
    <?php if ($search || $filtre_statut !== 'tous'): ?>
        <a href="justifications.php" class="btn btn-outline"><i class="ti ti-x"></i> Réinitialiser</a>
    <?php endif; ?>
</form>

<div class="table-card">
    <div class="table-header">
        <h3><i class="ti ti-list" style="color:#1565C0"></i> Liste des justifications</h3>
        <span style="font-size:13px;color:#888">
            Page <?= $page ?> / <?= max(1,$total_pages) ?>
            &nbsp;–&nbsp; <?= $total ?> résultat(s)
        </span>
    </div>

    <?php if (count($justifications) === 0): ?>
        <div class="empty-state">
            <i class="ti ti-folder-off"></i>
            <p>Aucune justification trouvée</p>
        </div>
    <?php else: ?>
    <table>
        <thead>
            <tr>
                <th>Étudiant</th>
                <th>Classe</th>
                <th>Date absence</th>
                <th>Matière</th>
                <th>Fichier</th>
                <th>Soumis le</th>
                <th>Statut</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($justifications as $j):
            $initiales  = strtoupper(mb_substr($j['prenom'], 0, 1) . mb_substr($j['nom'], 0, 1));
            $statut_map = [
                'en_attente' => ['badge-warning', 'ti-clock',        'En attente'],
                'acceptee'   => ['badge-success', 'ti-circle-check', 'Acceptée'],
                'refusee'    => ['badge-danger',  'ti-circle-x',     'Refusée'],
            ];
            $s = $statut_map[$j['etat']] ?? $statut_map['en_attente'];
        ?>
        <tr>
            <td>
                <div class="student-info">
                    <div class="avatar"><?= $initiales ?></div>
                    <div>
                        <div class="student-name"><?= htmlspecialchars($j['prenom'] . ' ' . $j['nom']) ?></div>
                        <div class="student-code"><?= htmlspecialchars($j['code_massar']) ?></div>
                    </div>
                </div>
            </td>
            <td><?= htmlspecialchars($j['classe'] ?? '–') ?></td>
            <td><?= date('d/m/Y', strtotime($j['date_absence'])) ?></td>
            <td><?= htmlspecialchars($j['element'] ?? '–') ?></td>
            <td>
                <a class="file-link"
                   href="<?= BASE_URL ?>assets/justifications/<?= urlencode($j['fichier']) ?>"
                   target="_blank">
                    <i class="ti ti-paperclip"></i> Voir fichier
                </a>
            </td>
            <td><?= date('d/m/Y H:i', strtotime($j['created_at'])) ?></td>
            <td>
                <span class="badge <?= $s[0] ?>">
                    <i class="ti <?= $s[1] ?>"></i> <?= $s[2] ?>
                </span>
            </td>
            <td>
                <?php if ($j['etat'] === 'en_attente'): ?>
                <div class="actions-cell">
                    <button class="btn btn-success btn-sm"
                        onclick="openModal('accepter', <?= (int)$j['id'] ?>, '<?= htmlspecialchars($j['prenom'].' '.$j['nom'], ENT_QUOTES) ?>')">
                        <i class="ti ti-check"></i> Accepter
                    </button>
                    <button class="btn btn-danger btn-sm"
                        onclick="openModal('refuser', <?= (int)$j['id'] ?>, '<?= htmlspecialchars($j['prenom'].' '.$j['nom'], ENT_QUOTES) ?>')">
                        <i class="ti ti-x"></i> Refuser
                    </button>
                </div>
                <?php else: ?>
                    <span style="font-size:12px;color:#aaa;font-style:italic">
                        <?php if (!empty($j['commentaire_admin'])): ?>
                            <?= htmlspecialchars(mb_substr($j['commentaire_admin'], 0, 35)) ?>…
                        <?php else: ?>
                            Traité
                        <?php endif; ?>
                    </span>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <?php if ($total_pages > 1): ?>
    <div class="pagination">
        <?php if ($page > 1): ?>
            <a href="?page=<?= $page-1 ?>&statut=<?= urlencode($filtre_statut) ?>&search=<?= urlencode($search) ?>">‹ Préc.</a>
        <?php endif; ?>
        <?php for ($i = max(1,$page-2); $i <= min($total_pages,$page+2); $i++): ?>
            <?php if ($i === $page): ?>
                <span class="current"><?= $i ?></span>
            <?php else: ?>
                <a href="?page=<?= $i ?>&statut=<?= urlencode($filtre_statut) ?>&search=<?= urlencode($search) ?>"><?= $i ?></a>
            <?php endif; ?>
        <?php endfor; ?>
        <?php if ($page < $total_pages): ?>
            <a href="?page=<?= $page+1 ?>&statut=<?= urlencode($filtre_statut) ?>&search=<?= urlencode($search) ?>">Suiv. ›</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    <?php endif; ?>
</div>


<div class="modal-overlay" id="modalOverlay">
    <div class="modal">
        <h3 id="modalTitle"></h3>
        <p  id="modalDesc"></p>
        <form method="POST" action="valider_justification.php">
            <input type="hidden" name="justification_id" id="justification_id">
            <input type="hidden" name="action"           id="modalAction">
            <input type="hidden" name="redirect"
                   value="justifications.php?statut=<?= urlencode($filtre_statut) ?>&search=<?= urlencode($search) ?>&page=<?= $page ?>">
            <label style="font-size:13px;font-weight:600;color:#555;display:block;margin-bottom:6px;">
                Commentaire <span style="font-weight:400;color:#aaa">(optionnel)</span>
            </label>
            <textarea name="commentaire" id="modalComment"
                      placeholder="Ajouter un commentaire pour l'étudiant..."></textarea>
            <div class="modal-btns">
                <button type="button" class="btn btn-outline" onclick="closeModal()">
                    <i class="ti ti-x"></i> Annuler
                </button>
                <button type="submit" class="btn" id="modalSubmitBtn">
                    <i class="ti ti-check"></i> Confirmer
                </button>
            </div>
        </form>
    </div>
</div>

<?php if (isset($_GET['msg'])): ?>
<div class="notif <?= $_GET['msg'] === 'acceptee' ? 'success' : 'error' ?>" id="notif">
    <i class="ti <?= $_GET['msg'] === 'acceptee' ? 'ti-circle-check' : 'ti-circle-x' ?>"></i>
    <?= $_GET['msg'] === 'acceptee' ? 'Justification acceptée avec succès !' : 'Justification refusée.' ?>
</div>
<?php endif; ?>

<script>
function openModal(type, id, nom) {
    const overlay = document.getElementById('modalOverlay');
    const title   = document.getElementById('modalTitle');
    const desc    = document.getElementById('modalDesc');
    const btn     = document.getElementById('modalSubmitBtn');
    const action  = document.getElementById('modalAction');
    const jid     = document.getElementById('justification_id');
    const comment = document.getElementById('modalComment');
    jid.value = id; comment.value = '';
    if (type === 'accepter') {
        action.value     = 'acceptee';
        title.innerHTML  = '<i class="ti ti-circle-check" style="color:#2e7d32"></i> Accepter la justification';
        desc.textContent = `Accepter la justification de ${nom} ? L'absence sera marquée comme justifiée.`;
        btn.className    = 'btn btn-success';
        btn.innerHTML    = '<i class="ti ti-check"></i> Accepter';
    } else {
        action.value     = 'refusee';
        title.innerHTML  = '<i class="ti ti-circle-x" style="color:#c62828"></i> Refuser la justification';
        desc.textContent = `Refuser la justification de ${nom} ?`;
        btn.className    = 'btn btn-danger';
        btn.innerHTML    = '<i class="ti ti-x"></i> Refuser';
    }
    overlay.classList.add('open');
}
function closeModal() { document.getElementById('modalOverlay').classList.remove('open'); }
document.getElementById('modalOverlay').addEventListener('click', function(e) { if (e.target === this) closeModal(); });
const notif = document.getElementById('notif');
if (notif) setTimeout(() => { notif.style.opacity = '0'; }, 3500);
</script>

<?php layout_end(); ?>