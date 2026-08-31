<?php

declare(strict_types=1);

function category_heading_prefix(string $slug): string
{
    return match ($slug) {
        'best-selling' => '🏆 ',
        'trending' => '🔥 ',
        'retro' => '🕰️ ',
        'jerseys-in-stock' => '⚡ ',
        default => '',
    };
}

function format_npr(float $amount): string
{
    return 'Rs. ' . number_format($amount, 0, '.', ',');
}
