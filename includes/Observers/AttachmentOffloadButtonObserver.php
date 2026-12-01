<?php

namespace Smart_Media_Offload\Observers;

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

use Smart_Media_Offload\Abstracts\S3_Provider;
use Smart_Media_Offload\Interfaces\ObserverInterface;
use Smart_Media_Offload\Traits\OffloaderTrait;

class AttachmentOffloadButtonObserver implements ObserverInterface
{
    use OffloaderTrait;

    /**
     * Cloud provider instance.
     *
     * @var S3_Provider
     */
    private S3_Provider $cloudProvider;

    /**
     * Constructor.
     *
     * @param S3_Provider $cloudProvider The cloud provider instance.
     */
    public function __construct(S3_Provider $cloudProvider)
    {
        $this->cloudProvider = $cloudProvider;
    }

    /**
     * Register the observer with WordPress hooks.
     *
     * @return void
     */
    public function register(): void
    {
        add_filter('attachment_fields_to_edit', [$this, 'run'], 10, 2);
        add_action('wp_ajax_smof_offload_single_attachment', [$this, 'handle_ajax_offload']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_scripts']);
    }

    /**
     * Add the "Offload Now" button to attachment fields.
     *
     * @param array    $form_fields The form fields for the attachment.
     * @param \WP_Post $post        The attachment post object.
     * @return array The modified form fields.
     */
    public function run(array $form_fields, \WP_Post $post): array
    {
        // Add the button if the attachment is not already offloaded
        // This includes both new attachments and those with failed offload attempts
        if (!$this->is_offloaded($post->ID)) {
            $buttonText = $this->has_errors($post->ID) ?
                __('Retry Offload', 'adoovy-media-offload') :
                __('Offload Now', 'adoovy-media-offload');

            $form_fields['smof_offload_button'] = [
                'label' => __('Cloud Offload:', 'adoovy-media-offload'),
                'input' => 'html',
                'html'  => $this->generateOffloadButtonHtml($post->ID, $buttonText),
            ];
        }

        return $form_fields;
    }

    /**
     * Generate the HTML for the "Offload Now" button.
     *
     * @param int $attachment_id The attachment ID.
     * @param string|null $button_text The text to display on the button.
     * @return string The generated HTML.
     */
    private function generateOffloadButtonHtml(int $attachment_id, ?string $button_text = null): string
    {
        $nonce = wp_create_nonce('smof_offload_single_' . $attachment_id);
        $button_text = $button_text ?: __('Offload Now', 'adoovy-media-offload');

        // Always use blue button style
        $button_style = 'background: #0073aa; color: white; border-color: #0073aa; min-width: 120px;';

        return sprintf(
            '<div style="min-height: 30px;">
                <div style="margin-bottom: 8px;">
                    <button type="button" class="button smof-offload-single-btn" 
                            data-attachment-id="%d" 
                            data-nonce="%s"
                            data-original-text="%s"
                            style="%s">
                        %s
                    </button>
                </div>
                <div class="smof-processing-indicator" style="display: none; align-items: center; gap: 8px; margin-top: 5px;">
                    <span class="spinner" style="visibility: visible; float: none; margin: 0;"></span>
                    <span style="color: #666; font-style: italic; font-size: 13px;">%s</span>
                </div>
                <div class="smof-offload-status" style="display: none; margin-top: 5px;"></div>
            </div>',
            esc_attr($attachment_id),
            esc_attr($nonce),
            esc_attr($button_text),
            esc_attr($button_style),
            esc_html($button_text),
            esc_html__('Uploading to cloud storage, please wait...', 'adoovy-media-offload')
        );
    }

    /**
     * Handle the Ajax request for offloading a single attachment.
     *
     * @return void
     */
    public function handle_ajax_offload(): void
    {
        // Verify the request
        if (!$this->verify_ajax_request()) {
            wp_send_json_error([
                'message' => __('Invalid request.', 'adoovy-media-offload')
            ]);
        }

        $attachment_id = isset($_POST['attachment_id']) ? absint(wp_unslash($_POST['attachment_id'])) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce is verified in verify_ajax_request() above.

        // Verify attachment exists and is not already offloaded
        if (!get_post($attachment_id) || $this->is_offloaded($attachment_id)) {
            wp_send_json_error([
                'message' => __('Invalid attachment or already offloaded.', 'adoovy-media-offload')
            ]);
        }

        try {
            // Use the existing CloudAttachmentUploader service
            $uploader = new \Smart_Media_Offload\Services\CloudAttachmentUploader($this->cloudProvider);
            $result = $uploader->uploadAttachment($attachment_id);

            if ($result) {
                wp_send_json_success([
                    'message' => __('Attachment successfully offloaded to cloud storage.', 'adoovy-media-offload'),
                    'attachment_id' => $attachment_id
                ]);
            } else {
                // Check for specific error messages
                $errors = get_post_meta($attachment_id, 'smof_error_log', true);
                $error_message = !empty($errors) ?
                    (is_array($errors) ? implode('; ', $errors) : $errors) :
                    __('Failed to offload attachment. Please try again.', 'adoovy-media-offload');

                wp_send_json_error([
                    'message' => $error_message
                ]);
            }
        } catch (\Exception $e) {
            wp_send_json_error([
                'message' => sprintf(
                    /* translators: %s: error message */
                    __('Error: %s', 'adoovy-media-offload'),
                    $e->getMessage()
                )
            ]);
        }
    }

    /**
     * Verify the Ajax request is valid.
     *
     * @return bool
     */
    private function verify_ajax_request(): bool
    {
        if (!current_user_can('upload_files')) {
            return false;
        }

        if (!isset($_POST['attachment_id']) || !isset($_POST['nonce'])) {
            return false;
        }

        $attachment_id = intval($_POST['attachment_id']);
        $nonce = sanitize_text_field(wp_unslash($_POST['nonce']));

        return wp_verify_nonce($nonce, 'smof_offload_single_' . $attachment_id);
    }

    /**
     * Enqueue scripts for the offload button functionality.
     *
     * @return void
     */
    public function enqueue_scripts(): void
    {
        if (!$this->is_media_page()) {
            return;
        }

        wp_enqueue_script(
            'smof-offload-button',
            SMOF_URL . 'assets/js/offload-button.js',
            ['jquery'],
            SMOF_VERSION,
            true
        );

        wp_localize_script('smof-offload-button', 'smofOffloadButton', [
            'processing'   => __('Processing...', 'adoovy-media-offload'),
            'networkError' => __('Network error. Please try again.', 'adoovy-media-offload'),
        ]);
    }

    /**
     * Check if we're on a media-related page.
     *
     * @return bool
     */
    private function is_media_page(): bool
    {
        $current_screen = get_current_screen();

        return $current_screen && (
            $current_screen->id === 'attachment' ||
            $current_screen->base === 'upload' ||
            $current_screen->base === 'media'
        );
    }
}
