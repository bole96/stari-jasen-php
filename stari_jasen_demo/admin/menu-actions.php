<?php
if (!isset($pdo, $role) || !in_array($role, ['admin', 'cook'], true)) {
    http_response_code(403);
    exit;
}
$action = postText('menu_action');
if ($role === 'cook' && $action === 'availability' && $id && in_array(postText('available'), ['0', '1'], true)) {
    $stmt = $pdo->prepare('UPDATE menu_items SET available = ? WHERE id = ?');
    $stmt->execute([(int)postText('available'), $id]);
} elseif ($role === 'admin' && in_array($action, ['approve', 'reject'], true) && $id) {
    $price = str_replace(',', '.', trim(postText('price')));
    if ($action === 'approve' && !preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D', $price)) {
        $error = tr('Unesi ispravnu cenu.');
    } else {
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT * FROM menu_proposals WHERE id = ? AND status = 'pending' FOR UPDATE");
            $stmt->execute([$id]);
            $proposal = $stmt->fetch();
            if (!$proposal) {
                $pdo->rollBack();
                $error = tr('Predlog je već obrađen ili ne postoji.');
            } else {
                if ($action === 'approve') {
                    $stmt = $pdo->prepare('INSERT INTO menu_items (name, description, price, category, image_url, available) VALUES (?, ?, ?, ?, ?, 1)');
                    $stmt->execute([$proposal['name'], $proposal['description'], $price, $proposal['category'], $proposal['image_url']]);
                    $menuId = (int)$pdo->lastInsertId();
                } else {
                    $menuId = null;
                }
                $stmt = $pdo->prepare('UPDATE menu_proposals SET status = ?, decided_by = ?, decided_at = CURRENT_TIMESTAMP, approved_menu_id = ? WHERE id = ?');
                $stmt->execute([$action === 'approve' ? 'approved' : 'rejected', $_SESSION['admin_id'], $menuId, $id]);
                $pdo->commit();
                $message = tr($action === 'approve' ? 'Jelo je odobreno i dodato u jelovnik.' : 'Predlog je odbijen.');
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }
} elseif (($role === 'cook' && $action === 'propose') || ($role === 'admin' && $action === 'save')) {
    $name = trim(postText('name'));
    $description = trim(postText('description'));
    $category = postText('category');
    $price = str_replace(',', '.', trim(postText('price')));
    $image = trim(postText('image_url'));
    $available = postText('available') === '1' ? 1 : 0;
    $validImage = $image === '' || (strlen($image) <= 1000 && filter_var($image, FILTER_VALIDATE_URL)
        && in_array(strtolower((string)parse_url($image, PHP_URL_SCHEME)), ['http', 'https'], true));
    if ($name === '' || mb_strlen($name) > 120 || mb_strlen($description) > 500 || !in_array($category, MENU_CATEGORIES, true) || !$validImage
        || ($role === 'admin' && (!preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D', $price) || (!$id && postText('id') !== '')))) {
        $error = tr('Proveri naziv, kategoriju i ostale podatke.');
    } elseif ($role === 'cook') {
        $stmt = $pdo->prepare('INSERT INTO menu_proposals (name, description, category, image_url, proposed_by) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$name, $description, $category, $image ?: null, $_SESSION['admin_id']]);
        $message = tr('Predlog je poslat administratoru na odobrenje.');
    } else {
        $parameters = [$name, $description, $price, $category, $image ?: null, $available];
        if ($id) {
            $stmt = $pdo->prepare('UPDATE menu_items SET name = ?, description = ?, price = ?, category = ?, image_url = ?, available = ? WHERE id = ?');
            $parameters[] = $id;
        } else {
            $stmt = $pdo->prepare('INSERT INTO menu_items (name, description, price, category, image_url, available) VALUES (?, ?, ?, ?, ?, ?)');
        }
        $stmt->execute($parameters);
    }
} else {
    $error = tr('Ova izmena nije dozvoljena za tvoju ulogu.');
}
