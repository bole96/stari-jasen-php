<?php
require __DIR__ . '/config.php';
$pageTitle = tr('Rezervacije | Stari Jasen');
$activePage = '';
$success = false;
$error = '';
$name = $email = $phone = $date = $time = $notes = '';
$guests = '2';
$slots = ['12:00','13:00','14:00','15:00','16:00','17:00','18:00','19:00','20:00','21:00','22:00'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $name = trim(postText('name'));
    $email = trim(postText('email'));
    $phone = trim(postText('phone'));
    $date = postText('date');
    $time = postText('time');
    $guests = postText('guests');
    $notes = trim(postText('notes'));
    $day = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    if ($name === '' || mb_strlen($name) > 100 || strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)
        || $phone === '' || strlen($phone) > 30 || mb_strlen($notes) > 1000
        || !$day || $day->format('Y-m-d') !== $date || !in_array($time, $slots, true)) {
        $error = tr('Popunite obavezna polja i unesite ispravnu imejl adresu.');
    } elseif ($date . ' ' . $time <= date('Y-m-d H:i')) {
        $error = tr('Izaberite termin u budućnosti.');
    } elseif (!ctype_digit($guests) || (int)$guests < 1 || (int)$guests > 20) {
        $error = tr('Broj osoba mora biti između 1 i 20.');
    } elseif ($day->format('N') === '1' || seatsRemaining($pdo, $date, $time) < (int)$guests) {
        $error = tr('Termin nije dostupan. Izaberite drugi datum ili vreme.');
    } else {
        $stmt = $pdo->prepare('INSERT INTO reservations
            (name, email, phone, reservation_date, reservation_time, guests, notes) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$name, $email, $phone, $date, $time, (int)$guests, $notes]);
        $_SESSION['reservation_ids'][] = (int)$pdo->lastInsertId();
        $_SESSION['reservation_success'] = true;
        redirect('rezervacije.php');
    }
}
$success = !empty($_SESSION['reservation_success']);
unset($_SESSION['reservation_success']);
$tracked = array_slice($_SESSION['reservation_ids'] ?? [], -20);
$reservations = [];
if ($tracked) {
    $params = implode(',', array_fill(0, count($tracked), '?'));
    $stmt = $pdo->prepare("SELECT id, reservation_date, reservation_time, status FROM reservations WHERE id IN ($params) ORDER BY id DESC");
    $stmt->execute($tracked);
    $reservations = $stmt->fetchAll();
}
$statuses = ['pending' => 'Na čekanju', 'confirmed' => 'Potvrđena', 'cancelled' => 'Otkazana'];
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero reservation-hero"><div class="page-hero-content"><span class="eyebrow light"><?= e(tr('RADUJEMO SE VAŠOJ POSETI')) ?></span><h1><?= e(tr('Rezervišite')) ?> <em><?= e(tr('svoj sto.')) ?></em></h1><p><?= e(tr('Recite nam kada dolazite, a mi ćemo se pobrinuti za toplu dobrodošlicu.')) ?></p></div></section><section class="form-section section-wrap"><div class="form-aside"><span class="eyebrow"><?= e(tr('DOBRO NAM DOŠLI')) ?></span><h2><?= e(tr('Najlepši trenuci')) ?><br><?= e(tr('počinju')) ?> <em><?= e(tr('za stolom.')) ?></em></h2><p><?= e(tr('Bilo da planirate porodični ručak, večeru udvoje ili okupljanje sa prijateljima, biće nam zadovoljstvo da vas ugostimo.')) ?></p><div class="aside-detail"><strong><?= e(tr('Radno vreme')) ?></strong><span><?= e(tr('Uto–Ned · 12:00–23:00')) ?></span></div><div class="aside-detail"><strong><?= e(tr('Telefon')) ?></strong><span>+381 11 123 4567</span></div></div><div class="form-card"><?php if($success): ?><div class="alert success"><?= e(tr('Hvala! Vaš zahtev za rezervaciju je zabeležen. Osoblje restorana treba da potvrdi termin.')) ?></div><?php endif; ?><?php if($error!==''): ?><div class="alert error"><?=htmlspecialchars($error,ENT_QUOTES,'UTF-8')?></div><?php endif; ?><h2><?= e(tr('Detalji rezervacije')) ?></h2><p class="form-subtitle"><?= e(tr('Polja označena zvezdicom su obavezna.')) ?></p><form method="post" action="rezervacije.php"><?= csrfField() ?><label for="name"><?= e(tr('Ime i prezime *')) ?></label><input id="name" name="name" required maxlength="100" autocomplete="name" value="<?=htmlspecialchars($name,ENT_QUOTES,'UTF-8')?>"><div class="form-row"><div><label for="email"><?= e(tr('Imejl *')) ?></label><input id="email" type="email" name="email" required maxlength="150" autocomplete="email" value="<?=htmlspecialchars($email,ENT_QUOTES,'UTF-8')?>"></div><div><label for="phone"><?= e(tr('Telefon *')) ?></label><input id="phone" name="phone" required maxlength="30" autocomplete="tel" value="<?=htmlspecialchars($phone,ENT_QUOTES,'UTF-8')?>"></div></div><div class="form-row"><div><label for="date"><?= e(tr('Datum *')) ?></label><input id="date" type="date" name="date" min="<?=date('Y-m-d')?>" required value="<?=htmlspecialchars($date,ENT_QUOTES,'UTF-8')?>"></div><div><label for="time"><?= e(tr('Vreme *')) ?></label><select id="time" name="time" required><option value=""><?= e(tr('Izaberite vreme')) ?></option><?php foreach($slots as $t): ?><option value="<?=$t?>" <?=$time===$t?'selected':''?>><?=$t?></option><?php endforeach; ?></select></div></div><label for="guests"><?= e(tr('Broj osoba *')) ?></label><select id="guests" name="guests" required><?php for($i=1;$i<=20;$i++): ?><option value="<?=$i?>" <?=(string)$i===$guests?'selected':''?>><?=$i?> <?= siteLanguage() === 'en' ? ($i === 1 ? 'guest' : 'guests') : ($i >= 2 && $i <= 4 ? 'особе' : 'особа') ?></option><?php endfor; ?></select><label for="notes"><?= e(tr('Napomena (opciono)')) ?></label><textarea id="notes" name="notes" rows="3" maxlength="1000" placeholder="<?= e(tr('Posebne želje, povod okupljanja...')) ?>"><?=htmlspecialchars($notes,ENT_QUOTES,'UTF-8')?></textarea><button class="button button-dark full-button" type="submit"><?= e(tr('Pošaljite zahtev')) ?> <span>↗</span></button><p class="privacy-note"><?= e(tr('Slanjem obrasca šaljete zahtev za rezervaciju; termin nije potvrđen dok ga restoran ne potvrdi.')) ?></p></form></div></section><?php if ($reservations): ?>
<section class="section-wrap account-section">
  <h2><?= e(tr('Status rezervacije')) ?></h2>
  <ul class="order-history"><?php foreach ($reservations as $reservation): ?>
    <li>#<?= (int)$reservation['id'] ?> · <?= e($reservation['reservation_date']) ?>
      <?= e(substr($reservation['reservation_time'], 0, 5)) ?> · <?= e(tr($statuses[$reservation['status']])) ?></li>
  <?php endforeach; ?></ul>
</section>
<?php endif; ?>
<?php require __DIR__.'/includes/footer.php'; ?>
