<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_login();
require_role('admin');
require_once __DIR__ . '/../../db.php';

$personne      = null;
$personne_type = null;
$search_val    = trim($_GET['search'] ?? $_POST['search_val'] ?? '');
$search_type   = $_GET['type'] ?? $_POST['search_type'] ?? 'etudiant';
$search_error  = '';

if ($search_val) {
    if ($search_type === 'etudiant') {
        $stmt = $pdo->prepare("SELECT * FROM etudiants WHERE massar = ?");
        $stmt->execute([$search_val]);
        $personne = $stmt->fetch();
        $personne_type = 'etudiant';
        if (!$personne) $search_error = "Aucun étudiant trouvé avec le code Massar « $search_val ».";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM enseignants WHERE cin = ?");
        $stmt->execute([$search_val]);
        $personne = $stmt->fetch();
        $personne_type = 'enseignant';
        if (!$personne) $search_error = "Aucun enseignant trouvé avec le CIN « $search_val ».";
    }
}

function generer_login(PDO $pdo, string $prenom, string $nom): string {
    $base = strtolower(preg_replace('/[^a-z0-9]/i', '',
        iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $prenom . $nom)));
    $stmt = $pdo->prepare("SELECT login FROM utilisateurs WHERE login LIKE ?");
    $stmt->execute([$base . '%']);
    $existants = $stmt->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array($base, $existants)) return $base;
    $i = 1;
    while (in_array($base . $i, $existants)) $i++;
    return $base . $i;
}

function generer_mdp(int $len = 10): string {
    $chars = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789!@#$%';
    $mdp = '';
    for ($i = 0; $i < $len; $i++) $mdp .= $chars[random_int(0, strlen($chars) - 1)];
    return $mdp;
}

$compte_cree  = false;
$login_genere = '';
$mdp_genere   = '';
$erreurs      = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['creer_compte'])) {
    $pid   = (int)($_POST['personne_id']   ?? 0);
    $ptype = $_POST['personne_type'] ?? '';
    $role  = $_POST['role'] ?? '';

    if (!$pid || !$ptype) $erreurs[] = "Personne introuvable.";
    if (!in_array($role, ['enseignant', 'etudiant'])) $erreurs[] = "Rôle invalide.";

    if (!$erreurs) {
        $stmt = $ptype === 'etudiant'
            ? $pdo->prepare("SELECT * FROM etudiants WHERE id = ?")
            : $pdo->prepare("SELECT * FROM enseignants WHERE id = ?");
        $stmt->execute([$pid]);
        $p = $stmt->fetch();

        if (!$p) {
            $erreurs[] = "Personne introuvable en base.";
        } else {
            $ck = $ptype === 'etudiant'
                ? $pdo->prepare("SELECT id FROM utilisateurs WHERE etudiant_id = ?")
                : $pdo->prepare("SELECT id FROM utilisateurs WHERE enseignant_id = ?");
            $ck->execute([$pid]);
            if ($ck->fetch()) {
                $erreurs[] = "Un compte existe déjà pour cette personne.";
            } else {
                $login_genere = generer_login($pdo, $p['prenom_fr'], $p['nom_fr']);
                $mdp_genere   = generer_mdp();
                $hash         = password_hash($mdp_genere, PASSWORD_BCRYPT);
                $pdo->prepare("INSERT INTO utilisateurs (login, mot_de_passe, role, enabled, created_at, etudiant_id, enseignant_id) VALUES (?, ?, ?, 1, NOW(), ?, ?)")
                    ->execute([$login_genere, $hash, $role,
                        $ptype === 'etudiant'   ? $pid : null,
                        $ptype === 'enseignant' ? $pid : null]);
                log_action('compte_cree', "Compte créé : $login_genere ($role)");
                $compte_cree = true;
            }
        }
    }
}

