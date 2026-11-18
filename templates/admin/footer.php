<?php
if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="smof-footer">
    <span>
        <?php
        printf(
            /* translators: 1: plugin version number, 2: link to the developer website (Adoovy) */
            esc_html__('Version %1$s | By %2$s', 'adoovy-media-offload'),
            esc_html(defined('SMOF_VERSION') ? SMOF_VERSION : ''),
            '<a href="' . esc_url('https://www.adoovy.com/') . '" target="_blank" rel="noopener noreferrer">Adoovy</a>'
        );
        ?>
    </span>
</div>
