<?php
require __DIR__ . '/config.php';

$staff = in_array(staffRole(), ['admin', 'waiter'], true);
$guestId = (int)($_SESSION['guest_id'] ?? 0);
if (!$staff && !$guestId) {
    redirect(empty($_SESSION['admin_id']) ? 'nalog.php' : 'admin/index.php');
}
$methods = ['cash' => 'Gotovina', 'card' => 'Kartica'];
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $id = filter_var(postText('id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $action = postText('action');
    $method = postText('method');
    if (!$staff && $guestId && $id && $action === 'request_payment' && isset($methods[$method])) {
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT i.id FROM restaurant_invoices i JOIN restaurant_orders o ON o.id = i.order_id WHERE i.id = ? AND o.guest_id = ? AND o.status = 'completed' AND i.paid_at IS NULL FOR UPDATE");
            $stmt->execute([$id, $guestId]);
            if (!$stmt->fetchColumn()) {
                $pdo->rollBack();
                http_response_code(403);
                exit;
            }
            $stmt = $pdo->prepare('INSERT IGNORE INTO restaurant_payment_requests (invoice_id, method) VALUES (?, ?)');
            $stmt->execute([$id, $method]);
            $pdo->commit();
            redirect('racuni.php');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }
    if (!$staff) {
        http_response_code(403);
        exit;
    }
    if ($id && $action === 'issue') {
        $stmt = $pdo->prepare("INSERT INTO restaurant_invoices (order_id, total, issued_by)
            SELECT o.id, SUM(i.unit_price * i.quantity), ?
            FROM restaurant_orders o JOIN restaurant_order_items i ON i.order_id = o.id
            WHERE o.id = ? AND o.status = 'completed' GROUP BY o.id
            ON DUPLICATE KEY UPDATE order_id = restaurant_invoices.order_id");
        $stmt->execute([$_SESSION['admin_id'], $id]);
        redirect('racuni.php');
    }
    if ($id && $action === 'pay') {
        $stmt = $pdo->prepare('UPDATE restaurant_invoices i JOIN restaurant_payment_requests r ON r.invoice_id = i.id
            SET i.payment_method = r.method, i.paid_at = CURRENT_TIMESTAMP, i.paid_by = ?
            WHERE i.id = ? AND i.paid_at IS NULL');
        $stmt->execute([$_SESSION['admin_id'], $id]);
        if ($stmt->rowCount() === 1) {
            redirect('racuni.php');
        }
        $error = 'Naplata zahteva prethodni zahtev gosta.';
    } else {
        $error = 'Proveri podatke i pokušaj ponovo.';
    }
}
$query = "SELECT o.id AS order_id, i.id, i.total, i.issued_at, i.paid_at, i.payment_method, r.method AS requested_method, r.requested_at
    FROM restaurant_orders o LEFT JOIN restaurant_invoices i ON i.order_id = o.id
    LEFT JOIN restaurant_payment_requests r ON r.invoice_id = i.id
    WHERE o.status = 'completed'";
if (!$staff) {
    $query .= ' AND o.guest_id = ? AND i.id IS NOT NULL';
}
$stmt = $pdo->prepare($query . ' ORDER BY o.id DESC');
$stmt->execute($staff ? [] : [$guestId]);
$invoices = $stmt->fetchAll();
$orderIds = array_column($invoices, 'order_id');
$linesByOrder = [];
if ($orderIds) {
    $params = implode(',', array_fill(0, count($orderIds), '?'));
    $stmt = $pdo->prepare("SELECT order_id, item_name, quantity, unit_price,
        quantity * unit_price AS subtotal FROM restaurant_order_items
        WHERE order_id IN ($params) ORDER BY menu_item_id");
    $stmt->execute($orderIds);
    $linesByOrder = $stmt->fetchAll(PDO::FETCH_GROUP);
}

$pageTitle = tr('Računi i naplata');
require __DIR__ . '/includes/header.php';
?>
<section class="section-wrap account-section">
  <h1><?= e($pageTitle) ?></h1>
  <nav class="account-nav"><a href="<?= $staff ? 'admin/index.php' : 'porudzbine.php' ?>"><?= e(tr('Porudžbine')) ?></a></nav>
  <?php if ($error): ?><p class="alert error"><?= e(tr($error)) ?></p><?php endif; ?>
  <?php if (!$invoices): ?><p><?= e(tr('Trenutno nema računa za prikaz.')) ?></p><?php endif; ?>
  <?php foreach ($invoices as $invoice): ?>
    <article class="form-card">
      <h2><?= e(tr('Porudžbina')) ?> #<?= (int)$invoice['order_id'] ?></h2>
      <?php if ($invoice['id']): ?>
        <p><?= e(tr('Račun')) ?> #<?= (int)$invoice['id'] ?> · <?= e($invoice['issued_at']) ?></p>
        <ul><?php foreach ($linesByOrder[$invoice['order_id']] ?? [] as $line): ?>
          <li><?= (int)$line['quantity'] ?> × <?= e(tr($line['item_name'])) ?>
            · <?= money($line['unit_price']) ?> · <?= money($line['subtotal']) ?></li>
        <?php endforeach; ?></ul>
        <strong><?= e(tr('Ukupno')) ?> <?= money($invoice['total']) ?></strong>
        <?php if ($invoice['paid_at']): ?>
          <p><?= e(tr('Plaćeno')) ?> · <?= e(tr($methods[$invoice['payment_method']])) ?> · <?= e($invoice['paid_at']) ?></p>
        <?php else: ?>
          <?php if ($invoice['requested_method']): ?>
            <p class="alert success"><?= e(tr('Zahtev za plaćanje poslat')) ?> · <?= e(tr($methods[$invoice['requested_method']])) ?> · <?= e(tr('Čeka potvrdu konobara')) ?></p>
          <?php else: ?>
            <p><?= e(tr($staff ? 'Čeka zahtev gosta za plaćanje' : 'Čeka uplatu')) ?></p>
          <?php endif; ?>
          <?php if ($staff && $invoice['requested_method']): ?>
            <form method="post" class="order-actions">
              <?= csrfField() ?>
              <input type="hidden" name="id" value="<?= (int)$invoice['id'] ?>">
              <button class="small-button" name="action" value="pay"><?= e(tr('Evidentiraj naplatu')) ?></button>
            </form>
          <?php elseif (!$staff && !$invoice['requested_method']): ?>
            <form method="post" class="order-actions">
              <?= csrfField() ?>
              <input type="hidden" name="id" value="<?= (int)$invoice['id'] ?>">
              <label><?= e(tr('Način plaćanja')) ?>
                <select name="method"><?php foreach ($methods as $key => $label): ?>
                  <option value="<?= $key ?>"><?= e(tr($label)) ?></option>
                <?php endforeach; ?></select>
              </label>
              <button class="small-button" name="action" value="request_payment"><?= e(tr('Plati')) ?></button>
            </form>
            <p><?= e(tr('Uplata se izvršava u restoranu. Konobar potvrđuje naplatu.')) ?></p>
          <?php endif; ?>
        <?php endif; ?>
      <?php elseif ($staff): ?>
        <form method="post">
          <?= csrfField() ?>
          <input type="hidden" name="id" value="<?= (int)$invoice['order_id'] ?>">
          <button class="small-button" name="action" value="issue"><?= e(tr('Izdaj račun')) ?></button>
        </form>
      <?php endif; ?>
    </article>
  <?php endforeach; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>

