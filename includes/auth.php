<?php
require_once __DIR__ . '/../db.php';
global $pdo;

function verifier_remember_cookie() {
    global $pdo;
    if (isset($_COOKIE['remember_token']) && isset($_COOKIE['remember_user'])) {
        $user_id = (int)$_COOKIE['remember_user'];
        $token   = $_COOKIE['remember_token'];

        $s = $pdo->prepare("SELECT * FROM utilisateurs WHERE id = ? AND remember_token = ? AND remember_expire > NOW() AND enabled = 1 LIMIT 1");
        $s->execute([$user_id, $token]);
        $user = $s->fetch();

        if ($user) {
            $_SESSION['utilisateur_id'] = $user['id'];
            $_SESSION['login']          = $user['login'];
            $_SESSION['role']           = $user['role'];
            $_SESSION['etudiant_id']    = $user['etudiant_id']  ?? null;
            $_SESSION['enseignant_id']  = $user['enseignant_id'] ?? null;
        } else {
            setcookie('remember_token', '', time() - 3600, '/');
            setcookie('remember_user',  '', time() - 3600, '/');
        }
    }
}

function demarrer_session() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (!isset($_SESSION['utilisateur_id'])) {
        verifier_remember_cookie();
    }
}

function est_connecte() {
    demarrer_session();
    return isset($_SESSION['utilisateur_id']);
}

function est_admin() {
    demarrer_session();
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function est_enseignant() {
    demarrer_session();
    return isset($_SESSION['role']) && $_SESSION['role'] === 'enseignant';
}

function est_etudiant() {
    demarrer_session();
    return isset($_SESSION['role']) && $_SESSION['role'] === 'etudiant';
}

function require_login() {
    demarrer_session();
    if (!est_connecte()) {
        header('Location: ' . BASE_URL . 'login/index.php');
        exit;
    }
}

function require_role($role) {
    require_login();
    if (!in_array($_SESSION['role'], (array)$role)) {
        $r = $_SESSION['role'] ?? '';
        if ($r === 'etudiant') {
            header('Location: ' . BASE_URL . 'modules/etudiants/profil.php');
        } else {
            header('Location: ' . BASE_URL . 'index.php');
        }
        exit;
    }
}

function connecter_utilisateur($login, $mdp) {
    global $pdo;
    try {
        $s = $pdo->prepare("SELECT * FROM utilisateurs WHERE login = ? AND enabled = 1 LIMIT 1");
        $s->execute([$login]);
        $user = $s->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            return 'Login ou mot de passe incorrect.';
        }

        if (!password_verify($mdp, $user['mot_de_passe'])) {
            return 'Login ou mot de passe incorrect.';
        }

        demarrer_session();
        $_SESSION['utilisateur_id'] = $user['id'];
        $_SESSION['login']          = $user['login'];
        $_SESSION['role']           = $user['role'];
        $_SESSION['etudiant_id']    = $user['etudiant_id']  ?? null;
        $_SESSION['enseignant_id']  = $user['enseignant_id'] ?? null;

        if ($user['role'] === 'etudiant') {
            header('Location: ' . BASE_URL . 'modules/etudiants/profil.php');
        } elseif ($user['role'] === 'enseignant') {
            header('Location: ' . BASE_URL . 'modules/absences/saisie.php');
        } else {
            header('Location: ' . BASE_URL . 'index.php');
        }
        exit;

    } catch (Exception $e) {
        return 'Erreur de connexion à la base de données.';
    }
}

function deconnecter() {
    demarrer_session();
    session_destroy();
    setcookie('remember_token', '', time() - 3600, '/');
    setcookie('remember_user',  '', time() - 3600, '/');
    header('Location: ' . BASE_URL . 'login/index.php');
    exit;
}

function log_action(string $page = '', string $details = ''): void {
    global $pdo;
    demarrer_session();
    if (!isset($_SESSION['utilisateur_id'])) return;
    if ($page === '') {
        $page = $_SERVER['REQUEST_URI'] ?? 'unknown';
    }
    try {
        $pdo->prepare(
            "INSERT INTO action_logs (user_id, page_visited, method, visited_at)
             VALUES (?, ?, ?, NOW())"
        )->execute([
            $_SESSION['utilisateur_id'],
            $page,
            $_SERVER['REQUEST_METHOD'] ?? 'GET',
        ]);
    } catch (Exception $e) {
    }
}

function exiger_role($role) {
    demarrer_session();
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== $role) {
        header('Location: ' . BASE_URL . 'login/index.php');
        exit;
    }
}
?>