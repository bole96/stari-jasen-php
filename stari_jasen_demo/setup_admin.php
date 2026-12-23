<?php
// Pokrenite jednom lokalno. Nakon kreiranja naloga OBAVEZNO obrisati ovaj fajl.
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) { http_response_code(403); exit; }
require __DIR__ . '/config.php';
$count = (int)$pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn();
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $count === 0) {
    requireCsrf();
    $username = trim(postText('username'));
    $password = postText('password');
    if (mb_strlen($username) < 4 || mb_strlen($username) > 60
        || strlen($password) < 12 || strlen($password) > 72 || str_contains($password, "\0")) {
        $message = tr('Unesi korisničko ime od 4 do 60 znakova i lozinku od 12 do 72 bajta.');
    } elseif ((int)$pdo->query("SELECT GET_LOCK('stari_jasen_demo_first_admin', 5)")->fetchColumn() !== 1) {
        $message = tr('Podešavanje je zauzeto. Pokušaj ponovo.');
    } else {
        try {
            $count = (int)$pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn();
            if ($count === 0) {
                $stmt = $pdo->prepare('INSERT INTO admins (username, password_hash) VALUES (?, ?)');
                $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT)]);
                $message = tr('Administrator je napravljen.');
                $count = 1;
            }
        } finally {
            $pdo->query("SELECT RELEASE_LOCK('stari_jasen_demo_first_admin')");
        }
    }
}
?><!doctype html><html lang="<?= siteLanguage() ?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= e(tr('Početno podešavanje administratora')) ?></title><link rel="stylesheet" href="assets/style.css"></head><body class="admin-body"><div class="admin-login"><?= languageLinks() ?><h1><?= e(tr('Početno podešavanje')) ?></h1><?php if($message): ?><div class="alert <?=$count?'success':'error'?>"><?=htmlspecialchars($message,ENT_QUOTES,'UTF-8')?></div><?php endif; ?><?php if($count===0): ?><p><?= e(tr('Kreirajte prvi administratorski nalog. Izaberite lozinku od najmanje 12 znakova.')) ?></p><form method="post"><?=csrfField()?><label for="username"><?= e(tr('Korisničko ime')) ?></label><input id="username" name="username" required minlength="4"><label for="password"><?= e(tr('Lozinka')) ?></label><input id="password" type="password" name="password" required minlength="12"><button class="button button-dark full-button"><?= e(tr('Kreiraj administratora')) ?></button></form><?php else: ?><p><?= e(tr('Administrator već postoji ili je upravo napravljen. Iz bezbednosnih razloga obrišite ovaj fajl.')) ?></p><a href="admin/login.php"><?= e(tr('Prijava administratora →')) ?></a><?php endif; ?></div></body></html>
