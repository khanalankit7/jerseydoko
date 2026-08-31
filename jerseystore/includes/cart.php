<?php

declare(strict_types=1);

function cart_init(): void
{
    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
}

function cart_add(int $productId, int $qty = 1): void
{
    cart_init();
    if ($qty < 1) {
        return;
    }
    if (!isset($_SESSION['cart'][$productId])) {
        $_SESSION['cart'][$productId] = 0;
    }
    $_SESSION['cart'][$productId] += $qty;
}

function cart_set_qty(int $productId, int $qty): void
{
    cart_init();
    if ($qty < 1) {
        unset($_SESSION['cart'][$productId]);

        return;
    }
    $_SESSION['cart'][$productId] = $qty;
}

function cart_remove(int $productId): void
{
    cart_init();
    unset($_SESSION['cart'][$productId]);
}

function cart_count_items(): int
{
    cart_init();
    $n = 0;
    foreach ($_SESSION['cart'] as $q) {
        $n += (int) $q;
    }

    return $n;
}
