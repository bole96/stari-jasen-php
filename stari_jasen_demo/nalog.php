<?php
require __DIR__ . '/config.php';

if (!empty($_SESSION['admin_id'])) {
    redirect('admin/index.php');
}
if (!empty($_SESSION['guest_id'])) {
    redirect('porudzbine.php');
}

$register = ($_GET['novi'] ?? '') === '1';
$error = '';
$identifier = '';
$name = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $identifier = trim(postText($register ? 'email' : 'identifier'));
    $password = postText('password');
    $name = trim(postText('name'));
    $validEmail = strlen($identifier) <= 150 && filter_var($identifier, FILTER_VALIDATE_EMAIL);
    $validPassword = $password !== '' && strlen($password) <= 72 && !str_contains($password, "\0");

    if ($register) {
        if (!$validEmail || !$validPassword) {
            $error = tr('Proveri imejl i lozinku.');
        } elseif (mb_strlen($name) < 2 || mb_strlen($name) > 100 || strlen($password) < 8) {
            $error = tr('Unesi ime i lozinku od najmanje 8 znakova.');
        } else {
            $stmt = $pdo->prepare('INSERT INTO guest_accounts (name, email, password_hash) VALUES (?, ?, ?)');
            try {
                $stmt->execute([$name, $identifier, password_hash($password, PASSWORD_DEFAULT)]);
                $_SESSION['flash'] = tr('Nalog je napravljen. Sada se prijavi.');
                redirect('nalog.php');
            } catch (PDOException $exception) {
                if ((int)($exception->errorInfo[1] ?? 0) !== 1062) {
                    throw $exception;
                }
                $error = tr('Nalog sa tim imejlom već postoji.');
            }
        }
    } else {
        $guest = $staff = false;
        if ($identifier !== '' && $validPassword) {
            if ($validEmail) {
                $stmt = $pdo->prepare('SELECT id, name, password_hash FROM guest_accounts WHERE email = ?');
                $stmt->execute([$identifier]);
                $guest = $stmt->fetch();
            }
            if (mb_strlen($identifier) <= 60) {
                $stmt = $pdo->prepare('SELECT id, username, password_hash, role FROM admins WHERE username = ?');
                $stmt->execute([$identifier]);
                $staff = $stmt->fetch();
            }
        }

        $guestMatch = $guest && password_verify($password, $guest['password_hash']);
        $staffMatch = $staff && isset(STAFF_ROLES[$staff['role']]) && password_verify($password, $staff['password_hash']);
        if ($guestMatch && !$staffMatch) {
            startAccountSession();
            $_SESSION['guest_id'] = (int)$guest['id'];
            $_SESSION['guest_name'] = $guest['name'];
            redirect('porudzbine.php');
        }
        if ($staffMatch && !$guestMatch) {
            startAccountSession();
            $_SESSION['admin_id'] = (int)$staff['id'];
            $_SESSION['admin_username'] = $staff['username'];
            $_SESSION['staff_role'] = $staff['role'];
            redirect('admin/index.php');
        }
        $error = tr('Podaci za prijavu nisu ispravni.');
    }
}
$flash = takeFlash();
$activePage = 'login';
$pageTitle = $register ? tr('Registracija gosta | Stari Jasen') : tr('Prijava | Stari Jasen');
require __DIR__ . '/includes/header.php';
?>
<section class="section-wrap account-section account-auth">
  <div class="form-card">
    <h1><?= $register ? tr('Registracija gosta') : tr('Prijava') ?></h1>
    <?php if ($error): ?><p class="alert error"><?= e($error) ?></p><?php endif; ?>
    <?php if ($flash): ?><p class="alert success"><?= e($flash) ?></p><?php endif; ?>
    <form method="post">
      <?= csrfField() ?>
      <?php if ($register): ?>
        <label for="name"><?= e(tr('Ime i prezime')) ?></label>
        <input id="name" name="name" value="<?= e($name) ?>" minlength="2" maxlength="100" autocomplete="name" required>
      <?php endif; ?>
      <?php if ($register): ?>
        <label for="email"><?= e(tr('Imejl')) ?></label>
        <input id="email" type="email" name="email" value="<?= e($identifier) ?>" maxlength="150" autocomplete="email" required>
      <?php else: ?>
        <label for="identifier"><?= e(tr('Imejl ili korisničko ime')) ?></label>
        <input id="identifier" name="identifier" value="<?= e($identifier) ?>" maxlength="150" autocomplete="username" required>
      <?php endif; ?>
      <label for="password"><?= e(tr('Lozinka')) ?><?= $register ? ' ' . tr('(najmanje 8 znakova)') : '' ?></label>
      <input id="password" type="password" name="password" autocomplete="<?= $register ? 'new-password' : 'current-password' ?>" <?= $register ? 'minlength="8"' : '' ?> maxlength="72" required>
      <button class="button button-dark"><?= $register ? tr('Napravi nalog') : tr('Prijavi se') ?></button>
    </form>
    <p><a class="text-link" href="<?= $register ? 'nalog.php' : 'nalog.php?novi=1' ?>"><?= $register ? tr('Već imaš nalog? Prijavi se') : tr('Registruj se') ?></a></p>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>

