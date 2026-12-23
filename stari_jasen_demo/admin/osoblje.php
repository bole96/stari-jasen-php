<?php
require __DIR__ . '/../config.php';
requireStaff(['admin']);

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $username = trim(postText('username'));
    $password = postText('password');
    $role = postText('role');
    if (!in_array($role, ['waiter', 'cook'], true) || !preg_match('/^[a-zA-Z0-9_.-]{4,60}$/D', $username)
        || strlen($password) < 12 || strlen($password) > 72 || str_contains($password, "\0")) {
        $error = 'Proveri korisničko ime i lozinku od najmanje 12 znakova.';
    } else {
        try {
            $stmt = $pdo->prepare('INSERT INTO admins (username, password_hash, role) VALUES (?, ?, ?)');
            $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT), $role]);
            $_SESSION['flash'] = tr('Nalog osoblja je napravljen.');
            redirect('osoblje.php');
        } catch (PDOException $exception) {
            if ((int)($exception->errorInfo[1] ?? 0) !== 1062) {
                throw $exception;
            }
            $error = 'Korisničko ime je zauzeto.';
        }
    }
}
$flash = takeFlash();
$users = $pdo->query('SELECT username, role FROM admins ORDER BY role, username')->fetchAll();
?>
<!doctype html>
<html lang="<?= siteLanguage() ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e(tr('Nalozi osoblja')) ?></title>
  <link rel="stylesheet" href="../assets/style.css">
</head>
<body class="admin-dashboard">
<main class="admin-content">
  <nav class="account-nav"><a href="index.php"><?= e(tr('Admin panel')) ?></a><?= languageLinks() ?></nav>
  <h1><?= e(tr('Nalozi osoblja')) ?></h1>
  <?php if ($error): ?><p class="alert error"><?= e(tr($error)) ?></p><?php endif; ?>
  <?php if ($flash): ?><p class="alert success"><?= e($flash) ?></p><?php endif; ?>
  <form method="post" class="form-card">
    <?= csrfField() ?>
    <label><?= e(tr('Korisničko ime')) ?> <input name="username" required minlength="4" maxlength="60" autocomplete="off"></label>
    <label><?= e(tr('Lozinka')) ?> <input type="password" name="password" required minlength="12" maxlength="72" autocomplete="new-password"></label>
    <label><?= e(tr('Uloga')) ?>
      <select name="role">
        <option value="waiter"><?= e(tr('Konobar')) ?></option>
        <option value="cook"><?= e(tr('Kuvar')) ?></option>
      </select>
    </label>
    <button class="button button-dark"><?= e(tr('Napravi nalog')) ?></button>
  </form>
  <ul><?php foreach ($users as $user): ?>
    <li><?= e($user['username']) ?> · <?= e(tr(STAFF_ROLES[$user['role']])) ?></li>
  <?php endforeach; ?></ul>
</main>
</body>
</html>

