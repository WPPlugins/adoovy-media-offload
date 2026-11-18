<?php

namespace Smart_Media_Offload\Admin;

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

use Smart_Media_Offload\Factories\CloudProviderFactory;

class GeneralSettings
{
	private static $instance = null;
	protected array $cloud_providers;
	protected $cloudProviderFactory;

	private function __construct(?CloudProviderFactory $cloudProviderFactory = null)
	{
		// Allow injection or create factory if none provided
		$this->cloudProviderFactory = $cloudProviderFactory ?: new CloudProviderFactory();

		// Get available providers from the factory
		$this->cloud_providers = $this->cloudProviderFactory::getAvailableProviders();

		// Register hooks
		$this->register_hooks();
	}

	public static function getInstance(?CloudProviderFactory $cloudProviderFactory = null): self
	{
		if (self::$instance === null) {
			self::$instance = new self($cloudProviderFactory);
		}
		return self::$instance;
	}

	public static function create(CloudProviderFactory $cloudProviderFactory): self
	{
		return new self($cloudProviderFactory);
	}

	/**
	 * Create an instance of the selected cloud provider.
	 *
	 * @param string $provider_key The cloud provider key.
	 * @return \Smart_Media_Offload\Abstracts\S3_Provider|null
	 */
	protected function createCloudProvider(string $provider_key)
	{
		try {
			return $this->cloudProviderFactory::create($provider_key);
		} catch (\Exception $e) {
			error_log('SMOF Error: ' . $e->getMessage());
			return null;
		}
	}

	private function register_hooks()
	{
		add_action('admin_menu', [$this, 'add_settings_page']);
		add_action('admin_init', [$this, 'initialize']);
		add_action('admin_enqueue_scripts', [$this, 'enqueue_scripts']);
		add_action('wp_ajax_smof_test_connection', [$this, 'check_connection_ajax']);
		add_action('wp_ajax_smof_save_general_settings', [$this, 'save_general_settings_ajax']);
		add_action('wp_ajax_smof_save_credentials', [$this, 'save_credentials_ajax']);
		add_action('wp_ajax_smof_get_provider_credentials', [$this, 'get_provider_credentials_html_ajax']);
	}

	public function initialize()
	{
		register_setting('smof', 'smof_settings', [
			'sanitize_callback' => [$this, 'sanitize']
		]);

		register_setting('smof', 'smof_credentials', [
			'sanitize_callback' => [$this, 'sanitize_credentials']
		]);

		$this->add_settings_section();
		$this->add_provider_field();
		$this->add_credentials_field();
		$this->add_auto_offload_field();
		$this->add_retention_policy_field();
		$this->add_path_prefix_field();
		$this->add_object_versioning_field();
		$this->add_mirror_delete_field();
	}

	private function add_settings_section()
	{
		add_settings_section(
			'cloud_provider',
			__('Cloud Provider', 'adoovy-media-offload'),
			function () {
				echo '<p>' . esc_attr__('Select a cloud storage provider and provide the necessary credentials.', 'adoovy-media-offload') . '</p></div>';
			},
			'smof',
			[
				'before_section' => '<div class="smof-section smof-cloud-provider-settings"><div class="smof-section-header">',
				'after_section' => '</div>',
			]
		);

		add_settings_section(
			'general_settings',
			__('General Settings', 'adoovy-media-offload'),
			function () {
				echo '<p>' . esc_attr__('Configure the core options for managing and offloading your media files to cloud storage.', 'adoovy-media-offload') . '</p></div>';
			},
			'smof',
			[
				'before_section' => '<div class="smof-section smof-general-settigns"><div class="smof-section-header">',
				'after_section' => '</div>',
			]
		);
	}

	private function add_provider_field()
	{
		add_settings_field(
			'cloud_provider',
			__('Cloud Provider', 'adoovy-media-offload'),
			[$this, 'cloud_provider_field'],
			'smof',
			'cloud_provider',
			[
				'class' => 'smof-field smof-cloud-provider',
			]
		);
	}

