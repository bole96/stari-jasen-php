<?php
declare(strict_types=1);

function updateReservationStatus(PDO $pdo, int $id, string $status): bool
{
    if (!in_array($status, ['confirmed', 'cancelled'], true)) {
        return false;
    }
    $stmt = $pdo->prepare('SELECT reservation_date, reservation_time, guests FROM reservations WHERE id = ?');
    $stmt->execute([$id]);
    $reservation = $stmt->fetch();
    if (!$reservation) {
        return false;
    }

    $date = $reservation['reservation_date'];
    $time = $reservation['reservation_time'];
    $lock = 'stari_jasen_demo_reservation_' . $date . '_' . $time;
    $stmt = $pdo->prepare('SELECT GET_LOCK(?, 5)');
    $stmt->execute([$lock]);
    if ((int)$stmt->fetchColumn() !== 1) {
        return false;
    }

    try {
        if ($status === 'confirmed' && ($date . ' ' . $time <= date('Y-m-d H:i:s')
            || seatsRemaining($pdo, $date, $time) < (int)$reservation['guests'])) {
            return false;
        }
        $previous = $status === 'confirmed' ? "status = 'pending'" : "status IN ('pending','confirmed')";
        $stmt = $pdo->prepare('UPDATE reservations SET status = ? WHERE id = ? AND ' . $previous);
        $stmt->execute([$status, $id]);
        return $stmt->rowCount() === 1;
    } finally {
        $stmt = $pdo->prepare('SELECT RELEASE_LOCK(?)');
        $stmt->execute([$lock]);
    }
}

