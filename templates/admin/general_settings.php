<?php
/*
** A settings page to configure the plugin.
**  It should ask to select a cloud storage provider and provide the necessary credentials.
*/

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
		<?php settings_errors('smof_messages'); ?>
		<form method="post" action="options.php">
			<?php settings_fields('smof'); ?>
			<?php do_settings_sections('smof'); ?>
			<?php submit_button(); ?>
		</form>
		<?php smof_get_view('admin/footer'); ?>
	</div>
</div>