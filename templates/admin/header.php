<?php
/**
 * Adoovy Media Offload - Admin header
 */

if (!defined('ABSPATH')) {
    exit;
}

$smof_missing  = smof_get_missing_credentials();
$smof_provider = smof_get_cloud_provider_key();
?>
<div class="smof-topbar">
    <div class="smof-header">
        <div class="smof-brand">
            <span class="smof-logo"><?php echo wp_kses(smof_get_logo_svg(52), smof_allowed_html()); ?></span>
            <div class="smof-brand-text">
                <h1><?php echo esc_html__('Adoovy Media Offload', 'adoovy-media-offload'); ?></h1>
                <span class="smof-tagline"><?php echo esc_html__('Fast, reliable cloud storage for your WordPress media', 'adoovy-media-offload'); ?></span>
            </div>
        </div>
        <div class="smof-header-meta">
            <?php if (empty($smof_missing)) : ?>
                <span class="smof-chip smof-chip--ok"><span class="smof-dot"></span><?php echo esc_html(smof_get_provider_label($smof_provider)); ?></span>
            <?php else : ?>
                <span class="smof-chip smof-chip--warn"><span class="smof-dot"></span><?php echo esc_html__('Setup required', 'adoovy-media-offload'); ?></span>
            <?php endif; ?>
            <span class="smof-chip smof-chip--version">v<?php echo esc_html(defined('SMOF_VERSION') ? SMOF_VERSION : ''); ?></span>
        </div>
    </div>

    <?php smof_get_view('admin/navmenu'); ?>
</div>
