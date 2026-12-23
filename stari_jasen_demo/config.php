<?php
declare(strict_types=1);
date_default_timezone_set('Europe/Belgrade');
require_once __DIR__ . '/includes/language.php';
$host='localhost'; $db='stari_jasen_demo'; $user='root'; $pass=''; $charset='utf8mb4';
$dsn="mysql:host=$host;dbname=$db;charset=$charset";
$options=[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false];
try {$pdo=new PDO($dsn,$user,$pass,$options);} catch(PDOException $e) {http_response_code(500); exit(tr('Ne mogu da se povežem sa bazom. Proveri config.php i da li je MySQL pokrenut.'));}
if(session_status()!==PHP_SESSION_ACTIVE) session_name('STARIJASENDEMO');
if(session_status()!==PHP_SESSION_ACTIVE) session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'use_strict_mode' => true]);
require_once __DIR__ . '/includes/accounts.php';

if (!empty($_SESSION['admin_id'])) {
    $staffAccount = $pdo->prepare('SELECT role FROM admins WHERE id = ?');
    $staffAccount->execute([$_SESSION['admin_id']]);
    $staffRole = $staffAccount->fetchColumn();
    if (isset(STAFF_ROLES[$staffRole])) {
        $_SESSION['staff_role'] = $staffRole;
    } else {
        unset($_SESSION['admin_id'], $_SESSION['admin_username'], $_SESSION['staff_role']);
    }
}