	private function add_credentials_field()
	{
		add_settings_field(
			'smof_cloud_provider_credentials',
			__('Credentials', 'adoovy-media-offload'),
			[$this, 'cloud_provider_credentials_field'],
			'smof',
			'cloud_provider',
			[
				'class' => 'smof-field smof-cloud-provider-credentials',
			]
		);
	}
	private function add_retention_policy_field()
	{
		add_settings_field(
			'retention_policy',
			__('Retention Policy', 'adoovy-media-offload'),
			[$this, 'retention_policy_field'],
			'smof',
			'general_settings',
			[
				'class' => 'smof-field smof-retention_policy',
			]
		);
	}
	private function add_mirror_delete_field()
	{
		add_settings_field(
			'mirror_delete',
			__('Mirror Delete', 'adoovy-media-offload'),
			[$this, 'mirror_delete_field'],
			'smof',
			'general_settings',
			[
				'class' => 'smof-field smof-mirror-delete',
			]
		);
	}

	private function add_auto_offload_field()
	{
		add_settings_field(
			'auto_offload_uploads',
			__('Auto-Offload Media', 'adoovy-media-offload'),
			[$this, 'auto_offload_field'],
			'smof',
			'general_settings',
			[
				'class' => 'smof-field smof-auto-offload',
			]
		);
	}

	private function add_object_versioning_field()
	{
		add_settings_field(
			'object_versioning',
			__('File Versioning', 'adoovy-media-offload'),
			[$this, 'object_versioning_field'],
			'smof',
			'general_settings',
			[
				'class' => 'smof-field smof-object-versioning',
			]
		);
	}

	private function add_path_prefix_field()
	{
		add_settings_field(
			'path_prefix',
			__('Custom Path Prefix', 'adoovy-media-offload'),
			[$this, 'path_prefix_field'],
			'smof',
			'general_settings',
			[
				'class' => 'smof-field smof-path-prefix',
			]
		);
	}

	public function path_prefix_field()
	{
		$options = get_option('smof_settings');
		$path_prefix = isset($options['path_prefix']) ? $options['path_prefix'] : "wp-content/uploads/";
		$path_prefix_Active = isset($options['path_prefix_active']) ? $options['path_prefix_active'] : 0;
		echo '<div class="smof-checkbox-option">';
		echo '<input type="checkbox" id="path_prefix_active" name="smof_settings[path_prefix_active]" value="1" ' . checked(1, $path_prefix_Active, false) . '/>';
		echo '<label for="path_prefix_active">' . esc_html__('Use Custom Path Prefix', 'adoovy-media-offload') . '</label>';
		echo '<p class="description">' . '<input type="text" id="path_prefix" name="smof_settings[path_prefix]" value="' . esc_attr($path_prefix) . '"' . ($path_prefix_Active ? '' : ' disabled') . '/>'  . '</p>';
		echo '<p class="description">' . esc_html__('Add a common prefix to organize offloaded media files from this site in your cloud storage bucket.', 'adoovy-media-offload') . '</p>';
		echo '</div>';
	}

	public function object_versioning_field()
	{
		$options = get_option('smof_settings');
		$object_versioning = isset($options['object_versioning']) ? $options['object_versioning'] : 0;

		echo '<div class="smof-checkbox-option">';
		echo '<input type="checkbox" id="object_versioning" name="smof_settings[object_versioning]" value="1" ' . checked(1, $object_versioning, false) . '/>';
		echo '<label for="object_versioning">' . esc_html__('Add Version to Bucket Path', 'adoovy-media-offload') . '</label>';
		echo '<p class="description">' . esc_html__('Automatically add unique timestamps to your media file paths to ensure the latest versions are always delivered. This prevents outdated content from being served due to CDN caching, even when you replace files with the same name. Eliminate manual cache invalidation and guarantee your visitors always see the most up-to-date media.', 'adoovy-media-offload') . '</p>';
		echo '</div>';
	}

	public function mirror_delete_field()
	{
		$options = get_option('smof_settings');
		$mirror_delete = isset($options['mirror_delete']) ? intval($options['mirror_delete']) : 0;
		echo '<div class="smof-checkbox-option">';
		echo '<input type="checkbox" id="mirror_delete" name="smof_settings[mirror_delete]" value="1" ' . checked(1, $mirror_delete, false) . '/>';
		echo '<label for="mirror_delete">' . esc_html__('Sync Deletion with Cloud Storage', 'adoovy-media-offload') . '</label>';
		echo '<p class="description">' . esc_html__('When enabled, deleting a media file in WordPress will also remove it from your cloud storage.', 'adoovy-media-offload') . '</p>';
		echo '</div>';
	}