$page_title  = 'Nouveau compte';
$active_menu = 'admin_comptes';
require_once __DIR__ . '/../../includes/layout.php';
?>
<style>
.create-header{background:#1565C0;border-radius:14px;padding:24px 28px;display:flex;align-items:center;justify-content:space-between;margin-bottom:24px;color:#fff}
.create-header h1{font-size:20px;font-weight:700;color:#fff;display:flex;align-items:center;gap:10px;margin:0}
.create-header p{font-size:13px;color:rgba(255,255,255,.8);margin-top:4px}
.btn-retour{display:inline-flex;align-items:center;gap:6px;padding:7px 14px;border-radius:8px;font-size:13px;font-weight:500;background:rgba(255,255,255,.18);color:#fff;border:1px solid rgba(255,255,255,.3);text-decoration:none;transition:all .15s}
.btn-retour:hover{background:rgba(255,255,255,.28)}

.section-label{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.6px;color:#1565C0;margin-bottom:14px;padding-bottom:8px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:6px}

.search-row{display:flex;gap:10px;align-items:flex-end}
.search-row .fg{flex:1}
.fg label{display:block;font-size:12px;font-weight:600;color:var(--text);margin-bottom:5px}
.fg input,.fg select{width:100%;padding:9px 12px;border:1.5px solid var(--border);border-radius:8px;font-size:13.5px;color:var(--text);background:#fafbff;outline:none;font-family:inherit;transition:border-color .15s}
.fg input:focus,.fg select:focus{border-color:#1565C0;box-shadow:0 0 0 3px rgba(21,101,192,.12)}
.btn-search{background:#1565C0;color:#fff;border:none;padding:9px 20px;border-radius:8px;font-size:13px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:6px;font-family:inherit;white-space:nowrap}
.btn-search:hover{background:#0D47A1}

.personne-card{background:#E3F2FD;border:1.5px solid #1565C0;border-radius:12px;padding:16px 20px;display:flex;align-items:center;gap:16px;margin-top:16px}
.personne-avatar{width:50px;height:50px;border-radius:50%;background:#1565C0;color:#fff;font-size:18px;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.personne-info strong{display:block;font-size:15px;font-weight:700;color:var(--text)}
.personne-info span{font-size:13px;color:var(--text-muted)}

.role-cards{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:12px}
.role-card input[type="radio"]{display:none}
.role-card label{display:flex;align-items:center;gap:10px;padding:14px 16px;border-radius:10px;border:1.5px solid var(--border);cursor:pointer;transition:all .15s;font-size:13.5px;font-weight:500;color:var(--text-muted);background:#fafbff}
.role-card label i{font-size:20px}
.role-card input:checked + label{border-color:#1565C0;background:#E3F2FD;color:#1565C0}
.role-card label:hover{border-color:#1565C0;color:#1565C0}

.btn-creer{background:#1565C0;color:#fff;border:none;padding:11px 28px;border-radius:8px;font-size:14px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:8px;font-family:inherit;width:100%;justify-content:center;margin-top:8px}
.btn-creer:hover{background:#0D47A1}

.success-box{background:#e8f7f2;border:1.5px solid #1d9e75;border-radius:14px;padding:28px;text-align:center}
.success-box i{font-size:48px;color:#1d9e75;display:block;margin-bottom:12px}
.success-box h3{font-size:18px;font-weight:700;color:#1a1f36;margin-bottom:8px}
.cred-box{background:#fff;border:1px solid #e8eaf0;border-radius:10px;padding:16px 20px;display:inline-flex;flex-direction:column;gap:10px;min-width:280px;margin:16px auto;text-align:left}
.cred-row{display:flex;align-items:center;justify-content:space-between;gap:16px}
.cred-label{font-size:12px;color:var(--text-muted);font-weight:600;text-transform:uppercase;letter-spacing:.4px}
.cred-val{font-size:15px;font-weight:700;color:#1a1f36;font-family:monospace;background:#f5f6fa;padding:4px 12px;border-radius:6px}
.copy-btn{background:none;border:1px solid #e8eaf0;border-radius:6px;padding:3px 8px;font-size:11px;cursor:pointer;color:#1565C0;font-family:inherit}
.copy-btn:hover{background:#E3F2FD}

.alert-err{background:#fce4ec;color:#7f1d1d;border-left:3px solid #dc3545;padding:12px 16px;border-radius:8px;font-size:13px;margin-bottom:16px}
.alert-err ul{margin:6px 0 0 16px}
.msg-err{background:#fff5f5;border:1px solid #fca5a5;border-radius:8px;padding:10px 14px;font-size:13px;color:#dc3545;display:flex;align-items:center;gap:7px;margin-top:12px}
</style>

<div class="create-header">
    <div>
        <h1><i class="ti ti-user-plus"></i> Nouveau compte</h1>
        <p>Recherchez une personne puis créez son compte d'accès</p>
    </div>
    <a href="<?= $base ?>admin/comptes/index.php" class="btn-retour">
        <i class="ti ti-arrow-left"></i> Retour
    </a>
</div>

<?php if ($erreurs): ?>
<div class="alert-err">
    <strong><i class="ti ti-alert-circle"></i> Erreur(s) :</strong>
    <ul><?php foreach ($erreurs as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
</div>
<?php endif; ?>

<?php if ($compte_cree): ?>
<div class="success-box">
    <i class="ti ti-circle-check"></i>
    <h3>Compte créé avec succès !</h3>
    <p style="color:var(--text-muted);font-size:13px">Communiquez ces identifiants à l'utilisateur — le mot de passe ne sera plus affiché.</p>
    <div class="cred-box">
        <div class="cred-row">
            <span class="cred-label">Login</span>
            <div style="display:flex;align-items:center;gap:8px">
                <span class="cred-val" id="cred-login"><?= htmlspecialchars($login_genere) ?></span>
                <button class="copy-btn" onclick="copier('cred-login')"><i class="ti ti-copy"></i></button>
            </div>
        </div>
        <div class="cred-row">
            <span class="cred-label">Mot de passe</span>
            <div style="display:flex;align-items:center;gap:8px">
                <span class="cred-val" id="cred-mdp"><?= htmlspecialchars($mdp_genere) ?></span>
                <button class="copy-btn" onclick="copier('cred-mdp')"><i class="ti ti-copy"></i></button>
            </div>
        </div>
    </div>
    <div style="display:flex;gap:10px;justify-content:center;margin-top:8px">
        <a href="<?= $base ?>admin/comptes/index.php" class="btn-search" style="width:auto">
            <i class="ti ti-list"></i> Voir tous les comptes
        </a>
        <a href="<?= $base ?>admin/comptes/create.php" class="btn-search" style="background:#1d9e75;width:auto">
            <i class="ti ti-plus"></i> Créer un autre compte
        </a>
    </div>
</div>

<?php else: ?>
<div class="card">
    <div class="section-label"><i class="ti ti-search"></i> Étape 1 — Rechercher la personne</div>
    <form method="GET" action="">
        <div class="search-row">
            <div class="fg">
                <label>Type de personne</label>
                <select name="type" id="search-type" onchange="updatePlaceholder()">
                    <option value="etudiant"   <?= $search_type==='etudiant'   ?'selected':'' ?>>Étudiant</option>
                    <option value="enseignant" <?= $search_type==='enseignant' ?'selected':'' ?>>Enseignant</option>
                </select>
            </div>
            <div class="fg">
                <label id="search-label">Code Massar</label>
                <input type="text" name="search" id="search-input"
                       value="<?= htmlspecialchars($search_val) ?>"
                       placeholder="Ex: M120012345" required>
            </div>
            <button type="submit" class="btn-search">
                <i class="ti ti-search"></i> Rechercher
            </button>
        </div>
    </form>

    <?php if ($search_error): ?>
    <div class="msg-err"><i class="ti ti-alert-circle"></i> <?= htmlspecialchars($search_error) ?></div>
    <?php endif; ?>

    <?php if ($personne): ?>
    <div class="personne-card">
        <div class="personne-avatar"><?= strtoupper(substr($personne['prenom_fr'],0,1)) ?></div>
        <div class="personne-info">
            <strong><?= htmlspecialchars($personne['prenom_fr'].' '.$personne['nom_fr']) ?></strong>
            <span>
                <?php if ($personne_type === 'etudiant'): ?>
                    Étudiant · Massar : <?= htmlspecialchars($personne['massar']) ?>
                <?php else: ?>
                    Enseignant · CIN : <?= htmlspecialchars($personne['cin']) ?>
                <?php endif; ?>
            </span>
        </div>
        <div style="margin-left:auto">
            <span style="background:#dcfce7;color:#16a34a;padding:4px 12px;border-radius:20px;font-size:12px;font-weight:600">
                <i class="ti ti-circle-check"></i> Trouvé
            </span>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php if ($personne): ?>
<div class="card">
    <div class="section-label"><i class="ti ti-user-plus"></i> Étape 2 — Créer le compte</div>
    <div style="background:#f8f9fc;border-radius:10px;padding:14px 16px;margin-bottom:16px;font-size:13px">
        <strong>Login généré automatiquement :</strong>
        <span style="font-family:monospace;background:#E3F2FD;color:#1565C0;padding:3px 10px;border-radius:6px;margin-left:8px;font-weight:700">
            <?= htmlspecialchars(generer_login($pdo, $personne['prenom_fr'], $personne['nom_fr'])) ?>
        </span>
    </div>
    <div style="background:#f8f9fc;border-radius:10px;padding:14px 16px;margin-bottom:20px;font-size:13px">
        <strong>Mot de passe :</strong>
        <span style="font-family:monospace;background:#fff8e6;color:#b45309;padding:3px 10px;border-radius:6px;margin-left:8px;font-weight:700">
            généré aléatoirement
        </span>
    </div>
    <div class="section-label"><i class="ti ti-shield"></i> Choisir le rôle</div>
    <form method="POST">
        <input type="hidden" name="personne_id"   value="<?= $personne['id'] ?>">
        <input type="hidden" name="personne_type" value="<?= $personne_type ?>">
        <input type="hidden" name="search_val"    value="<?= htmlspecialchars($search_val) ?>">
        <input type="hidden" name="search_type"   value="<?= $search_type ?>">
        <div class="role-cards">
            <div class="role-card">
                <input type="radio" name="role" id="role-enseignant" value="enseignant"
                       <?= $personne_type==='enseignant'?'checked':'' ?>>
                <label for="role-enseignant">
                    <i class="ti ti-school"></i>
                    <div><strong>Enseignant</strong><div style="font-size:12px;font-weight:400">Saisie absences, permissions</div></div>
                </label>
            </div>
            <div class="role-card">
                <input type="radio" name="role" id="role-etudiant" value="etudiant"
                       <?= $personne_type==='etudiant'?'checked':'' ?>>
                <label for="role-etudiant">
                    <i class="ti ti-user-graduate"></i>
                    <div><strong>Étudiant</strong><div style="font-size:12px;font-weight:400">Justifications, réclamations</div></div>
                </label>
            </div>
        </div>
        <button type="submit" name="creer_compte" class="btn-creer" style="margin-top:20px">
            <i class="ti ti-user-check"></i> Créer le compte
        </button>
    </form>
</div>
<?php endif; ?>
<?php endif; ?>

<script>
function updatePlaceholder() {
    const t = document.getElementById('search-type').value;
    document.getElementById('search-label').textContent = t === 'etudiant' ? 'Code Massar' : 'CIN';
    document.getElementById('search-input').placeholder  = t === 'etudiant' ? 'Ex: M120012345' : 'Ex: AB123456';
}
updatePlaceholder();
function copier(id) {
    const val = document.getElementById(id).textContent;
    navigator.clipboard.writeText(val).then(() => {
        const btn = event.target.closest('button');
        btn.textContent = '✓';
        setTimeout(() => btn.innerHTML = '<i class="ti ti-copy"></i>', 1500);
    });
}
</script>
<?php layout_end(); ?>