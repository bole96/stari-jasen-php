<?php
require __DIR__ . '/../config.php';
require __DIR__ . '/../includes/reservation_status.php';

requireStaff(['admin', 'waiter', 'cook']);
$role = staffRole();

$sections = ['porudzbine' => 'Porudžbine', 'jelovnik' => 'Jelovnik', 'rezervacije' => 'Rezervacije', 'istorija' => 'Istorija'];
if ($role === 'cook') { unset($sections['rezervacije'], $sections['istorija']); }
if ($role === 'waiter') { unset($sections['jelovnik']); }
$section = $_GET['sekcija'] ?? 'porudzbine';
if (!is_string($section) || !isset($sections[$section])) {
    $section = 'porudzbine';
}
$reservationStatuses = ['pending' => 'Na čekanju', 'confirmed' => 'Potvrđena', 'cancelled' => 'Otkazana'];
$inHistory = $section === 'istorija';
$historyType = ($_GET['tip'] ?? '') === 'rezervacije' ? 'rezervacije' : 'porudzbine';
$listType = $inHistory ? $historyType : $section;
$closedOrders = "o.status IN ('completed', 'cancelled')";
$pastReservations = "(status = 'cancelled' OR (status = 'confirmed' AND TIMESTAMP(reservation_date, reservation_time) <= NOW()))";
$message = tr('Izmene su sačuvane.');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $id = filter_var(postText('id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $status = postText('status');

    if ($section === 'porudzbine' && $id && isset(ORDER_STATUSES[$status])) {
        $stmt = $pdo->prepare('SELECT status FROM restaurant_orders WHERE id = ?');
        $stmt->execute([$id]);
        $previous = $stmt->fetchColumn();
        if (!$previous || !in_array($status, orderTransitions($previous, $role), true)) {
            $error = tr('Promena statusa nije dozvoljena.');
        } else {
            $stmt = $pdo->prepare('UPDATE restaurant_orders SET status = ? WHERE id = ? AND status = ?');
            $stmt->execute([$status, $id, $previous]);
            if (!$stmt->rowCount()) $error = tr('Status je u međuvremenu promenjen.');
        }
        if (in_array($status, ['completed', 'cancelled'], true)) {
            $message = tr('Porudžbina je premeštena u istoriju.');
        }
    } elseif ($section === 'rezervacije' && $id && isset($reservationStatuses[$status])) {
        if (!updateReservationStatus($pdo, $id, $status)) {
            $error = tr('Termin nije dostupan ili je rezervacija već obrađena.');
        }
        if ($status === 'cancelled') {
            $message = tr('Rezervacija je premeštena u istoriju.');
        }
    } elseif ($section === 'jelovnik' && $role !== 'waiter') {
        require __DIR__ . '/menu-actions.php';
    } else {
        $error = tr('Proveri podatke i pokušaj ponovo.');
    }
    if (!$error) {
        $_SESSION['flash'] = $message;
        redirect('index.php?sekcija=' . $section);
    }
}

$flash = takeFlash();
?>
<!doctype html>
<html lang="<?= siteLanguage() ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e(tr($sections[$section])) ?> <?= e(tr('| Stari Jasen')) ?></title>
  <link rel="stylesheet" href="../assets/style.css">
</head>
<body class="admin-dashboard">
<header class="admin-top">
  <a class="brand" href="../index.php"><span class="brand-mark">♧</span><span><strong><?= e(tr('STARI JASEN')) ?></strong><small><?= e(tr('ADMINISTRACIJA')) ?></small></span></a>
  <div><?= languageLinks() ?><span><?= e($_SESSION['admin_username']) ?></span>
    <form method="post" action="logout.php"><?= csrfField() ?><button class="small-button"><?= e(tr('Odjavi se')) ?></button></form>
  </div>
</header>
<main class="admin-content">
  <h1><?= e(tr(STAFF_ROLES[$role])) ?></h1>
  <nav class="account-nav">
    <?php if ($role !== 'cook'): ?>
      <a href="../jelovnik.php"><?= e(tr('Jelovnik')) ?></a>
      <a href="../porudzbine.php?unos=1"><?= e(tr('Unesi porudžbinu')) ?></a>
      <a href="../racuni.php"><?= e(tr('Računi i naplata')) ?></a>
      <a href="../prigovori.php"><?= e(tr('Prigovori')) ?></a>
    <?php endif; ?>
    <?php if ($role === 'admin'): ?><a href="osoblje.php"><?= e(tr('Nalozi osoblja')) ?></a><?php endif; ?>
  </nav>
  <nav class="account-nav" aria-label="<?= e(tr('Administracija')) ?>">
    <?php foreach ($sections as $key => $label): ?>
      <a class="button <?= $section === $key ? 'button-dark' : 'button-gold' ?>" href="?sekcija=<?= $key ?>" <?= $section === $key ? 'aria-current="page"' : '' ?>><?= e(tr($label)) ?></a>
    <?php endforeach; ?>
  </nav>
  <?php if ($flash): ?><p class="alert success"><?= e($flash) ?></p><?php endif; ?>
  <?php if ($error): ?><p class="alert error"><?= e($error) ?></p><?php endif; ?>

  <section class="admin-panel">
    <h2><?= e(tr($sections[$section])) ?></h2>
    <?php if ($inHistory): ?>
      <nav class="account-nav" aria-label="<?= e(tr('Istorija')) ?>">
        <?php foreach (['porudzbine' => 'Porudžbine', 'rezervacije' => 'Rezervacije'] as $key => $label): ?>
          <a class="button <?= $historyType === $key ? 'button-dark' : 'button-gold' ?>" href="?sekcija=istorija&amp;tip=<?= $key ?>" <?= $historyType === $key ? 'aria-current="page"' : '' ?>><?= e(tr($label)) ?></a>
        <?php endforeach; ?>
      </nav>
    <?php endif; ?>
    <?php if ($listType === 'porudzbine'): ?>
      <?php
      $orderFilter = $role === 'cook' ? "o.status IN ('confirmed','preparing')"
          : ($inHistory ? $closedOrders : 'NOT (' . $closedOrders . ')');
      $orders = $pdo->query('SELECT o.id, o.status, o.created_at, g.name, g.email, i.item_name, i.quantity, i.unit_price, i.quantity * i.unit_price AS subtotal
          FROM restaurant_orders o JOIN guest_accounts g ON g.id = o.guest_id
          JOIN restaurant_order_items i ON i.order_id = o.id
          WHERE ' . $orderFilter . ' ORDER BY o.id DESC, i.menu_item_id')->fetchAll(PDO::FETCH_GROUP);
      ?>
      <?php if (!$orders): ?><p><?= $inHistory ? tr('Još nema porudžbina u istoriji.') : tr('Nema aktivnih porudžbina.') ?></p><?php endif; ?>
      <?php foreach ($orders as $id => $rows): $order = $rows[0]; ?>
        <article class="menu-editor">
          <h3>#<?= (int)$id ?> · <?= $role !== 'cook' ? e($order['name']) : '' ?></h3>
          <p><?= e($order['created_at']) ?></p>
          <ul><?php foreach ($rows as $row): ?>
              <li><?= (int)$row['quantity'] ?> × <?= e(tr($row['item_name'])) ?> · <?= money($row['subtotal']) ?></li>
          <?php endforeach; ?></ul>
          <p><strong><?= e(tr('Ukupno')) ?> <?= money(array_sum(array_column($rows, 'subtotal'))) ?></strong></p>
          <?php $nextStatuses = orderTransitions($order['status'], $role); ?>
          <p><?= e(tr('Status')) ?> <strong><?= e(tr(ORDER_STATUSES[$order['status']])) ?></strong></p>
          <?php if ($nextStatuses): ?>
          <form method="post" class="order-actions">
            <?= csrfField() ?>
            <input type="hidden" name="id" value="<?= (int)$id ?>">
            <label for="status-<?= (int)$id ?>"><?= e(tr('Status')) ?></label>
            <select id="status-<?= (int)$id ?>" name="status">
              <?php foreach ($nextStatuses as $value): $label = ORDER_STATUSES[$value]; ?>
                <option value="<?= $value ?>" <?= $order['status'] === $value ? 'selected' : '' ?>><?= e(tr($label)) ?></option>
              <?php endforeach; ?>
            </select>
            <button class="small-button"><?= e(tr('Sačuvaj status')) ?></button>
          </form>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
    <?php elseif ($listType === 'rezervacije'): ?>
      <?php
      $reservationFilter = $inHistory ? $pastReservations : 'NOT ' . $pastReservations;
      $reservations = $pdo->query('SELECT * FROM reservations WHERE ' . $reservationFilter . ' ORDER BY reservation_date DESC, reservation_time DESC, id DESC')->fetchAll();
      ?>
      <?php if (!$reservations): ?><p><?= $inHistory ? tr('Još nema rezervacija u istoriji.') : tr('Nema aktivnih rezervacija.') ?></p><?php else: ?>
        <div class="table-scroll"><table>
          <thead><tr><th><?= e(tr('Gost')) ?></th><th><?= e(tr('Kontakt')) ?></th><th><?= e(tr('Termin')) ?></th><th><?= e(tr('Osobe')) ?></th><th><?= e(tr('Napomena')) ?></th><th><?= e(tr('Status')) ?></th></tr></thead>
          <tbody>
            <?php foreach ($reservations as $reservation): ?>
              <tr>
                <td><?= e($reservation['name']) ?></td>
                <td><?= e($reservation['phone']) ?><br><?= e($reservation['email']) ?></td>
                <td><?= e($reservation['reservation_date']) ?><br><?= e(substr($reservation['reservation_time'], 0, 5)) ?></td>
                <td><?= (int)$reservation['guests'] ?></td>
                <td><?= e($reservation['notes'] ?? '') ?></td>
                <td>
                  <?php if ($inHistory): ?>
                  <?= $reservation['status'] === 'confirmed' ? tr('Termin prošao') : e(tr($reservationStatuses[$reservation['status']])) ?>
                  <?php else: ?>
                  <form method="post" class="order-actions">
                    <?= csrfField() ?>
                    <input type="hidden" name="id" value="<?= (int)$reservation['id'] ?>">
                    <select aria-label="<?= e(tr('Status rezervacije')) ?> <?= (int)$reservation['id'] ?>" name="status">
                      <?php foreach (array_diff_key($reservationStatuses, ['pending' => true]) as $value => $label): ?>
                        <option value="<?= $value ?>" <?= $reservation['status'] === $value ? 'selected' : '' ?>><?= e(tr($label)) ?></option>
                      <?php endforeach; ?>
                    </select>
                    <button class="small-button"><?= e(tr('Sačuvaj')) ?></button>
                  </form>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table></div>
      <?php endif; ?>
    <?php else: ?>
      <?php
      $stmt = $pdo->prepare('SELECT p.*, a.username FROM menu_proposals p JOIN admins a ON a.id = p.proposed_by' . ($role === 'cook' ? ' WHERE p.proposed_by = ?' : '') . " ORDER BY CASE WHEN p.status = 'pending' THEN 0 ELSE 1 END, p.id DESC");
      $stmt->execute($role === 'cook' ? [$_SESSION['admin_id']] : []);
      $proposals = $stmt->fetchAll();
      $proposalStatuses = ['pending' => 'Čeka odobrenje', 'approved' => 'Odobreno', 'rejected' => 'Odbijeno'];
      ?>
      <h3><?= e(tr('Predlozi novih jela')) ?></h3>
      <?php if ($role === 'cook'): ?>
        <details class="menu-editor" open>
          <summary><?= e(tr('Predloži novo jelo')) ?></summary>
          <form method="post" class="form-card">
            <?= csrfField() ?>
            <input type="hidden" name="menu_action" value="propose">
            <label><?= e(tr('Naziv')) ?><input name="name" maxlength="120" required></label>
            <label><?= e(tr('Opis')) ?><textarea name="description" maxlength="500"></textarea></label>
            <label><?= e(tr('Kategorija')) ?><select name="category">
              <?php foreach (MENU_CATEGORIES as $category): ?>
                <option value="<?= e($category) ?>"><?= e(tr($category)) ?></option>
              <?php endforeach; ?>
            </select></label>
            <label><?= e(tr('URL slike')) ?><input name="image_url" type="url" maxlength="1000"></label>
            <p><?= e(tr('Administrator određuje cenu i odobrava objavu.')) ?></p>
            <button class="small-button"><?= e(tr('Pošalji predlog')) ?></button>
          </form>
        </details>
      <?php endif; ?>
      <?php if (!$proposals): ?><p><?= e(tr('Nema predloga jela.')) ?></p><?php endif; ?>
      <?php foreach ($proposals as $proposal): ?>
        <article class="menu-editor">
          <h3><?= e(tr($proposal['name'])) ?></h3>
          <p><?= e(tr($proposal['description'] ?? '')) ?> · <?= e(tr($proposal['category'])) ?></p>
          <p><?= e($proposal['username']) ?> · <?= e(tr($proposalStatuses[$proposal['status']])) ?></p>
          <?php if ($proposal['image_url']): ?><p><a href="<?= e($proposal['image_url']) ?>" target="_blank" rel="noopener noreferrer"><?= e(tr('URL slike')) ?></a></p><?php endif; ?>
          <?php if ($role === 'admin' && $proposal['status'] === 'pending'): ?>
            <form method="post" class="order-actions">
              <?= csrfField() ?>
              <input type="hidden" name="id" value="<?= (int)$proposal['id'] ?>">
              <label><?= e(tr('Cena (RSD)')) ?><input name="price" type="number" min="0" max="99999999.99" step="0.01" required></label>
              <button class="small-button" name="menu_action" value="approve"><?= e(tr('Odobri jelo')) ?></button>
              <button class="small-button" name="menu_action" value="reject" formnovalidate><?= e(tr('Odbij predlog')) ?></button>
            </form>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
      <h3><?= e(tr('Postojeća jela')) ?></h3>
      <?php if ($role === 'cook'): ?>
        <?php foreach ($pdo->query('SELECT * FROM menu_items ORDER BY category, name') as $item): ?>
          <article class="menu-editor">
            <h3><?= e(tr($item['name'])) ?> · <?= money($item['price']) ?></h3>
            <form method="post" class="order-actions">
              <?= csrfField() ?>
              <input type="hidden" name="menu_action" value="availability">
              <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
              <label><?= e(tr('Dostupnost')) ?><select name="available">
                <option value="1" <?= $item['available'] ? 'selected' : '' ?>><?= e(tr('Dostupno u jelovniku')) ?></option>
                <option value="0" <?= !$item['available'] ? 'selected' : '' ?>><?= e(tr('Sakrij iz jelovnika')) ?></option>
              </select></label>
              <button class="small-button"><?= e(tr('Sačuvaj')) ?></button>
            </form>
          </article>
        <?php endforeach; ?>
      <?php else: ?>
      <?php
      $menu = $pdo->query('SELECT * FROM menu_items ORDER BY category, name')->fetchAll();
      array_unshift($menu, ['id' => '', 'name' => '', 'description' => '', 'price' => '', 'category' => MENU_CATEGORIES[0], 'image_url' => '', 'available' => 1]);
      ?>
      <?php foreach ($menu as $item): ?>
        <details class="menu-editor">
          <summary><?= $item['id'] ? e(tr($item['name'])) . ' · ' . money($item['price']) . ' · ' . ($item['available'] ? tr('Dostupno') : tr('Sakriveno')) : tr('Dodaj novo jelo') ?></summary>
          <form method="post" class="form-card">
            <?= csrfField() ?>
            <input type="hidden" name="menu_action" value="save">
            <input type="hidden" name="id" value="<?= e((string)$item['id']) ?>">
            <label><?= e(tr('Naziv')) ?> <input name="name" value="<?= e($item['name']) ?>" maxlength="120" required></label>
            <label><?= e(tr('Opis')) ?> <textarea name="description" maxlength="500"><?= e($item['description'] ?? '') ?></textarea></label>
            <label><?= e(tr('Kategorija')) ?>
              <select name="category">
                <?php foreach (MENU_CATEGORIES as $category): ?>
                  <option value="<?= e($category) ?>" <?= $item['category'] === $category ? 'selected' : '' ?>><?= e(tr($category)) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
            <label><?= e(tr('Cena (RSD)')) ?> <input name="price" type="number" min="0" max="99999999.99" step="0.01" value="<?= e((string)$item['price']) ?>" required></label>
            <label><?= e(tr('URL slike')) ?> <input name="image_url" type="url" maxlength="1000" value="<?= e($item['image_url'] ?? '') ?>"></label>
            <label><?= e(tr('Dostupnost')) ?>
              <select name="available">
                <option value="1" <?= $item['available'] ? 'selected' : '' ?>><?= e(tr('Dostupno u jelovniku')) ?></option>
                <option value="0" <?= !$item['available'] ? 'selected' : '' ?>><?= e(tr('Sakrij iz jelovnika')) ?></option>
              </select>
            </label>
            <button class="small-button"><?= e(tr('Sačuvaj jelo')) ?></button>
          </form>
        </details>
      <?php endforeach; ?>
      <?php endif; ?>
    <?php endif; ?>
  </section>
</main>
</body>
</html>
