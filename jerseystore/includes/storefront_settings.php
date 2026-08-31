<?php

declare(strict_types=1);

require_once __DIR__ . '/queries.php';

/**
 * @return list<string>
 */
function storefront_protected_category_slugs(): array
{
    return admin_protected_category_slugs();
}

/**
 * @return array{nav_logo: string, hero_image: string}
 */
function storefront_fetch_branding(PDO $pdo): array
{
    $logo = trim(admin_get_setting($pdo, 'home_nav_logo_image', ''));
    $hero = trim(admin_get_setting($pdo, 'home_hero_image', ''));

    return [
        'nav_logo' => $logo !== '' ? $logo : 'jerseydoko.jpg',
        'hero_image' => $hero !== '' ? $hero : 'jerseydoko.jpg',
    ];
}

/**
 * @return array{welcome_title: string, welcome_text: string, hero_image: string, fixed_banner_image: string}
 */
function storefront_fetch_homepage(PDO $pdo): array
{
    $title = trim(admin_get_setting($pdo, 'home_welcome_title', ''));
    $text = admin_get_setting($pdo, 'home_welcome_text', '');
    $hero = trim(admin_get_setting($pdo, 'home_hero_image', ''));
    $fixed = trim(admin_get_setting($pdo, 'home_fixed_banner_image', ''));

    return [
        'welcome_title' => $title !== '' ? $title : 'Welcome to Jersey Doko!',
        'welcome_text' => $text !== '' ? $text : "We bring you the finest official and retro football jerseys.\nPassionate about football, dedicated to quality, and committed to our customers.\nShop online with cart checkout, or contact us on WhatsApp for special requests. Thank you for supporting us!",
        'hero_image' => $hero !== '' ? $hero : 'jerseydoko.jpg',
        'fixed_banner_image' => $fixed !== '' ? $fixed : 'banner1.jpg',
    ];
}
