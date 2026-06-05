<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_login();
require_role(['admin', 'enseignant']);
require_once __DIR__ . '/../../db.php';

$is_admin = $_SESSION['role'] === 'admin';
function h($v): string { return htmlspecialchars($v ?? '', ENT_QUOTES); }

$search  = trim($_GET['q']       ?? '');
$filiere = trim($_GET['filiere'] ?? '');
$niveau  = trim($_GET['niveau']  ?? '');
$classe  = trim($_GET['classe']  ?? '');
$page    = max(1, (int)($_GET['page'] ?? 1));
$limit   = 20;
$offset  = ($page - 1) * $limit;
$annee   = annee_en_cours();

$where  = ['e.deleted_at IS NULL'];
$params = [];

if ($search !== '') { $where[] = '(e.nom_fr LIKE :q1 OR e.prenom_fr LIKE :q2 OR e.massar LIKE :q3)'; $params[':q1'] = "%$search%"; $params[':q2'] = "%$search%"; $params[':q3'] = "%$search%"; }
if ($filiere !== '') { $where[] = 'n.filiere_id = :filiere'; $params[':filiere'] = $filiere; }
if ($niveau  !== '') { $where[] = 'c.niveau_id  = :niveau';  $params[':niveau']  = $niveau;  }
if ($classe  !== '') { $where[] = 'i.classe_id  = :classe';  $params[':classe']  = $classe;  }

$whereSQL = implode(' AND ', $where);

if (isset($_GET['export'])) {
    $st = $pdo->prepare(
        "SELECT e.nom_fr, e.prenom_fr, e.massar,
                c.intitule AS classe_nom, n.libelle AS niveau_nom,
                f.intitule AS filiere_nom, i.annee_academique
         FROM etudiants e
         LEFT JOIN inscriptions i ON i.etudiant_id = e.id AND i.annee_academique = :annee
         LEFT JOIN classes      c ON c.id = i.classe_id
         LEFT JOIN niveaux      n ON n.id = c.niveau_id
         LEFT JOIN filieres     f ON f.id = n.filiere_id
         WHERE $whereSQL ORDER BY e.nom_fr, e.prenom_fr"
    );
    foreach ($params as $k => $v) $st->bindValue($k, $v);
    $st->bindValue(':annee', $annee);
    $st->execute();

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="etudiants_' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fprintf($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Nom', 'Prénom', 'Massar', 'Classe', 'Niveau', 'Filière', 'Année'], ';');
    foreach ($st->fetchAll() as $r)
        fputcsv($out, [$r['nom_fr'], $r['prenom_fr'], $r['massar'], $r['classe_nom'], $r['niveau_nom'], $r['filiere_nom'], $r['annee_academique']], ';');
    fclose($out);
    exit;
}

$st = $pdo->prepare(
    "SELECT SQL_CALC_FOUND_ROWS e.*,
            c.intitule AS classe_nom,
            n.libelle  AS niveau_nom,
            f.intitule AS filiere_nom,
            i.annee_academique
     FROM etudiants e
     LEFT JOIN inscriptions i ON i.etudiant_id = e.id AND i.annee_academique = :annee
     LEFT JOIN classes      c ON c.id = i.classe_id
     LEFT JOIN niveaux      n ON n.id = c.niveau_id
     LEFT JOIN filieres     f ON f.id = n.filiere_id
     WHERE $whereSQL
     ORDER BY e.nom_fr, e.prenom_fr
     LIMIT :limit OFFSET :offset"
);
foreach ($params as $k => $v) $st->bindValue($k, $v);
$st->bindValue(':annee',  $annee);
$st->bindValue(':limit',  $limit,  PDO::PARAM_INT);
$st->bindValue(':offset', $offset, PDO::PARAM_INT);
$st->execute();
$etudiants = $st->fetchAll();

$total    = (int)$pdo->query("SELECT FOUND_ROWS()")->fetchColumn();
$nb_pages = max(1, (int)ceil($total / $limit));

