<?php
require __DIR__ . '/config.php';

$staff = in_array(staffRole(), ['admin', 'waiter'], true);
$guestId = (int)($_SESSION['guest_id'] ?? 0);
if (!$staff && !$guestId) {
    redirect(empty($_SESSION['admin_id']) ? 'nalog.php' : 'admin/index.php');
}
$error = '';
$text = '';
$id = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $text = trim(postText('message'));
    $id = filter_var(postText('id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($text === '' || mb_strlen($text) > 1500 || ($staff && !$id)) {
        $error = 'Unesi tekst do 1500 znakova.';
    } else {
        if ($staff) {
            $stmt = $pdo->prepare('UPDATE restaurant_complaints
                SET response = ?, answered_at = CURRENT_TIMESTAMP, answered_by = ? WHERE id = ? AND answered_at IS NULL');
            $stmt->execute([$text, $_SESSION['admin_id'], $id]);
        } else {
            $stmt = $pdo->prepare('INSERT INTO restaurant_complaints (guest_id, description) VALUES (?, ?)');
            $stmt->execute([$guestId, $text]);
        }
        redirect('prigovori.php');
    }
}
$stmt = $pdo->prepare('SELECT c.*, g.name FROM restaurant_complaints c JOIN guest_accounts g ON g.id = c.guest_id'
    . ($staff ? '' : ' WHERE c.guest_id = ?') . ' ORDER BY c.answered_at IS NOT NULL, c.id DESC');
$stmt->execute($staff ? [] : [$guestId]);
$complaints = $stmt->fetchAll();

$pageTitle = tr('Prigovori');
require __DIR__ . '/includes/header.php';
?>
<section class="section-wrap account-section">
  <h1><?= e($pageTitle) ?></h1>
  <nav class="account-nav"><a href="<?= $staff ? 'admin/index.php' : 'porudzbine.php' ?>"><?= e(tr('Porudžbine')) ?></a></nav>
  <?php if ($error): ?><p class="alert error"><?= e(tr($error)) ?></p><?php endif; ?>
  <?php if (!$staff): ?>
    <form method="post" class="form-card">
      <?= csrfField() ?>
      <label><?= e(tr('Opis prigovora')) ?><textarea name="message" maxlength="1500" required><?= e($text) ?></textarea></label>
      <button class="button button-dark"><?= e(tr('Podnesi prigovor')) ?></button>
    </form>
  <?php endif; ?>
  <?php if (!$complaints): ?><p><?= e(tr('Trenutno nema prigovora.')) ?></p><?php endif; ?>
  <?php foreach ($complaints as $complaint): ?>
    <article class="form-card">
      <h2><?= e(tr('Prigovor')) ?> #<?= (int)$complaint['id'] ?></h2>
      <p><?= e($complaint['created_at']) ?><?php if ($staff): ?> · <?= e($complaint['name']) ?><?php endif; ?></p>
      <p><?= nl2br(e($complaint['description'])) ?></p>
      <?php if ($complaint['answered_at']): ?>
        <h3><?= e(tr('Odgovor restorana')) ?></h3><p><?= nl2br(e($complaint['response'])) ?></p>
      <?php else: ?>
        <p><?= e(tr('U obradi')) ?></p>
        <?php if ($staff): ?>
          <form method="post">
            <?= csrfField() ?>
            <input type="hidden" name="id" value="<?= (int)$complaint['id'] ?>">
            <label><?= e(tr('Odgovor restorana')) ?><textarea name="message" maxlength="1500" required><?= $id === (int)$complaint['id'] ? e($text) : '' ?></textarea></label>
            <button class="small-button"><?= e(tr('Pošalji odgovor')) ?></button>
          </form>
        <?php endif; ?>
      <?php endif; ?>
    </article>
  <?php endforeach; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>