	public function auto_offload_field()
	{
		$options = get_option('smof_settings');
		$auto_offload_uploads = isset($options['auto_offload_uploads']) ? intval($options['auto_offload_uploads']) : 1;
		echo '<div class="smof-checkbox-option">';
		echo '<input type="checkbox" id="auto_offload_uploads" name="smof_settings[auto_offload_uploads]" value="1" ' . checked(1, $auto_offload_uploads, false) . '/>';
		echo '<label for="auto_offload_uploads">' . esc_html__('Upload files to cloud storage', 'adoovy-media-offload') . '</label>';
		echo '<p class="description">' . esc_html__('Automatically send new uploads to cloud storage. Note: Existing offloaded files will always load from the cloud, even if this is disabled.', 'adoovy-media-offload') . '</p>';
		echo '</div>';
	}

	public function retention_policy_field()
	{
		$options = get_option('smof_settings');
		$retention_policy = isset($options['retention_policy']) ? intval($options['retention_policy']) : 0;

		echo '<div class="smof-radio-group">';

		echo '<div class="smof-radio-option">';
		echo '<input type="radio" id="retention_policy" name="smof_settings[retention_policy]" value="0" ' . checked(0, $retention_policy, false) . '/>';
		echo '<label for="retention_policy">' . esc_html__('Retain Local Files', 'adoovy-media-offload') . '</label>';
		echo '<p class="description">' . esc_html__('Keep all files on your local server after offloading to the cloud. This option provides redundancy but uses more local storage.', 'adoovy-media-offload') . '</p>';
		echo '</div>';

		echo '<div class="smof-radio-option">';
		echo '<input type="radio" id="retention_policy_cloud" name="smof_settings[retention_policy]" value="1" ' . checked(1, $retention_policy, false) . '/>';
		echo '<label for="retention_policy_cloud">' . esc_html__('Smart Local Cleanup', 'adoovy-media-offload') . '</label>';
		echo '<p class="description">' . esc_html__('Remove local copies after cloud offloading, but keep the original file as a backup. Balances storage efficiency with data safety.', 'adoovy-media-offload') . '</p>';
		echo '</div>';

		echo '<div class="smof-radio-option">';
		echo '<input type="radio" id="retention_policy_all" name="smof_settings[retention_policy]" value="2" ' . checked(2, $retention_policy, false) . '/>';
		echo '<label for="retention_policy_all">' . esc_html__('Full Cloud Migration', 'adoovy-media-offload') . '</label>';
		echo '<p class="description">' . esc_html__('Remove all local files, including originals, after successful cloud offloading. Maximizes local storage savings but relies entirely on cloud storage.', 'adoovy-media-offload') . '</p>';
		echo '</div>';

		echo '</div>';
	}

	public function sanitize($options)
	{
		if (!current_user_can('manage_options')) {
			return;
		}

		// Initialize sanitized options with defaults
		$sanitized = [
			'cloud_provider' => '',
			'retention_policy' => 0,
			'object_versioning' => 0,
			'path_prefix' => '',
			'mirror_delete' => 0,
			'path_prefix_active' => 0,
			'auto_offload_uploads' => 1
		];

	try {
		// Validate and sanitize cloud provider
		$sanitized['cloud_provider'] = $this->sanitizeCloudProvider($options);

		// Sanitize retention policy
		$sanitized['retention_policy'] = $this->sanitizeRetentionPolicy($options);

		// Sanitize object versioning
		$sanitized['object_versioning'] = $this->sanitizeObjectVersioning($options);

		// Sanitize path prefix
		$sanitized['path_prefix'] = $this->sanitizePathPrefix($options);

		// Sanitize mirror delete
		$sanitized['mirror_delete'] = isset($options['mirror_delete']) && (int) $options['mirror_delete'] === 1 ? 1 : 0;

		// Sanitize path prefix active
		$sanitized['path_prefix_active'] = isset($options['path_prefix_active']) && (int) $options['path_prefix_active'] === 1 ? 1 : 0;

		// Sanitize auto offload uploads
		$sanitized['auto_offload_uploads'] = isset($options['auto_offload_uploads']) && (int) $options['auto_offload_uploads'] === 1 ? 1 : 0;

		add_settings_error(
			'smof_messages',
			'smof_message',
			__('Settings Saved', 'adoovy-media-offload'),
			'updated'
		);

		return $sanitized;
	} catch (\Exception $e) {
		add_settings_error(
			'smof_messages',
			'smof_message',
			$e->getMessage(),
			'error'
		);

		return $options;
	}
	}

