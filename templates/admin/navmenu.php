<?php

/**
 * Adoovy Media Offload - Admin Navigation Menu
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

/**
 * Generate admin page URL for Adoovy Media Offload.
 *
 * @param string $page The page slug.
 * @return string The full admin URL.
 */
if (!function_exists('smof_get_admin_page_url')) {
function smof_get_admin_page_url(string $page): string
{
    return get_admin_url(null, "admin.php?page={$page}");
}
}

/**
 * Menu items configuration.
 */
$smof_menu_items = [
    'general' => [
        'title' => __('General Settings', 'adoovy-media-offload'),
        'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33h0a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51h0a1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v0a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>',
        'url' => smof_get_admin_page_url('smof'),
    ],
    'media-overview' => [
        'title' => __('Media Overview', 'adoovy-media-offload'),
        'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg>',
        'url' => smof_get_admin_page_url('smof_media_overview'),
    ],
];

/**
 * Generate a menu item HTML.
 *
 * @param array $item Menu item configuration.
 * @param string $page page slug.
 * @return string HTML for the menu item.
 */
if (!function_exists('smof_generate_menu_item')) {
function smof_generate_menu_item(array $item, string $page): string
{
    $class = smof_is_settings_page($page) ? 'active' : '';
    return sprintf(
        '<a href="%s" class="%s">%s<span>%s</span></a>',
        esc_url($item['url']),
        esc_attr($class),
        $item['icon'] ?? '',
        esc_html($item['title'])
    );
}
}
?>

<div class="smof-menu">
    <nav>
        <?php foreach ($smof_menu_items as $smof_slug => $smof_item) : ?>
            <?php echo wp_kses(smof_generate_menu_item($smof_item, $smof_slug), smof_allowed_html()); ?>
        <?php endforeach; ?>
    </nav>
</div>