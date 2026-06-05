<?php

error_reporting(E_ERROR | E_PARSE);
define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'absence');
define('DB_USER', 'root');
define('DB_PASS', '');

define('BASE_URL', 'http://localhost/pppppp/');

define('UPLOAD_DIR', __DIR__ . '/uploads/');

define('SEUIL_ANNULATION', 24);
define('SEUIL_ABSENCES',   3);
define('MAX_TENTATIVES',   5);

function annee_en_cours(): string {
    $mois  = (int)date('m');
    $annee = (int)date('Y');
    return $mois >= 9
        ? $annee . '-' . ($annee + 1)
        : ($annee - 1) . '-' . $annee;
}