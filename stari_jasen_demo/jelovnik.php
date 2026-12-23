<?php
require __DIR__ . '/config.php';
$pageTitle = tr('Jelovnik | Stari Jasen');
$activePage = 'menu';
$categories = ['Sve', ...MENU_CATEGORIES];
$categoryParams = implode(', ', array_fill(0, count(MENU_CATEGORIES), '?'));
$stmt = $pdo->prepare("SELECT id, name, description, price, category, image_url
    FROM menu_items WHERE available = 1 ORDER BY FIELD(category, $categoryParams), name");
$stmt->execute(MENU_CATEGORIES);
$items = $stmt->fetchAll();
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero menu-hero"><div class="page-hero-content"><span class="eyebrow light"><?= e(tr('SA LJUBAVLJU PRIPREMLJENO')) ?></span><h1><?= e(tr('Naša')) ?> <em><?= e(tr('trpeza.')) ?></em></h1><p><?= e(tr('Tradicionalni ukusi, pažljivo odabrane namirnice i recepti koji se prenose.')) ?></p></div></section><section class="menu-section section-wrap"><div class="menu-intro"><span class="eyebrow"><?= e(tr('JELOVNIK')) ?></span><h2><?= e(tr('Pronađite svoj')) ?> <em><?= e(tr('omiljeni ukus.')) ?></em></h2><p><?= e(tr('Cene i jela u ovoj demonstracionoj verziji su primeri.')) ?></p></div><p><a class="button button-dark" href="<?= !empty($_SESSION['admin_id']) ? 'admin/index.php' : 'porudzbine.php' ?>"><?= !empty($_SESSION['admin_id']) ? tr('Admin panel') : tr('Naruči jelo') ?></a></p><div class="filter-bar" role="group" aria-label="<?= e(tr('Filtriraj jelovnik')) ?>"><?php foreach($categories as $i=>$category): ?><button class="filter-button <?=$i===0?'selected':''?>" data-category="<?=htmlspecialchars($category,ENT_QUOTES,'UTF-8')?>"><?= e(tr($category)) ?></button><?php endforeach; ?></div><div class="menu-grid"><?php foreach($items as $item): ?><article class="menu-item" data-item-category="<?= e($item['category']) ?>"><?php if($item['image_url']): ?><img src="<?=htmlspecialchars($item['image_url'],ENT_QUOTES,'UTF-8')?>" alt="<?=e(tr($item['name']))?>" loading="lazy"><?php endif; ?><div class="menu-item-body"><div class="menu-item-title"><h3><?=e(tr($item['name']))?></h3><span><?=number_format((float)$item['price'],2,',','.')?> RSD</span></div><p><?=e(tr($item['description'] ?? ''))?></p><small><?=e(tr($item['category']))?></small></div></article><?php endforeach; ?></div></section><?php require __DIR__.'/includes/footer.php'; ?>