$filieres = $pdo->query("SELECT id, intitule AS nom FROM filieres ORDER BY intitule")->fetchAll();
$niveaux  = $pdo->query("SELECT id, libelle  AS nom FROM niveaux  ORDER BY libelle")->fetchAll();
$classes  = $pdo->query("SELECT id, intitule AS nom FROM classes  ORDER BY intitule")->fetchAll();

$pag_qs     = http_build_query(array_filter(['q' => $search, 'filiere' => $filiere, 'niveau' => $niveau, 'classe' => $classe]));
$pag_prefix = $pag_qs ? "?$pag_qs&page=" : "?page=";

$page_title  = 'Liste des étudiants';
$active_menu = 'etud_liste';
require_once __DIR__ . '/../../includes/layout.php';
?>
<style>
.liste-page{max-width:1200px;margin:0 auto;padding:10 24px 24px}
.liste-header-band{background:#1565C0;margin:0px -24px 28px -3px;padding:22px 32px;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;border-radius:14px;}
.liste-header-band h1{font-size:20px;font-weight:700;color:#fff;display:flex;align-items:center;gap:10px;margin:0}
.badge-count{background:rgba(255,255,255,.25);color:#fff;font-size:13px;font-weight:500;padding:3px 12px;border-radius:20px}
.btn-header{background:rgba(255,255,255,.20);color:#fff;border:1.5px solid rgba(255,255,255,.45);padding:8px 18px;border-radius:9px;font-size:13px;font-weight:600;display:inline-flex;align-items:center;gap:7px;text-decoration:none;transition:all .15s;cursor:pointer}
.btn-header:hover{background:rgba(255,255,255,.32);color:#fff}
.filters-bar{background:var(--white);border:1px solid var(--border);border-radius:12px;padding:16px 20px;display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;margin-bottom:20px}
.filter-group{display:flex;flex-direction:column;gap:5px;min-width:160px;flex:1}
.filter-group label{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--text-muted)}
.filter-group select,.filter-group input{padding:8px 10px;border:1px solid var(--border);border-radius:8px;font-size:13px;color:var(--text);background:var(--white);font-family:inherit}
.filter-group select:focus,.filter-group input:focus{outline:none;border-color:#1565C0}
.table-card{background:var(--white);border:1px solid var(--border);border-radius:14px;overflow:hidden}
.table-card-header{padding:14px 20px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:10px;font-size:14px;font-weight:600;color:var(--text)}
.table-card-header i{color:#1565C0}
.etud-table{width:100%;border-collapse:collapse;font-size:13.5px}
.etud-table th{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--text-muted);padding:11px 16px;border-bottom:1px solid var(--border);background:#fafbff;text-align:left}
.etud-table td{padding:12px 16px;border-bottom:1px solid var(--border);vertical-align:middle}
.etud-table tr:last-child td{border-bottom:none}
.etud-table tr:hover td{background:#E3F2FD}
.etud-avatar{width:34px;height:34px;background:#E3F2FD;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;color:#1565C0;flex-shrink:0}
.etud-info{display:flex;align-items:center;gap:10px}
.etud-name{font-weight:600;color:var(--text)}
.etud-massar{font-size:11.5px;color:var(--text-muted);font-family:monospace}
.action-btns{display:flex;gap:6px;justify-content:flex-end}
.btn-icon{width:30px;height:30px;border-radius:7px;display:inline-flex;align-items:center;justify-content:center;font-size:15px;cursor:pointer;border:none;transition:all .15s;text-decoration:none}
.btn-icon-primary{background:#E3F2FD;color:#1565C0}.btn-icon-primary:hover{background:#1565C0;color:#fff}
.btn-icon-warning{background:#fff8e1;color:#b07b00}.btn-icon-warning:hover{background:#f59e0b;color:#fff}
.btn-icon-danger{background:#fce4ec;color:var(--danger)}.btn-icon-danger:hover{background:var(--danger);color:#fff}
.pagination{display:flex;gap:6px;justify-content:center;padding:16px;flex-wrap:wrap}
.page-btn{min-width:34px;height:34px;padding:0 10px;border-radius:8px;border:1px solid var(--border);background:var(--white);color:var(--text-muted);font-size:13px;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;text-decoration:none;transition:all .15s}
.page-btn:hover{border-color:#1565C0;color:#1565C0}
.page-btn.active{background:#1565C0;color:#fff;border-color:#1565C0}
.page-btn.disabled{opacity:.4;pointer-events:none}
.empty-state{text-align:center;padding:48px 20px;color:var(--text-muted)}
.empty-state i{font-size:40px;display:block;margin-bottom:12px;opacity:.35}

@media print {
    /*Cacher tout sauf le tableau */
    .liste-header-band,
    .filters-bar,
    .pagination,
    .action-btns,
    .table-card-header { display: none !important; }

    /*Cacher colonne Actions*/
    .etud-table th:last-child,
    .etud-table td:last-child { display: none !important; }

    /*Mise en page propre*/
    .liste-page { padding: 0 !important; max-width: 100% !important; }
    .table-card { border: none !important; border-radius: 0 !important; box-shadow: none !important; }

    body, * { background: white !important; color: black !important; -webkit-print-color-adjust: exact; }
    .etud-avatar { background: #eee !important; color: #333 !important; border: 1px solid #ccc !important; }
    .etud-table th { background: #f0f0f0 !important; color: #333 !important; }
    .etud-table tr:hover td { background: white !important; }
    .etud-name { color: black !important; }
    .etud-massar { color: #555 !important; }
    .etud-table td, .etud-table th { border-bottom: 1px solid #ddd !important; }

    /*Titre d'impression en haut*/
    .liste-page::before {
        content: "Liste des étudiants — ENSAH";
        display: block;
        font-size: 18px;
        font-weight: bold;
        text-align: center;
        margin-bottom: 16px;
        color: black !important;
    }
}
</style>

<div class="liste-page">

    <div class="liste-header-band">
        <h1>
            <i class="ti ti-users"></i>
            Liste des étudiants
            <span class="badge-count"><?= $total ?> étudiant<?= $total > 1 ? 's' : '' ?></span>
        </h1>
        <div style="display:flex;gap:10px;flex-wrap:wrap">
            <a href="?<?= $pag_qs ?>&export=csv" class="btn-header"><i class="ti ti-file-export"></i> Exporter CSV</a>
            <a href="javascript:window.print()" class="btn-header"><i class="ti ti-printer"></i> Imprimer</a>
            <?php if ($is_admin): ?>
            <a href="<?= $base ?>modules/etudiants/ajouter.php" class="btn-header"><i class="ti ti-user-plus"></i> Ajouter</a>
            <?php endif ?>
        </div>
    </div>

    <form method="get" class="filters-bar">
        <div class="filter-group" style="flex:2;min-width:200px">
            <label>Recherche</label>
            <input type="text" name="q" value="<?= h($search) ?>" placeholder="Nom, prénom ou massar…">
        </div>
        <div class="filter-group">
            <label>Filière</label>
            <select name="filiere">
                <option value="">Toutes</option>
                <?php foreach ($filieres as $f): ?>
                <option value="<?= $f['id'] ?>" <?= $filiere == $f['id'] ? 'selected' : '' ?>><?= h($f['nom']) ?></option>
                <?php endforeach ?>
            </select>
        </div>
        <div class="filter-group">
            <label>Niveau</label>
            <select name="niveau">
                <option value="">Tous</option>
                <?php foreach ($niveaux as $n): ?>
                <option value="<?= $n['id'] ?>" <?= $niveau == $n['id'] ? 'selected' : '' ?>><?= h($n['nom']) ?></option>
                <?php endforeach ?>
            </select>
        </div>
        <div class="filter-group">
            <label>Classe</label>
            <select name="classe">
                <option value="">Toutes</option>
                <?php foreach ($classes as $cl): ?>
                <option value="<?= $cl['id'] ?>" <?= $classe == $cl['id'] ? 'selected' : '' ?>><?= h($cl['nom']) ?></option>
                <?php endforeach ?>
            </select>
        </div>
        <div class="filter-group" style="min-width:auto;flex:0">
            <label>&nbsp;</label>
            <button type="submit" class="btn btn-primary" style="padding:8px 20px;white-space:nowrap">
                <i class="ti ti-search"></i> Filtrer
            </button>
        </div>
        <?php if ($search || $filiere || $niveau || $classe): ?>
        <div class="filter-group" style="min-width:auto;flex:0">
            <label>&nbsp;</label>
            <a href="?" class="btn btn-outline" style="white-space:nowrap"><i class="ti ti-x"></i> Réinitialiser</a>
        </div>
        <?php endif ?>
    </form>

    <div class="table-card">
        <div class="table-card-header">
            <i class="ti ti-table"></i> Étudiants
            <span style="margin-left:auto;font-size:12px;color:var(--text-muted);font-weight:400">
                Page <?= $page ?> / <?= $nb_pages ?>
            </span>
        </div>
        <div style="overflow-x:auto">
            <table class="etud-table">
                <thead>
                    <tr>
                        <th>Étudiant</th><th>Classe</th><th>Niveau</th>
                        <th>Filière</th><th>Année</th>
                        <th style="text-align:right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($etudiants)): ?>
                    <tr><td colspan="6">
                        <div class="empty-state">
                            <i class="ti ti-users-off"></i><p>Aucun étudiant trouvé</p>
                        </div>
                    </td></tr>
                <?php else: foreach ($etudiants as $e): ?>
                    <tr>
                        <td>
                            <div class="etud-info">
                                <div class="etud-avatar">
                                    <?= strtoupper(substr($e['prenom_fr'],0,1) . substr($e['nom_fr'],0,1)) ?>
                                </div>
                                <div>
                                    <div class="etud-name"><?= h($e['prenom_fr'] . ' ' . $e['nom_fr']) ?></div>
                                    <div class="etud-massar"><?= h($e['massar']) ?></div>
                                </div>
                            </div>
                        </td>
                        <td><?= h($e['classe_nom'] ?? '—') ?></td>
                        <td><?= h($e['niveau_nom'] ?? '—') ?></td>
                        <td><?= h($e['filiere_nom'] ?? '—') ?></td>
                        <td style="font-size:12px;color:var(--text-muted)"><?= h($e['annee_academique'] ?? '—') ?></td>
                        <td>
                            <div class="action-btns">
                                <a href="<?= $base ?>modules/absences/fiche_etudiant.php?id=<?= $e['id'] ?>"
                                   class="btn-icon btn-icon-primary" title="Voir fiche absence">
                                    <i class="ti ti-eye"></i>
                                </a>
                                <?php if ($is_admin): ?>
                                <a href="<?= $base ?>modules/etudiants/modifier.php?id=<?= $e['id'] ?>"
                                   class="btn-icon btn-icon-warning" title="Modifier">
                                    <i class="ti ti-edit"></i>
                                </a>
                                <a href="<?= $base ?>modules/etudiants/supprimer.php?id=<?= $e['id'] ?>"
                                   class="btn-icon btn-icon-danger" title="Supprimer"
                                   onclick="return confirm('Supprimer cet étudiant ?')">
                                    <i class="ti ti-trash"></i>
                                </a>
                                <?php endif ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; endif ?>
                </tbody>
            </table>
        </div>

        <?php if ($nb_pages > 1): ?>
        <div class="pagination">
            <a href="<?= $pag_prefix . ($page - 1) ?>" class="page-btn <?= $page <= 1 ? 'disabled' : '' ?>">
                <i class="ti ti-chevron-left"></i>
            </a>
            <?php for ($i = max(1, $page - 2); $i <= min($nb_pages, $page + 2); $i++): ?>
            <a href="<?= $pag_prefix . $i ?>" class="page-btn <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
            <?php endfor ?>
            <a href="<?= $pag_prefix . ($page + 1) ?>" class="page-btn <?= $page >= $nb_pages ? 'disabled' : '' ?>">
                <i class="ti ti-chevron-right"></i>
            </a>
        </div>
        <?php endif ?>
    </div>

</div>

<?php layout_end(); ?>