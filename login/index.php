<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login    = trim($_POST['login'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($login === '' || $password === '') {
        $error = 'Veuillez remplir tous les champs.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE login = ? AND enabled = 1 AND locked = 0");
        $stmt->execute([$login]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['mot_de_passe'])) {
            $_SESSION['utilisateur_id'] = $user['id'];
            $_SESSION['role']           = $user['role'];
            $_SESSION['login']          = $user['login'];

            if ($user['role'] === 'admin') {
                header('Location: ' . BASE_URL . 'admin/dashboard.php');
            } elseif ($user['role'] === 'enseignant') {
                $_SESSION['enseignant_id'] = $user['enseignant_id'];
                header('Location: ' . BASE_URL . 'index.php');
            } else {
                $_SESSION['etudiant_id'] = $user['etudiant_id'];
                header('Location: ' . BASE_URL . 'modules/etudiants/profil.php');
            }
            exit;
        } else {
            $error = 'Login ou mot de passe incorrect.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Connexion — ENSAH Gestion des absences</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Segoe UI',sans-serif;background:#e8edf5;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px}
.wrapper{display:flex;width:100%;max-width:820px;min-height:480px;border-radius:20px;overflow:hidden;box-shadow:0 8px 40px rgba(0,0,0,0.15)}
.left{width:340px;min-width:340px;background:#1565C0;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:36px 28px}
.logo-row{display:flex;align-items:center;gap:12px;margin-bottom:28px}
.logo-icon{width:48px;height:48px;background:rgba(255,255,255,0.2);border-radius:12px;display:flex;align-items:center;justify-content:center}
.logo-icon i{color:white;font-size:24px}
.logo-name{font-size:18px;font-weight:700;color:white}
.logo-sub{font-size:12px;color:rgba(255,255,255,0.75)}
.calendar{background:rgba(255,255,255,0.12);border-radius:14px;padding:16px;width:100%;margin-bottom:20px}
.cal-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:12px}
.cal-header span{color:white;font-size:14px;font-weight:700}
.cal-nav{color:rgba(255,255,255,0.6);font-size:16px;cursor:pointer;background:none;border:none;padding:0 4px}
.cal-grid{display:grid;grid-template-columns:repeat(7,1fr);text-align:center;gap:2px}
.cal-day-name{font-size:10px;color:rgba(255,255,255,0.6);padding:2px}
.cal-day-name.we{color:#ff8a80}
.cal-day{font-size:11px;color:white;padding:3px;display:flex;align-items:center;justify-content:center;height:24px}
.cal-day.we{color:#ff8a80}
.cal-day.today span{background:white;color:#1565C0;border-radius:50%;width:20px;height:20px;display:inline-flex;align-items:center;justify-content:center;font-weight:700;font-size:11px}
.cal-day.absent span{background:#F44336;color:white;border-radius:50%;width:20px;height:20px;display:inline-flex;align-items:center;justify-content:center;font-weight:700;font-size:11px}
.cal-legend{display:flex;align-items:center;gap:12px;margin-top:10px;justify-content:center}
.leg-item{display:flex;align-items:center;gap:4px;font-size:10px;color:rgba(255,255,255,0.7)}
.leg-dot{width:10px;height:10px;border-radius:50%;display:inline-block}
.secure-badge{border:1px solid rgba(255,255,255,0.3);border-radius:20px;padding:7px 18px;display:flex;align-items:center;gap:6px;margin-bottom:16px}
.secure-badge i{color:rgba(255,255,255,0.8);font-size:14px}
.secure-badge span{font-size:12px;color:rgba(255,255,255,0.8)}
.left-footer{font-size:12px;color:rgba(255,255,255,0.65);text-align:center;line-height:1.6}
.right{flex:1;background:white;display:flex;flex-direction:column;justify-content:center;padding:44px 40px;position:relative}
.menu-dots{position:absolute;top:20px;right:20px;color:#ccc;font-size:20px;cursor:pointer;letter-spacing:2px}
h1{font-size:28px;font-weight:700;color:#1a1a2e;margin:0 0 4px}
.subtitle{font-size:16px;font-weight:500;color:#555;margin:0 0 24px}
.form-group{margin-bottom:14px}
.form-group label{display:block;font-size:13px;font-weight:600;color:#333;margin-bottom:6px}
.label-row{display:flex;justify-content:space-between;align-items:center;margin-bottom:6px}
.label-row a{font-size:12px;color:#1565C0;text-decoration:none}
.form-group input[type=text],
.form-group input[type=password]{width:100%;border:1.5px solid #e8eaf0;border-radius:10px;padding:12px 14px;font-size:13.5px;outline:none;background:#fafbfc;color:#333;transition:border-color .2s}
.form-group input:focus{border-color:#1565C0;background:white}
.password-wrapper{position:relative;display:flex;align-items:center}
.password-wrapper input[type=password],
.password-wrapper input[type=text]{width:100%;padding:12px 44px 12px 14px;border:1.5px solid #e8eaf0;border-radius:10px;font-size:13.5px;outline:none;background:#fafbfc;color:#333;transition:border-color .2s}
.password-wrapper input:focus{border-color:#1565C0;background:white}
.toggle-pwd{position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:#aaa;padding:0;line-height:1;display:flex;align-items:center;justify-content:center;z-index:2}
.toggle-pwd:hover{color:#1565C0}
.toggle-pwd i{font-size:18px;line-height:1}
input[type=password]::-ms-reveal,
input[type=password]::-ms-clear{display:none}
input::-webkit-credentials-auto-fill-button{visibility:hidden}
input[type=password]::-webkit-textfield-decoration-container{display:none}
.remember{display:flex;align-items:center;gap:8px;margin-bottom:20px}
.remember input{width:16px;height:16px;accent-color:#1565C0;cursor:pointer}
.remember label{font-size:13px;color:#666;cursor:pointer}
.btn-login{width:100%;background:#1565C0;color:white;border:none;border-radius:10px;padding:14px;font-size:14px;font-weight:700;cursor:pointer;margin-bottom:20px;letter-spacing:0.3px;transition:background .2s}
.btn-login:hover{background:#0D47A1}
.error-msg{background:#FFEBEE;border:1px solid #FFCDD2;border-radius:8px;padding:10px 14px;font-size:13px;color:#C62828;margin-bottom:14px;display:flex;align-items:center;gap:8px}
.roles-title{text-align:center;font-size:12px;color:#aaa;margin:0 0 12px}
.roles-grid{display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px;margin-bottom:20px}
.role-btn{border:1.5px solid #eee;border-radius:10px;padding:10px;text-align:center;cursor:pointer;transition:all .15s;background:white}
.role-btn:hover{border-color:#90CAF9;background:#E3F2FD}
.role-btn.active{border-color:#1565C0;background:#E3F2FD}
.role-btn i{font-size:22px;display:block;margin-bottom:4px;color:#aaa}
.role-btn.active i{color:#1565C0}
.role-btn span{font-size:12px;color:#888}
.role-btn.active span{color:#1565C0;font-weight:700}
.right-footer{text-align:center;font-size:11px;color:#ccc;margin:0}
@media(max-width:700px){.wrapper{flex-direction:column}.left{width:100%;min-width:unset}.right{padding:28px 24px}}
</style>
</head>
<body>
<div class="wrapper">
  <div class="left">
    <div class="logo-row">
      <div class="logo-icon"><i class="ti ti-school"></i></div>
      <div>
        <div class="logo-name">ENSAH</div>
        <div class="logo-sub">Al Hoceima</div>
      </div>
    </div>
    <div class="calendar">
      <div class="cal-header">
        <button class="cal-nav">‹</button>
        <span>Juin 2026</span>
        <button class="cal-nav">›</button>
      </div>
      <div class="cal-grid">
        <div class="cal-day-name">Lun</div><div class="cal-day-name">Mar</div><div class="cal-day-name">Mer</div>
        <div class="cal-day-name">Jeu</div><div class="cal-day-name">Ven</div>
        <div class="cal-day-name we">Sam</div><div class="cal-day-name we">Dim</div>
        <div class="cal-day">1</div><div class="cal-day">2</div><div class="cal-day">3</div>
        <div class="cal-day">4</div><div class="cal-day today"><span>5</span></div>
        <div class="cal-day we">6</div><div class="cal-day we">7</div>
        <div class="cal-day">8</div><div class="cal-day">9</div><div class="cal-day">10</div>
        <div class="cal-day">11</div><div class="cal-day">12</div>
        <div class="cal-day absent we"><span>13</span></div><div class="cal-day we">14</div>
        <div class="cal-day">15</div><div class="cal-day">16</div>
        <div class="cal-day absent"><span>17</span></div>
        <div class="cal-day">18</div><div class="cal-day">19</div>
        <div class="cal-day we">20</div><div class="cal-day we">21</div>
        <div class="cal-day">22</div><div class="cal-day">23</div><div class="cal-day">24</div>
        <div class="cal-day">25</div><div class="cal-day">26</div>
        <div class="cal-day we">27</div><div class="cal-day we">28</div>
        <div class="cal-day">29</div><div class="cal-day">30</div>
      </div>
      <div class="cal-legend">
        <div class="leg-item"><span class="leg-dot" style="background:#F44336"></span> Absence</div>
        <div class="leg-item"><span class="leg-dot" style="background:white"></span> Aujourd'hui</div>
      </div>
    </div>
    <div class="secure-badge">
      <i class="ti ti-lock"></i><span>Accès sécurisé</span>
    </div>
    <p class="left-footer">Gestion des absences —<br>ENSAH Al Hoceima</p>
  </div>

  <div class="right">
    <div class="menu-dots">···</div>
    <h1>Bonjour,</h1>
    <p class="subtitle">reconnectez-vous.</p>

    <?php if ($error): ?>
    <div class="error-msg">
      <i class="ti ti-alert-circle"></i> <?= htmlspecialchars($error) ?>
    </div>
    <?php endif; ?>

    <form method="POST" action="">
      <div class="form-group">
        <label>Login</label>
        <input type="text" name="login" placeholder="Nom d'utilisateur..." value="<?= htmlspecialchars($_POST['login'] ?? '') ?>" required>
      </div>
      <div class="form-group">
        <div class="label-row">
          <label>Mot de passe</label>
          <a href="#">Oublié ?</a>
        </div>
        <div class="password-wrapper">
          <input type="password" name="password" id="password" placeholder="Saisir votre mot de passe" required>
          <button type="button" class="toggle-pwd" onclick="togglePassword()" title="Afficher/Masquer">
            <i class="ti ti-eye" id="eye-icon"></i>
          </button>
        </div>
      </div>
      <div class="remember">
        <input type="checkbox" name="remember" id="remember">
        <label for="remember">Se rappeler de moi</label>
      </div>
      <button type="submit" class="btn-login">Se connecter</button>
    </form>

    <p class="roles-title">Accès selon votre rôle</p>
    <div class="roles-grid">
      <div class="role-btn active"><i class="ti ti-shield-check"></i><span>Admin</span></div>
      <div class="role-btn"><i class="ti ti-chalkboard"></i><span>Enseignant</span></div>
      <div class="role-btn"><i class="ti ti-school"></i><span>Étudiant</span></div>
    </div>
    <p class="right-footer">© 2025-2026 ENSAH Al Hoceima — Tous droits réservés</p>
  </div>
</div>

<script>
function togglePassword() {
    const input = document.getElementById('password');
    const icon  = document.getElementById('eye-icon');
    if (input.type === 'password') {
        input.type = 'text';
        icon.className = 'ti ti-eye-off';
    } else {
        input.type = 'password';
        icon.className = 'ti ti-eye';
    }
}

document.querySelectorAll('.role-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        document.querySelectorAll('.role-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
    });
});
</script>
</body>
</html>