	/**
	 * Sanitize and save cloud provider credentials
	 *
	 * @param array $credentials
	 * @return array
	 */
	public function sanitize_credentials($credentials)
	{
		if (!current_user_can('manage_options')) {
			return get_option('smof_credentials', []);
		}

		if (empty($credentials) || !is_array($credentials)) {
			return get_option('smof_credentials', []);
		}

		// Get existing credentials to preserve other providers
		$sanitized = get_option('smof_credentials', []);

		// Define checkbox fields that need special handling (unchecked checkboxes don't appear in POST)
		$checkbox_fields = ['path_style_endpoint', 'append_bucket_to_domain'];

		foreach ($credentials as $provider_key => $provider_credentials) {
			if (!is_array($provider_credentials)) {
				continue;
			}

			$sanitized[$provider_key] = [];

			foreach ($provider_credentials as $field_name => $field_value) {
				// Skip if constant is defined (constants take priority)
				$constant_name = 'SMOF_' . strtoupper($provider_key) . '_' . strtoupper($field_name);
				if (defined($constant_name)) {
					continue;
				}

				// Sanitize based on field type
				if (in_array($field_name, ['endpoint', 'domain'])) {
					// URLs - normalize and validate
					$sanitized[$provider_key][$field_name] = smof_normalize_url($field_value);
				} elseif (in_array($field_name, ['key', 'secret'])) {
					// API keys/secrets - sanitize as text, preserve special characters
					$sanitized[$provider_key][$field_name] = sanitize_text_field($field_value);
				} elseif (in_array($field_name, $checkbox_fields)) {
					// Boolean values (checkboxes) - '1' = checked, '0' or anything else = unchecked
					$sanitized[$provider_key][$field_name] = ($field_value === '1' || $field_value === 1) ? 1 : 0;
				} else {
					// Other fields (bucket, region, etc.) - sanitize as text
					$sanitized[$provider_key][$field_name] = sanitize_text_field($field_value);
				}
			}

			// Handle unchecked checkboxes - they don't appear in POST, so set them to 0 explicitly
			foreach ($checkbox_fields as $checkbox_field) {
				// Skip if constant is defined (constants take priority)
				$constant_name = 'SMOF_' . strtoupper($provider_key) . '_' . strtoupper($checkbox_field);
				if (defined($constant_name)) {
					continue;
				}

				// If checkbox field is not in POST data, it means it's unchecked, so set it to 0
				if (!isset($provider_credentials[$checkbox_field])) {
					$sanitized[$provider_key][$checkbox_field] = 0;
				}
			}
		}

		return $sanitized;
	}

	/**
	 * Sanitizes the cloud provider setting
	 *
	 * @param array $options
	 * @return string
	 * @throws Exception
	 */
	private function sanitizeCloudProvider(array $options): string
	{

		$provider = sanitize_text_field(isset($options['cloud_provider']) ? $options['cloud_provider'] : '');

		if (!array_key_exists($provider, $this->cloud_providers)) {
			throw new \Exception(esc_html__('Invalid Cloud Provider!', 'adoovy-media-offload'));
		}

		return $provider;
	}

	/**
	 * Sanitizes the retention policy setting
	 *
	 * @param array $options
	 * @return int
	 */
	private function sanitizeRetentionPolicy(array $options): int
	{
		$policy = isset($options['retention_policy']) ? (int) $options['retention_policy'] : 0;
		return in_array($policy, [0, 1, 2], true) ? $policy : 0;
	}

	/**
	 * Sanitizes the object versioning setting
	 *
	 * @param array $options
	 * @return int
	 */
	private function sanitizeObjectVersioning(array $options): int
	{
		return isset($options['object_versioning']) && (int) $options['object_versioning'] === 1 ? 1 : 0;
	}

	/**
	 * Sanitizes the path prefix setting
	 *
	 * @param array $options
	 * @return string
	 */
	private function sanitizePathPrefix(array $options): string
	{
		return isset($options['path_prefix']) ? smof_sanitize_path($options['path_prefix']) : '';
	}

