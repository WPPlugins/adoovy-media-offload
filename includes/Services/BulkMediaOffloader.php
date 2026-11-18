<?php

namespace Smart_Media_Offload\Services;

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

use Smart_Media_Offload\Services\CloudAttachmentUploader;
use Smart_Media_Offload\Abstracts\S3_Provider;
use Smart_Media_Offload\Abstracts\WP_Background_Processing\WP_Background_Process;

class BulkMediaOffloader extends WP_Background_Process
{
    protected $prefix = 'smof';
    protected $action = 'bulk_offload_media_process';

    private CloudAttachmentUploader $cloudAttachmentUploader;

    public function __construct(S3_Provider $cloudProvider)
    {
        parent::__construct();
        $this->cloudAttachmentUploader = new CloudAttachmentUploader($cloudProvider);
    }

    protected function task($item)
    {
        try {
            // Log the start of processing
            error_log("SMOF: Processing attachment ID {$item}");

            // $item is the attachment ID
            $result = $this->cloudAttachmentUploader->uploadAttachment($item);

            // Log the result
            error_log("SMOF: Processed attachment ID {$item}, result: " . ($result ? 'success' : 'failed'));

            // Update the processed count
            $this->update_processed_count($result);

            return false;
        } catch (\Exception $e) {
            // Log the error
            error_log("SMOF Bulk Offload Error (ID: {$item}): " . $e->getMessage());

            // Mark as processed with error
            $this->update_processed_count(false);

            // Add error to attachment meta
            update_post_meta($item, 'smof_error_log', $e->getMessage());

            return false; // Move on to the next item rather than retrying
        }
    }

    protected function complete()
    {
        parent::complete();
        smof_update_bulk_offload_data(['status' => 'completed']);

        // Clear any stale cancel flag on normal completion.
        delete_option('smof_bulk_offload_cancelled');
    }

    public function update_processed_count($result_status)
    {
        $bulk_offload_data = smof_get_bulk_offload_data();
        $processed_count = $bulk_offload_data['processed'];
        $processed_count++;
        $errors = $bulk_offload_data['errors'] ?? 0;

        if ($result_status !== true) {
            $errors++;
        }

        smof_update_bulk_offload_data([
            'processed' => $processed_count,
            'total' => $bulk_offload_data['total'],
            'status' => $bulk_offload_data['status'],
            'errors' => $errors,
        ]);
    }

    public function get_identifier()
    {
        return $this->identifier;
    }
}
