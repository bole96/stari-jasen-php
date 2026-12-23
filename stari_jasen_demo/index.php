<?php
require __DIR__ . '/config.php';
$pageTitle = tr('Stari Jasen | Tradicionalna srpska kuhinja');
$activePage = 'home';

$featuredNames = ['Jasenova plata', 'Domaća juneća supa', 'Domaća pita sa jabukama'];
$stmt = $pdo->prepare(
    'SELECT name, description, category, image_url
     FROM menu_items
     WHERE available = 1 AND name IN (?, ?, ?)
     ORDER BY id DESC'
);
$stmt->execute($featuredNames);
$featured = array_column($stmt->fetchAll(), null, 'name');
require __DIR__ . '/includes/header.php';
?>
<section class="hero menu-hero"><div class="hero-overlay"></div><div class="hero-content"><span class="eyebrow light"><?= e(tr('DOBRO DOŠLI U STARI JASEN')) ?></span><h1><?= e(tr('Ukus tradicije,')) ?><br><em><?= e(tr('toplina doma.')) ?></em></h1><p><?= e(tr('Okupite drage ljude oko trpeze na kojoj se čuvaju ukusi i običaji naše kuhinje.')) ?></p><div class="hero-actions"><a class="button button-gold" href="jelovnik.php"><?= e(tr('Pogledajte jelovnik')) ?> <span>↗</span></a><a class="text-link light-link" href="rezervacije.php"><?= e(tr('Rezervišite sto')) ?></a></div></div><div class="hero-note"><span class="note-line"></span><span><?= e(tr('DOMAĆE • SRDAČNO • TRADICIONALNO')) ?></span></div></section>
<section class="intro section-wrap" id="o-nama"><div class="intro-image image-frame"><img src="https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?auto=format&fit=crop&w=1000&q=85" alt="<?= e(tr('Topao ambijent restorana')) ?>"><div class="image-stamp"><span><?= e(tr('OD SRCA')) ?></span><strong><?= e(tr('za vaš sto')) ?></strong></div></div><div class="intro-copy"><span class="eyebrow"><?= e(tr('NAŠA PRIČA')) ?></span><h2><?= e(tr('Mesto gde se')) ?><br><em><?= e(tr('tradicija okuplja.')) ?></em></h2><p class="lead"><?= e(tr('U Starom Jasenu verujemo da dobar obrok počinje kvalitetnim namirnicama, a završava se osmehom za stolom.')) ?></p><p><?= e(tr('Inspirisani domaćom kuhinjom i gostoprimstvom po kojem smo poznati, pripremamo jela koja mirišu na porodični ručak i okupljanja koja se pamte.')) ?></p><a class="text-link" href="jelovnik.php"><?= e(tr('Otkrijte našu trpezu')) ?> <span>→</span></a></div></section>
<?php if ($featured): ?>
<section class="specials">
    <div class="section-wrap">
        <div class="section-heading">
            <div><span class="eyebrow light"><?= e(tr('IZ NAŠE KUHINJE')) ?></span><h2><?= e(tr('Ukusi koji')) ?> <em><?= e(tr('okupljaju.')) ?></em></h2></div>
            <a class="text-link light-link" href="jelovnik.php"><?= e(tr('Ceo jelovnik')) ?> <span>→</span></a>
        </div>
        <div class="dish-grid">
            <?php foreach ($featuredNames as $name): ?>
                <?php if (!isset($featured[$name])) continue; ?>
                <?php $item = $featured[$name]; ?>
                <article class="dish-card">
                    <?php if ($item['image_url']): ?>
                        <img src="<?= htmlspecialchars($item['image_url'], ENT_QUOTES, 'UTF-8') ?>"
                             alt="<?= e(tr($item['name'])) ?>" loading="lazy">
                    <?php endif; ?>
                    <div class="dish-info">
                        <span class="dish-type"><?= e(tr($item['category'])) ?></span>
                        <h3><?= e(tr($item['name'])) ?></h3>
                        <p><?= e(tr($item['description'] ?? '')) ?></p>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>
<section class="reservation-banner"><div><span class="eyebrow"><?= e(tr('VAŠ STO VAS ČEKA')) ?></span><h2><?= e(tr('Za lepe trenutke')) ?><br><em><?= e(tr('uvek ima mesta.')) ?></em></h2></div><a class="button button-dark" href="rezervacije.php"><?= e(tr('Rezervišite sto')) ?> <span>↗</span></a></section>
<?php require __DIR__.'/includes/footer.php'; ?>