	public function add_settings_page()
	{

		// Plugin Logo as Icon
		// Pre-encoded (base64) SVG menu icon.
		$icon_base64 = 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAiIGhlaWdodD0iMjAiIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0iYmxhY2siIGZpbGwtcnVsZT0iZXZlbm9kZCIgY2xpcC1ydWxlPSJldmVub2RkIiB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciPjxwYXRoIGQ9Ik03LjUgMTlhNC41IDQuNSAwIDAgMS0uNTUtOC45N0E2LjUgNi41IDAgMCAxIDE5LjQgOC45IDUgNSAwIDAgMSAxOCAxOUg3LjVabTQuNS05LjMtMy4zIDMuMyAxLjEgMS4xIDEuNC0xLjRWMTZoMS42di0zLjNsMS40IDEuNCAxLjEtMS4xTDEyIDkuN1oiLz48L3N2Zz4=';

		add_menu_page(
			__('Adoovy Media Offload', 'adoovy-media-offload'),
			__('Adoovy Offload', 'adoovy-media-offload'),
			'manage_options',
			'smof',
			[$this, 'general_settings_page_view'],
			$icon_base64,
			100
		);

		add_submenu_page(
			'smof',
			__('General Settings', 'adoovy-media-offload'),
			__('General Settings', 'adoovy-media-offload'),
			'manage_options',
			'smof',
			[$this, 'general_settings_page_view']
		);
	}

	public function cloud_provider_field($args)
	{
		$options = get_option('smof_settings', []);
		$current_provider = isset($options['cloud_provider']) && !empty($options['cloud_provider'])
			? $options['cloud_provider']
			: '';

		echo '<select name="smof_settings[cloud_provider]">';

		// Add placeholder option if no provider is selected
		if (empty($current_provider)) {
			echo '<option value="" selected disabled>' . esc_html__('Select a cloud provider', 'adoovy-media-offload') . '</option>';
		}

		foreach ($this->cloud_providers as $key => $provider) {
			$disabled = isset($provider['class']) && $provider['class'] === null ? 'disabled' : '';
			$selected = $current_provider === $key ? 'selected' : '';
			echo '<option value="' . esc_attr($key) . '" ' . esc_attr($selected) . ' ' . esc_attr($disabled) . '>' . esc_html($provider['name']) . '</option>';
		}

		echo '</select>';
	}

	/**
	 * Get the cloud provider key from the plugin settings.
	 *
	 * @return string The cloud provider key or an empty string if not set.
	 */
	private function get_cloud_provider_key(): string
	{
		return smof_get_cloud_provider_key();
	}

	public function cloud_provider_credentials_field()
	{
		$cloud_provider_key = $this->get_cloud_provider_key();

		if (!empty($cloud_provider_key)) {
			try {
				// Use the CloudProviderFactory to create an instance of the selected cloud provider
				/** @var CloudProviderInterface $cloud_provider_instance */
				$cloud_provider_instance = CloudProviderFactory::create($cloud_provider_key);

				// Render the credentials fields specific to the selected cloud provider
				$cloud_provider_instance->credentialsField();
			} catch (\Exception $e) {
				// Display an error message if the cloud provider is unsupported or instantiation fails
				echo '<p class="description">' . esc_html__('Selected cloud provider is not supported or failed to initialize.', 'adoovy-media-offload') . '</p>';
			}
		} else {
			echo '<p class="description">' . esc_html__('Please select a valid cloud provider to configure credentials.', 'adoovy-media-offload') . '</p>';
		}
	}

	public function general_settings_page_view()
	{
		smof_get_view('admin/general_settings');
	}

	public function enqueue_scripts()
	{
		if (!smof_is_settings_page()) {
			return;
		}

		if (smof_is_settings_page('general')) {
			wp_enqueue_script('smof_settings', SMOF_URL . 'assets/js/smof_settings.js', [], SMOF_VERSION, true);
			wp_localize_script('smof_settings', 'smof_ajax_object', [
				'ajax_url' => admin_url('admin-ajax.php'),
				'nonce' => wp_create_nonce('smof_test_connection'),
				'save_general_nonce' => wp_create_nonce('smof_save_general_settings'),
				'save_credentials_nonce' => wp_create_nonce('smof_save_credentials'),
				'get_provider_credentials_nonce' => wp_create_nonce('smof_get_provider_credentials'),
				'i18n' => [
					'test_connection' => __('Test Connection', 'adoovy-media-offload'),
					'recheck' => __('Re-Check', 'adoovy-media-offload'),
					'connected' => __('Connected.', 'adoovy-media-offload'),
					'last_check' => __('Last check:', 'adoovy-media-offload')
				]
			]);
		}

		if (smof_is_settings_page('media-overview')) {
			wp_enqueue_script('smof_bulkoffload', SMOF_URL . 'assets/js/smof_bulkoffload.js', [], SMOF_VERSION, true);
			wp_localize_script('smof_bulkoffload', 'smof_ajax_object', [
				'ajax_url' => admin_url('admin-ajax.php'),
				'bulk_offload_nonce' => wp_create_nonce('smof_bulk_offload')
			]);
		}


		wp_enqueue_style('smof_admin', SMOF_URL . 'assets/css/admin.css', [], SMOF_VERSION);

		// Enqueue RTL styles if needed
		if (is_rtl()) {
			wp_enqueue_style('smof_admin_rtl', SMOF_URL . 'assets/css/admin-rtl.css', ['smof_admin'], SMOF_VERSION);
		}
	}

