<?php

namespace Smart_Media_Offload\Admin;

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

use \Exception;

class MediaOverview
{
    private static $instance = null;

    private function __construct()
    {
        $this->register();
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    private function register()
    {
        add_action('admin_menu', [$this, 'add_menu']);
        add_action('admin_init', [$this, 'initialize']);
        add_action('wp_ajax_smof_download_errors_csv', array($this, 'handle_download_errors_csv'));
    }

    public function initialize()
    {
        $this->add_media_overview_fields();
        $this->add_media_overview_sections();
    }

    public function add_menu()
    {
        add_submenu_page(
            'smof',
            __('Media Overview', 'adoovy-media-offload'),
            __('Media Overview', 'adoovy-media-offload'),
            'manage_options',
            'smof_media_overview',
            [$this, 'media_overview_page_view']
        );
    }

    public function media_overview_page_view()
    {
        smof_get_view('admin/media_overview');
    }

    private function add_media_overview_sections()
    {
        add_settings_section(
            'media_overview',
            __('Media Library Overview', 'adoovy-media-offload'),
            function () {
                echo '<p>' . esc_attr__('Get a comprehensive overview of all media files in your WordPress library. Easily identify any files that haven’t been offloaded to the Cloud and offload them in bulk.', 'adoovy-media-offload') . '</p></div>';
            },
            'smof_media_overview',
            [
                'before_section' => '<div class="smof-section smof-media-overview"><div class="smof-section-header">',
                'after_section' => '</div>',
            ]
        );

        add_settings_section(
            'media_bulk_offload',
            __('Bulk Offload', 'adoovy-media-offload'),
            function () {
                echo '<p>' . esc_html__('Bulk offload your unoffloaded media files to cloud storage. This process frees up your server storage and boosts your website\'s performance in one go!', 'adoovy-media-offload') . '</p></div>';
            },
            'smof_media_overview',
            [
                'before_section' => '<div class="smof-section smof-media-overview"><div class="smof-section-header">',
                'after_section' => '</div>',
            ]
        );
    }

    private function add_media_overview_fields()
    {
        add_settings_field(
            'total_media_files',
            __('Total Media Files', 'adoovy-media-offload'),
            [$this, 'total_media_files_field'],
            'smof_media_overview',
            'media_overview',
            [
                'class' => 'smof-field smof-non-offloaded-media',
            ]
        );

        add_settings_field(
            'offloaded_media',
            __('Offloaded Media', 'adoovy-media-offload'),
            [$this, 'offloaded_media_field'],
            'smof_media_overview',
            'media_overview',
            [
                'class' => 'smof-field smof-non-offloaded-media',
            ]
        );

        add_settings_field(
            'non_offloaded_media',
            __('Non-Offloaded Media', 'adoovy-media-offload'),
            [$this, 'non_offloaded_media_field'],
            'smof_media_overview',
            'media_overview',
            [
                'class' => 'smof-field smof-non-offloaded-media',
            ]
        );

        add_settings_field(
            'offload_errors',
            __('Offload Errors', 'adoovy-media-offload'),
            [$this, 'offload_errors_field'],
            'smof_media_overview',
            'media_overview',
            [
                'class' => 'smof-field smof-non-offloaded-media',
            ]
        );

        add_settings_field(
            'bulk_offload_media',
            __('Bulk Offload Existing Media', 'adoovy-media-offload'),
            [$this, 'bulk_offload_media_field'],
            'smof_media_overview',
            'media_bulk_offload',
            [
                'class' => 'smof-field smof-bulk-offload-media',
            ]
        );
    }

    public function total_media_files_field()
    {
        $total_attachments = wp_count_attachments();
        $total_count = array_sum((array) $total_attachments);

        echo '<p class="smof-stat">';
        echo '<span class="smof-stat-number">' . esc_html(number_format_i18n($total_count)) . ' </span>';
        echo '<span class="smof-stat-label">' . esc_html__('Media Attachments', 'adoovy-media-offload') . '</span>';
        echo '</p>';
        echo '<p class="description">' . esc_html__('Total number of media files stored on your server.', 'adoovy-media-offload') . '</p>';
    }

    public function offloaded_media_field()
    {
        $offloaded_count = smof_get_offloaded_media_items_count();

        echo '<p class="smof-stat">';
        echo '<span class="smof-stat-number">' . esc_html(number_format_i18n($offloaded_count)) . ' </span>';
        echo '<span class="smof-stat-label">' . esc_html__('Media Attachments', 'adoovy-media-offload') . '</span>';
        echo '</p>';
        echo '<p class="description">' . esc_html__('Number of media files successfully moved to cloud storage.', 'adoovy-media-offload') . '</p>';
    }

    public function non_offloaded_media_field()
    {
        $non_offloaded_count = smof_get_unoffloaded_media_items_count();

        echo '<p class="smof-stat">';
        echo '<span class="smof-stat-number">' . esc_html(number_format_i18n($non_offloaded_count)) . ' </span>';
        if ($non_offloaded_count === 0) {
            echo '<span class="smof-stat-label">' . esc_html__('Media Attachments', 'adoovy-media-offload') . '</span>';
        } elseif ($non_offloaded_count === 1) {
            echo '<span class="smof-stat-label">' . esc_html__('Media Attachment', 'adoovy-media-offload') . '</span>';
        } else {
            echo '<span class="smof-stat-label">' . esc_html__('Media Attachments', 'adoovy-media-offload') . '</span>';
        }
        echo '</p>';

        if ($non_offloaded_count === 0) {
            echo '<p class="description">' . esc_html__('Great job! All your media files are offloaded to cloud storage.', 'adoovy-media-offload') . '</p>';
        } elseif ($non_offloaded_count === 1) {
            echo '<p class="description">' . esc_html__('There is 1 media file still stored on your local server.', 'adoovy-media-offload') . '</p>';
            echo '<p class="description">' . esc_html__('This file can be offloaded to free up local storage space.', 'adoovy-media-offload') . '</p>';
        } else {
            echo '<p class="description">' . esc_html__('These files can be offloaded to free up local storage space.', 'adoovy-media-offload') . '</p>';
        }
    }

    public function offload_errors_field()
    {
        $attachments_with_errors = $this->get_attachments_with_errors();
        $count = count($attachments_with_errors);

        $nonce = wp_create_nonce('smof_download_errors_csv');
        $download_url = admin_url('admin-ajax.php?action=smof_download_errors_csv&nonce=' . $nonce);

        echo '<p>' . esc_html__('Number of attachments with errors:', 'adoovy-media-offload') . ' <strong>' . esc_html($count) . '</strong></p>';

        if ($count > 0) {
            echo '<p><a href="' . esc_url($download_url) . '" class="button button-secondary">' . esc_html__('Download Errors CSV', 'adoovy-media-offload') . '</a></p>';
        }
    }

    private function get_attachments_with_errors()
    {
        global $wpdb;
        $meta_key = 'smof_error_log';

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Simple lookup of attachments that have an error log.
        return $wpdb->get_col(
            $wpdb->prepare(
                "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s",
                $meta_key
            )
        );
    }

    /**
     * Build one CSV line (same quoting rules as PHP's fputcsv()).
     *
     * @param array $fields Field values.
     * @return string CSV line terminated by a newline.
     */
    private function build_csv_line(array $fields): string
    {
        $cells = array();
        foreach ($fields as $field) {
            $field = (string) $field;
            if (preg_match('/[,"\\\\\n\r\t ]/', $field)) {
                $field = '"' . str_replace('"', '""', $field) . '"';
            }
            $cells[] = $field;
        }
        return implode(',', $cells) . "\n";
    }

    public function handle_download_errors_csv()
    {
        try {
            if (!current_user_can('manage_options')) {
                throw new Exception('You do not have sufficient permissions to access this page.');
            }

            if (!check_admin_referer('smof_download_errors_csv', 'nonce')) {
                throw new Exception('Invalid nonce. Please try again.');
            }

            $attachments_with_errors = $this->get_attachments_with_errors();

            if (empty($attachments_with_errors)) {
                throw new Exception('No attachments with errors found.');
            }

            header('Content-Type: text/csv');
            header('Content-Disposition: attachment; filename="smof_errors.csv"');

            echo $this->build_csv_line(array('Attachment ID', 'Attachment Title', 'Errors')); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSV download, not HTML output.

            foreach ($attachments_with_errors as $attachment_id) {
                $attachment = get_post($attachment_id);
                if (!$attachment) {
                    continue; // Skip if attachment doesn't exist
                }
                $errors = get_post_meta($attachment_id, 'smof_error_log', true);
                $errors_string = is_array($errors) ? implode("; \n", $errors) : $errors;

                $csv_line = $this->build_csv_line(array(
                    $attachment_id,
                    $attachment->post_title,
                    $errors_string
                ));
                echo $csv_line; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSV download, not HTML output.
            }

            exit;
        } catch (Exception $e) {
            status_header(500);
            wp_die('Error generating CSV: ' . esc_html($e->getMessage()), 'Error', array('response' => 500));
        }
    }


    public function bulk_offload_media_field()
    {
        // WP CLI Notice
        echo '<div class="smof-cli-notice">';
        echo '<p class="smof-cli-notice__title"><strong>💡 ' . esc_html__('Use WP CLI for Large Operations', 'adoovy-media-offload') . '</strong></p>';
        echo '<p class="smof-cli-notice__text">' . esc_html__('For sites with hundreds or thousands of media files, our WP CLI command offers superior performance and control:', 'adoovy-media-offload') . '</p>';
        echo '<p class="smof-cli-notice__code"><code>wp smof offload</code></p>';
        echo '</div>';

        echo '<p class="description"><strong>' . esc_html__('Note:', 'adoovy-media-offload') . '</strong> ';
        echo esc_html__('This web-based bulk offload supports up to 50 media attachments. For larger operations with hundreds or thousands of files, we recommend using WP CLI commands which provide better performance and reliability for large-scale operations.', 'adoovy-media-offload') . '</p><br />';

        $bulk_offload_data = smof_get_bulk_offload_data();
        $count = smof_get_unoffloaded_media_items_count();
        $is_offloading = $bulk_offload_data['status'] === 'processing';
        $progress = ($is_offloading && $bulk_offload_data['total'] > 0) ? ($bulk_offload_data['processed'] / $bulk_offload_data['total']) * 100 : 0;

        if ($count > 0 || $is_offloading) {
            if (!$is_offloading) {
                echo '<p>' . esc_html(
                    sprintf(
                        /* translators: %d: number of media files still stored on the server */
                        _n(
                            'You have %d file still stored on your server.',
                            'You have %d files still stored on your server.',
                            $count,
                            'adoovy-media-offload'
                        ),
                        $count
                    )
                ) . '</p>';
                echo '<p class="description">' . esc_html__('Offload them to cloud storage now to free up space and enhance your website\'s performance.', 'adoovy-media-offload') . '</p>';
                echo '<button type="button" id="smof-bulk-offload-button" class="button">' . esc_html__('Offload Now', 'adoovy-media-offload') . '</button>';
            }

            $display_style = $is_offloading ? 'block' : 'none';
            $progress_width = $is_offloading ? $progress : 0;
            $progress_text = $is_offloading ? round($progress) . '%' : '0%';
            if ($is_offloading && $bulk_offload_data['total'] == 0) {
                $progress_text = __('Preparing...', 'adoovy-media-offload');
            }

            $progress_status = $is_offloading ? 'processing' : 'idle';
            // When not actively offloading, use the current unoffloaded count as an estimate
            // so the UI can show "0 of N" immediately on start (before the first AJAX response).
            $processed = $is_offloading ? ($bulk_offload_data['processed'] ?? 0) : 0;
            $total = $is_offloading ? ($bulk_offload_data['total'] ?? 0) : $count;

            echo '<div id="progress-container" style="display: ' . esc_attr($display_style) . '; margin-top: 20px;" data-status="' . esc_attr($progress_status) . '" data-total-estimate="' . esc_attr($count) . '">';
            echo '<p id="smof-progress-title">' .
                wp_kses(
                    sprintf(
                        /* translators: 1: number of files processed so far, 2: total number of files to offload */
                        __('Offloading media files to cloud storage (%1$s of %2$s)', 'adoovy-media-offload'),
                        '<span id="processed-count">' . esc_html($processed) . '</span>',
                        '<span id="total-count">' . esc_html($total) . '</span>'
                    ),
                    array('span' => array('id' => true))
                ) .
                '</p>';
            echo '<div class="smof-progress-bar-container">';
            printf('<div id="smof-offload-progress" style="width: %.1f%%;"></div>', esc_html($progress_width));
            echo '</div>';
            printf('<p id="smof-progress-text">%s</p>', esc_html($progress_text));
            $cancel_flag = get_option("smof_bulk_offload_cancelled");
            $bg_cancelled = absint(get_site_option('smof_bulk_offload_media_process_status', 0)) === 1;

            if (!$cancel_flag || !$bg_cancelled) {
                echo '<button type="button" id="smof-bulk-offload-cancel-button" class="button">' . esc_html__('Cancel', 'adoovy-media-offload') . '</button>';
            } else {
                echo '<p>' . esc_html__('Canceling the bulk offload process…', 'adoovy-media-offload') . '</p>';
            }
            echo '</div>';
        } else {
            echo '<p>' . esc_html__('All media files are currently stored in the cloud.', 'adoovy-media-offload') . '</p>';
        }
    }
}
