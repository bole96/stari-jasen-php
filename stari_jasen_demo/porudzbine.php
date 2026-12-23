<?php
require __DIR__ . '/config.php';

$waiterEntry = in_array(staffRole(), ['admin', 'waiter'], true) && ($_GET['unos'] ?? '') === '1';
if (!empty($_SESSION['admin_id']) && !$waiterEntry) {
    redirect('admin/index.php');
}
if (!$waiterEntry && empty($_SESSION['guest_id'])) {
    redirect('nalog.php');
}

$guestId = (int)($_SESSION['guest_id'] ?? 0);
$guests = $waiterEntry ? $pdo->query('SELECT id, name, email FROM guest_accounts ORDER BY name')->fetchAll() : [];
if ($waiterEntry && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $guestId = (int)filter_var(postText('guest_id'), FILTER_VALIDATE_INT);
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $token = postText('submission_token');
    $rawQuantities = $_POST['quantity'] ?? [];
    $quantities = [];
    if ($waiterEntry && !in_array($guestId, array_map('intval', array_column($guests, 'id')), true)) {
        $error = tr('Izaberi gosta.');
    } elseif (!preg_match('/^[a-f0-9]{32}$/D', $token) || !is_array($rawQuantities)) {
        $error = tr('Osveži stranicu i pokušaj ponovo.');
    } else {
        foreach ($rawQuantities as $id => $rawQuantity) {
            if ($rawQuantity === '' || $rawQuantity === '0') {
                continue;
            }
            $quantity = is_string($rawQuantity) ? filter_var($rawQuantity, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 20]]) : false;
            if ($quantity === false || !is_int($id) || $id < 1 || $id > 4294967295) {
                $error = tr('Količina po jelu mora biti između 0 i 20.');
                break;
            }
            $quantities[$id] = $quantity;
        }
        if (!$error && !$quantities) {
            $error = tr('Izaberi najmanje jedno jelo.');
        }
    }

    if (!$error) {
        $pdo->beginTransaction();
        try {
            $insertOrder = $pdo->prepare('INSERT INTO restaurant_orders (guest_id, submission_token) VALUES (?, ?)');
            $insertOrder->execute([$guestId, $token]);
            $orderId = $pdo->lastInsertId();

            $placeholders = implode(',', array_fill(0, count($quantities), '?'));
            $select = $pdo->prepare("SELECT id, name, price FROM menu_items WHERE available = 1 AND id IN ($placeholders) ORDER BY id FOR UPDATE");
            $select->execute(array_keys($quantities));
            $selected = $select->fetchAll();
            if (count($selected) !== count($quantities)) {
                $pdo->rollBack();
                $error = tr('Neko od izabranih jela više nije dostupno. Proveri jelovnik.');
            } else {
                $insertItem = $pdo->prepare('INSERT INTO restaurant_order_items (order_id, menu_item_id, item_name, unit_price, quantity) VALUES (?, ?, ?, ?, ?)');
                foreach ($selected as $item) {
                    $insertItem->execute([$orderId, $item['id'], $item['name'], $item['price'], $quantities[$item['id']]]);
                }
                $pdo->commit();
                $_SESSION['flash'] = sprintf(tr('Porudžbina #%s je poslata.'), $orderId);
                redirect($waiterEntry ? 'admin/index.php' : 'porudzbine.php#aktivne');
            }
        } catch (PDOException $exception) {
            $pdo->rollBack();
            if ((int)($exception->errorInfo[1] ?? 0) === 1062) {
                redirect($waiterEntry ? 'admin/index.php' : 'porudzbine.php#aktivne');
            }
            throw $exception;
        }
    }
}