	public function check_connection_ajax()
	{
		$current_time = current_time('d/m/Y - h:i A');
		$response_data = [
			'last_check' => $current_time
		];

		// Verify nonce
		if (!$this->verify_security_nonce('security_nonce', 'smof_test_connection')) {
			$response_data['message'] = __('Invalid nonce!', 'adoovy-media-offload');
			wp_send_json_error($response_data);
		}

		// Retrieve plugin settings
		$cloud_provider_key = $this->get_cloud_provider_key();

		if (empty($cloud_provider_key)) {
			$response_data['message'] = __('Invalid Cloud Provider!', 'adoovy-media-offload');
			wp_send_json_error($response_data);
		}

		try {
			$cloud_provider = $this->createCloudProvider($cloud_provider_key);
			if (!$cloud_provider) {
				throw new \Exception(esc_html__('Could not initialize cloud provider', 'adoovy-media-offload'));
			}

			$connection_result = $cloud_provider->checkConnection();

			// Always update last check time regardless of result
			update_option('smof_last_connection_check', $current_time);

			if ($connection_result) {
				$response_data['message'] = __('Connection successful!', 'adoovy-media-offload');
				wp_send_json_success($response_data);
			} else {
				$response_data['message'] = __('Connection failed!', 'adoovy-media-offload');
				wp_send_json_error($response_data, 401);
			}
		} catch (\Exception $e) {
			// Log error and update check time
			error_log('Adoovy Media Offload Connection Error: ' . $e->getMessage());
			update_option('smof_last_connection_check', $current_time);

			$response_data['message'] = sprintf(
				/* translators: %s: error message */
				__('Failed to establish a connection: %s', 'adoovy-media-offload'),
				esc_html($e->getMessage())
			);
			wp_send_json_error($response_data, 500);
		}
	}

	/**
	 * AJAX handler for saving general settings.
	 */
	public function save_general_settings_ajax()
	{
		// Verify nonce
		if (!$this->verify_security_nonce('security_nonce', 'smof_save_general_settings')) {
			wp_send_json_error([
				'message' => __('Invalid security token!', 'adoovy-media-offload')
			]);
		}

		// Check user capabilities
		if (!current_user_can('manage_options')) {
			wp_send_json_error([
				'message' => __('You do not have permission to perform this action.', 'adoovy-media-offload')
			]);
		}

		// Get the posted settings
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce verified above; the array is sanitized in sanitize_for_ajax().
		$settings = isset($_POST['smof_settings']) ? wp_unslash($_POST['smof_settings']) : [];

		try {
			// Sanitize using a direct validation approach for AJAX
			$sanitized_settings = $this->sanitize_for_ajax($settings);

			// Update the option
			update_option('smof_settings', $sanitized_settings);

			// Success
			wp_send_json_success([
				'message' => __('Settings saved successfully!', 'adoovy-media-offload')
			]);
		} catch (\Exception $e) {
			// Catch any validation errors and return them directly
			wp_send_json_error([
				'message' => $e->getMessage()
			]);
		}
	}

