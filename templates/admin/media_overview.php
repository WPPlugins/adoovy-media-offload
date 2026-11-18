<?php

// Exit if accessed directly.
if (!defined('ABSPATH')) {
    exit;
}

// check user capabilities
if (!current_user_can('manage_options')) {
    return;
}

?>
<div id="smof">
    <div class="wrap">
        <h2 class="smof-print-notices-after"></h2>
        <form method="post" action="options.php">
            <?php settings_fields('smof_media_overview'); ?>
            <?php do_settings_sections('smof_media_overview'); ?>
        </form>
        <?php smof_get_view('admin/footer'); ?>
    </div>
</div>