$items = $pdo->query('SELECT id, name, category, price FROM menu_items WHERE available = 1 ORDER BY category, name')->fetchAll();
$stmt = $pdo->prepare('SELECT o.id, o.status, o.created_at, i.item_name, i.quantity, i.unit_price, i.quantity * i.unit_price AS subtotal
    FROM restaurant_orders o JOIN restaurant_order_items i ON i.order_id = o.id
    WHERE o.guest_id = ? ORDER BY o.id DESC, i.menu_item_id');
$history = [];
if (!$waiterEntry) {
    $stmt->execute([$guestId]);
    $history = $stmt->fetchAll(PDO::FETCH_GROUP);
}
$flash = takeFlash();
$pageTitle = tr('Porudžbine | Stari Jasen');
require __DIR__ . '/includes/header.php';
?>
<section class="section-wrap account-section">
  <h1><?= e(tr('Porudžbine')) ?></h1>
  <div class="account-nav">
    <?php if ($waiterEntry): ?>
      <a href="admin/index.php"><?= e(tr('Admin panel')) ?></a>
    <?php else: ?>
    <span><?= e($_SESSION['guest_name']) ?></span>
    <a href="racuni.php"><?= e(tr('Računi i naplata')) ?></a>
    <a href="prigovori.php"><?= e(tr('Prigovori')) ?></a>
    <a href="#aktivne"><?= e(tr('Aktivne porudžbine')) ?></a> <a href="#istorija"><?= e(tr('Istorija porudžbina')) ?></a>
    <form method="post" action="odjava.php"><?= csrfField() ?><button class="small-button"><?= e(tr('Odjavi se')) ?></button></form>
    <?php endif; ?>
  </div>
  <?php if ($error): ?><p class="alert error"><?= e($error) ?></p><?php endif; ?>
  <?php if ($flash): ?><p class="alert success"><?= e($flash) ?></p><?php endif; ?>
  <div class="form-card">
    <h2><?= e(tr('Nova porudžbina')) ?></h2>
    <?php if (!$items): ?><p><?= e(tr('Trenutno nema dostupnih jela.')) ?></p><?php else: ?>
      <p><?= e(tr('Unesi količinu za svako jelo koje želiš da naručiš.')) ?></p>
      <form method="post">
        <?= csrfField() ?>
        <?php if ($waiterEntry): ?>
          <label><?= e(tr('Gost')) ?>
            <select name="guest_id" required>
              <option value=""><?= e(tr('Izaberi gosta.')) ?></option>
              <?php foreach ($guests as $guest): ?>
                <option value="<?= (int)$guest['id'] ?>"><?= e($guest['name'] . ' · ' . $guest['email']) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
        <?php endif; ?>
        <input type="hidden" name="submission_token" value="<?= bin2hex(random_bytes(16)) ?>">
        <div class="table-scroll"><table class="order-table">
          <thead><tr><th><?= e(tr('Jelo')) ?></th><th><?= e(tr('Cena')) ?></th><th><?= e(tr('Količina')) ?></th></tr></thead>
          <tbody>
          <?php foreach ($items as $item): ?>
            <tr><th scope="row"><label for="qty-<?= (int)$item['id'] ?>"><?= e(tr($item['name'])) ?></label><br><small><?= e(tr($item['category'])) ?></small></th>
            <td><?= money($item['price']) ?></td>
            <td><input id="qty-<?= (int)$item['id'] ?>" name="quantity[<?= (int)$item['id'] ?>]" type="number" min="0" max="20" value="0"></td></tr>
          <?php endforeach; ?>
          </tbody>
        </table></div>
        <button class="button button-dark"><?= e(tr('Pošalji porudžbinu')) ?></button>
      </form>
    <?php endif; ?>
  </div>
  <?php if (!$waiterEntry): ?>
  <?php
  $activeOrders = array_filter($history, static fn(array $rows): bool =>
      !in_array($rows[0]['status'], ['completed', 'cancelled'], true));
  $orderSections = [
      ['aktivne', 'Aktivne porudžbine', 'Nema aktivnih porudžbina.', $activeOrders],
      ['istorija', 'Istorija porudžbina', 'Još nema porudžbina u istoriji.', array_diff_key($history, $activeOrders)],
  ];
  ?>
  <?php foreach ($orderSections as [$anchor, $heading, $emptyMessage, $orders]): ?>
    <section class="form-card guest-order-section" id="<?= $anchor ?>" aria-labelledby="<?= $anchor ?>-heading">
      <h2 id="<?= $anchor ?>-heading"><?= e(tr($heading)) ?></h2>
      <?php if (!$orders): ?>
        <p><?= e(tr($emptyMessage)) ?></p>
      <?php else: ?>
        <ul class="guest-orders">
          <?php foreach ($orders as $id => $rows): ?>
            <?php $status = $rows[0]['status']; ?>
            <li class="guest-order">
              <div class="guest-order-heading">
                <strong><?= e(tr('Porudžbina')) ?> #<?= (int)$id ?></strong>
                <span class="order-status order-status-<?= e($status) ?>"><?= e(tr(ORDER_STATUSES[$status])) ?></span>
              </div>
              <time><?= e($rows[0]['created_at']) ?></time>
              <ul><?php foreach ($rows as $row): ?>
                <li><?= (int)$row['quantity'] ?> × <?= e(tr($row['item_name'])) ?> · <?= money($row['subtotal']) ?></li>
              <?php endforeach; ?></ul>
              <strong><?= e(tr('Ukupno')) ?> <?= money(array_sum(array_column($rows, 'subtotal'))) ?></strong>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>
  <?php endforeach; ?>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>