	/**
	 * Sanitize settings for AJAX calls (without using WordPress settings errors system)
	 *
	 * @param array $options
	 * @return array
	 * @throws \Exception
	 */
	private function sanitize_for_ajax($options)
	{
		if (!current_user_can('manage_options')) {
			throw new \Exception(esc_html__('You do not have permission to perform this action.', 'adoovy-media-offload'));
		}

		// Initialize sanitized options with defaults
		$sanitized = [
			'cloud_provider' => '',
			'retention_policy' => 0,
			'object_versioning' => 0,
			'path_prefix' => '',
			'mirror_delete' => 0,
			'path_prefix_active' => 0,
			'auto_offload_uploads' => 1
		];

		// Validate and sanitize cloud provider
		$sanitized['cloud_provider'] = $this->sanitizeCloudProvider($options);

		// Sanitize retention policy
		$sanitized['retention_policy'] = $this->sanitizeRetentionPolicy($options);

		// Sanitize object versioning
		$sanitized['object_versioning'] = $this->sanitizeObjectVersioning($options);

		// Sanitize path prefix
		$sanitized['path_prefix'] = $this->sanitizePathPrefix($options);

		// Sanitize mirror delete
		$sanitized['mirror_delete'] = isset($options['mirror_delete']) && (int) $options['mirror_delete'] === 1 ? 1 : 0;

		// Sanitize path prefix active
		$sanitized['path_prefix_active'] = isset($options['path_prefix_active']) && (int) $options['path_prefix_active'] === 1 ? 1 : 0;

		// Sanitize auto offload uploads
		$sanitized['auto_offload_uploads'] = isset($options['auto_offload_uploads']) && (int) $options['auto_offload_uploads'] === 1 ? 1 : 0;

		return $sanitized;
	}

	/**
	 * AJAX handler for saving credentials.
	 */
	public function save_credentials_ajax()
	{
		// Verify nonce
		if (!$this->verify_security_nonce('security_nonce', 'smof_save_credentials')) {
			wp_send_json_error([
				'message' => __('Invalid security token!', 'adoovy-media-offload')
			]);
		}

		// Check user capabilities
		if (!current_user_can('manage_options')) {
			wp_send_json_error([
				'message' => __('You do not have permission to perform this action.', 'adoovy-media-offload')
			]);
		}

		// Get the posted credentials
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce verified above; the array is sanitized in sanitize_credentials().
		$credentials = isset($_POST['smof_credentials']) ? wp_unslash($_POST['smof_credentials']) : [];

		// Sanitize using existing method
		$sanitized_credentials = $this->sanitize_credentials($credentials);

		// Update the option
		$updated = update_option('smof_credentials', $sanitized_credentials);

		// Success
		wp_send_json_success([
			'message' => __('Credentials saved successfully!', 'adoovy-media-offload')
		]);
	}

	/**
	 * AJAX handler for getting provider credentials HTML.
	 */
	public function get_provider_credentials_html_ajax()
	{
		// Verify nonce
		if (!$this->verify_security_nonce('security_nonce', 'smof_get_provider_credentials')) {
			wp_send_json_error([
				'message' => __('Invalid security token!', 'adoovy-media-offload')
			]);
		}

		// Check user capabilities
		if (!current_user_can('manage_options')) {
			wp_send_json_error([
				'message' => __('You do not have permission to perform this action.', 'adoovy-media-offload')
			]);
		}

		// Get the provider from POST
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified above.
		$provider_key = isset($_POST['provider']) ? sanitize_text_field(wp_unslash($_POST['provider'])) : '';

		if (empty($provider_key)) {
			wp_send_json_error([
				'message' => __('No provider specified.', 'adoovy-media-offload')
			]);
		}

		// Validate provider exists
		if (!array_key_exists($provider_key, $this->cloud_providers)) {
			wp_send_json_error([
				'message' => __('Invalid cloud provider.', 'adoovy-media-offload')
			]);
		}

		try {
			// Create an instance of the selected cloud provider
			$cloud_provider_instance = CloudProviderFactory::create($provider_key);

			// Capture the credentials field HTML
			ob_start();
			$cloud_provider_instance->credentialsField();
			$credentials_html = ob_get_clean();

			// Success - return the HTML
			wp_send_json_success([
				'html' => $credentials_html,
				'provider' => $provider_key
			]);
		} catch (\Exception $e) {
			wp_send_json_error([
				'message' => sprintf(
					/* translators: %s: error message */
					__('Failed to load credentials fields: %s', 'adoovy-media-offload'),
					esc_html($e->getMessage())
				)
			]);
		}
	}

	/**
	 * Verify the security nonce for AJAX requests.
	 *
	 * @return bool Whether the nonce is valid.
	 */
	private function verify_security_nonce($name, $action)
	{
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- This method reads the nonce value in order to verify it.
		$security_nonce = isset($_POST[$name]) ? sanitize_text_field(wp_unslash($_POST[$name])) : '';
		return wp_verify_nonce($security_nonce, $action);
	}

	// Prevent cloning of the instance
	private function __clone() {}

	// Prevent unserializing of the instance
	public function __wakeup() {}
}
