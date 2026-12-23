<?php
declare(strict_types=1);

const ORDER_STATUSES = [
    'pending' => 'Čeka potvrdu',
    'confirmed' => 'Potvrđena',
    'preparing' => 'U pripremi',
    'ready' => 'Spremna za izdavanje',
    'completed' => 'Završena',
    'cancelled' => 'Otkazana',
];

const MENU_CATEGORIES = ['Predjela', 'Salate', 'Čorbe i kuvana jela', 'Glavna jela', 'Deserti', 'Pića'];

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function postText(string $key): string
{
    return is_string($_POST[$key] ?? null) ? $_POST[$key] : '';
}

function csrfField(): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

function requireCsrf(): void
{
    if (!isset($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], postText('csrf'))) {
        http_response_code(403);
        exit(tr('Obrazac je istekao. Osveži stranicu i pokušaj ponovo.'));
    }
}

function redirect(string $location): never
{
    header('Location: ' . $location, true, 303);
    exit;
}

function startAccountSession(): void
{
    session_regenerate_id(true);
    $reservations = $_SESSION['reservation_ids'] ?? [];
    $_SESSION = ['reservation_ids' => $reservations];
}

function signOut(): void
{
    $_SESSION = [];
    $options = session_get_cookie_params();
    setcookie(session_name(), '', time() - 3600, $options['path'], $options['domain'], $options['secure'], $options['httponly']);
    session_destroy();
}

function takeFlash(): string
{
    $message = $_SESSION['flash'] ?? '';
    unset($_SESSION['flash']);
    return $message;
}

function money(string|float $value): string
{
    return number_format((float)$value, 2, ',', '.') . ' RSD';
}


const STAFF_ROLES = ['admin' => 'Administrator', 'waiter' => 'Konobar', 'cook' => 'Kuvar'];
const RESERVATION_CAPACITY = 40;

function staffRole(): ?string
{
    return empty($_SESSION['admin_id']) ? null : ($_SESSION['staff_role'] ?? null);
}

function requireStaff(array $roles): void
{
    if (empty($_SESSION['admin_id'])) {
        redirect('login.php');
    }
    if (!in_array(staffRole(), $roles, true)) {
        http_response_code(403);
        exit(tr('Pristup nije dozvoljen.'));
    }
}

function orderTransitions(string $current, string $role): array
{
    $actions = [
        'pending' => ['confirmed' => 'waiter', 'cancelled' => 'waiter'],
        'confirmed' => ['preparing' => 'cook', 'cancelled' => 'waiter'],
        'preparing' => ['ready' => 'cook'],
        'ready' => ['completed' => 'waiter'],
    ];
    return array_keys(array_filter($actions[$current] ?? [],
        static fn(string $owner): bool => $role === 'admin' || $role === $owner));
}

function seatsRemaining(PDO $pdo, string $date, string $time): int
{
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(guests), 0) FROM reservations
        WHERE reservation_date = ? AND reservation_time = ? AND status = 'confirmed'");
    $stmt->execute([$date, $time]);
    return max(0, RESERVATION_CAPACITY - (int)$stmt->fetchColumn());
}

