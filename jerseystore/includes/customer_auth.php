<?php

declare(strict_types=1);

function customer_session_id(): ?int
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    return isset($_SESSION['jersey_customer_id']) ? (int) $_SESSION['jersey_customer_id'] : null;
}

function customer_is_logged_in(): bool
{
    return customer_session_id() !== null;
}

function customer_login(PDO $pdo, string $email, string $password): string
{
    $email = strtolower(trim($email));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return 'Please enter a valid email address.';
    }

    $stmt = $pdo->prepare(
        'SELECT id, name, email, password_hash, is_banned, ban_reason
         FROM customers
         WHERE email = :e
         LIMIT 1'
    );
    $stmt->execute(['e' => $email]);
    $c = $stmt->fetch();
    if (!$c) {
        return 'Incorrect email or password.';
    }

    $isBanned = (int) ($c['is_banned'] ?? 0) === 1;
    if ($isBanned) {
        $reason = trim((string) ($c['ban_reason'] ?? ''));
        return $reason !== ''
            ? 'Your account is banned. Reason: ' . $reason
            : 'Your account is banned.';
    }

    $hash = (string) ($c['password_hash'] ?? '');
    if ($hash === '' || !password_verify($password, $hash)) {
        return 'Incorrect email or password.';
    }

    $_SESSION['jersey_customer_id'] = (int) $c['id'];

    return '';
}

function customer_register(
    PDO $pdo,
    string $name,
    string $email,
    string $phone,
    string $address,
    string $password
): string {
    $name = trim($name);
    $email = strtolower(trim($email));
    $phone = trim($phone);
    $address = trim($address);
    $password = (string) $password;

    if ($name === '' || mb_strlen($name) < 2) {
        return 'Please enter your full name.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return 'Please enter a valid email address.';
    }
    if ($phone === '') {
        return 'Please enter your phone number.';
    }
    if ($address === '') {
        return 'Please enter your delivery address.';
    }
    $password = trim($password);
    if (mb_strlen($password) < 8) {
        return 'Password must be at least 8 characters.';
    }
    if (mb_strlen($password) > 200) {
        return 'Password is too long.';
    }

    $exists = $pdo->prepare('SELECT 1 FROM customers WHERE email = :e LIMIT 1');
    $exists->execute(['e' => $email]);
    if ($exists->fetch()) {
        return 'This email is already registered.';
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    if ($hash === false) {
        return 'Could not create account. Try again.';
    }

    $stmt = $pdo->prepare(
        'INSERT INTO customers (name, email, phone, address, password_hash, is_banned, ban_reason)
         VALUES (:n,:e,:p,:a,:h,0,NULL)'
    );
    $stmt->execute([
        'n' => $name,
        'e' => $email,
        'p' => $phone,
        'a' => $address,
        'h' => $hash,
    ]);

    $_SESSION['jersey_customer_id'] = (int) $pdo->lastInsertId();

    return '';
}

function customer_logout(): void
{
    unset($_SESSION['jersey_customer_id']);
}

function customer_get_current(PDO $pdo): ?array
{
    $id = customer_session_id();
    if ($id === null) {
        return null;
    }

    $stmt = $pdo->prepare(
        'SELECT id, name, email, phone, address, is_banned, ban_reason, created_at
         FROM customers
         WHERE id = :id
         LIMIT 1'
    );
    $stmt->execute(['id' => $id]);
    $row = $stmt->fetch();

    return $row ?: null;
}

function customer_require_login(): void
{
    if (!customer_is_logged_in()) {
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'Please login to view your account.'];
        header('Location: login.php');
        exit;
    }
}

