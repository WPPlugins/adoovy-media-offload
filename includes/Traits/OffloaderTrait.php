<?php

namespace Smart_Media_Offload\Traits;

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

trait OffloaderTrait
{
    /**
     * Get the path prefix for offloaded files.
     *
     * @return string The sanitized path prefix or an empty string if not active.
     */
    private function get_path_prefix(): string
    {
        $settings = get_option('smof_settings', []);
        $prefix_active = $settings['path_prefix_active'] ?? false;
        $path_prefix = $settings['path_prefix'] ?? '';

        if (!$prefix_active || empty($path_prefix)) {
            return '';
        }

        return trailingslashit(smof_sanitize_path($path_prefix));
    }

    private function get_object_version($attachment_id)
    {
        // Check if we already have a version for this attachment
        $existing_version = get_post_meta($attachment_id, 'smof_object_version', true);
        if ($existing_version) {
            return trailingslashit($existing_version);
        }

        $smof_settings = get_option('smof_settings');
        $object_versioning = isset($smof_settings['object_versioning']) ? $smof_settings['object_versioning'] : '0';

        // If versioning is not enabled, return an empty string
        if (!$object_versioning) {
            return '';
        }

        // Generate a new version
        if (!smof_is_media_organized_by_year_month()) {
            $new_version = gmdate("YmdHis");
        } else {
            $new_version = gmdate("dHis");
        }

        // Save the new version in post meta
        update_post_meta($attachment_id, 'smof_object_version', $new_version);

        return trailingslashit($new_version);
    }

    public function get_attachment_subdir($attachment_id)
    {
        // Check if already offlaoded, return smof_path 
        if ($this->is_offloaded($attachment_id)) {
            return get_post_meta($attachment_id, 'smof_path', true);
        }

        $object_version = $this->get_object_version($attachment_id);
        $path_prefix = $this->get_path_prefix();

        $metadata = wp_get_attachment_metadata($attachment_id);
        $file_path = get_attached_file($attachment_id);

        // For images, use the metadata 'file' if available
        if (isset($metadata['file'])) {
            $dirname = smof_is_media_organized_by_year_month() ? trailingslashit(dirname($metadata['file'])) : "";
            return  $path_prefix . $dirname . $object_version;
        }

        // For non-images, extract the year/month structure from the file path
        $upload_dir = wp_upload_dir();
        $base_dir = $upload_dir['basedir'];

        // Remove the base upload directory from the file path
        $relative_path = str_replace($base_dir . '/', '', $file_path);

        // Extract the year/month
        $path_parts = explode('/', trim($relative_path, '/'), 3);

        $response = '';
        if (count($path_parts) >= 2 && is_numeric($path_parts[0]) && is_numeric($path_parts[1])) {
            $response = trailingslashit($path_parts[0] . '/' . $path_parts[1]);
        }

        // Fallback: return empty string if we can't determine the structure
        return $path_prefix . $response . $object_version;
    }

    private function uniqueMetaDataSizes($sizes)
    {
        $uniqueSizes = [];
        $dimensionMap = [];

        foreach ($sizes as $name => $sizeInfo) {
            // Some metadata entries do not include filesize; treat as 0 to avoid PHP warnings.
            $sizeInfo['filesize'] = isset($sizeInfo['filesize']) ? (int) $sizeInfo['filesize'] : 0;
            $dimension = $sizeInfo['width'] . 'x' . $sizeInfo['height'];

            if (!isset($dimensionMap[$dimension])) {
                $dimensionMap[$dimension] = $name;
                $uniqueSizes[$name] = $sizeInfo;
            } else {
                // If this size has a larger filesize, replace the existing one
                $existingName = $dimensionMap[$dimension];
                if ($sizeInfo['filesize'] > $uniqueSizes[$existingName]['filesize']) {
                    unset($uniqueSizes[$existingName]);
                    $dimensionMap[$dimension] = $name;
                    $uniqueSizes[$name] = $sizeInfo;
                }
            }
        }

        return $uniqueSizes;
    }

    private function is_offloaded($post_id)
    {
        return (bool)get_post_meta($post_id, 'smof_offloaded', true);
    }

    /**
     * Check if an attachment has offload errors.
     *
     * @param int $attachment_id The attachment ID.
     * @return bool True if there are errors, false otherwise.
     */
    private function has_errors(int $attachment_id): bool
    {
        $errors = get_post_meta($attachment_id, 'smof_error_log', true);
        return !empty($errors);
    }

    private function shouldDeleteLocal()
    {
        $settings = get_option('smof_settings');
        $retention_policy = isset($settings['retention_policy']) ? $settings['retention_policy'] : '0';

        // Ensure the value is a string and convert it to an integer
        return intval((string)$retention_policy);
    }

    private function shouldDeleteCloudFiles($post)
    {
        $smof_settings = get_option('smof_settings');
        $mirror_delete = false;
        if (isset($smof_settings['mirror_delete'])) {
            $mirror_delete = $smof_settings['mirror_delete'] == '1';
        }

        return $mirror_delete && $post->post_type === 'attachment' && $this->is_offloaded($post->ID);
    }

    /**
     * Get all files from a size data entry, including sources for Modern Image Formats.
     *
     * @param array $sizeData The size data array from metadata.
     * @return array Array of unique file names.
     */
    private function getFilesFromSizeData(array $sizeData): array
    {
        $files = [];
        
        // Add the primary file
        if (!empty($sizeData['file'])) {
            $files[] = $sizeData['file'];
        }
        
        // Add files from sources array (Modern Image Formats support)
        if (!empty($sizeData['sources']) && is_array($sizeData['sources'])) {
            foreach ($sizeData['sources'] as $source) {
                if (!empty($source['file']) && !in_array($source['file'], $files, true)) {
                    $files[] = $source['file'];
                }
            }
        }
        
        return $files;
    }

    /**
     * Get root-level source files from metadata (Modern Image Formats support).
     *
     * @param array $metadata The attachment metadata.
     * @return array Array of additional source file names (excluding the main file).
     */
    private function getRootSourceFiles(array $metadata): array
    {
        $files = [];
        
        if (!empty($metadata['sources']) && is_array($metadata['sources'])) {
            $mainFile = $metadata['file'] ?? '';
            foreach ($metadata['sources'] as $source) {
                if (!empty($source['file']) && $source['file'] !== $mainFile) {
                    $files[] = $source['file'];
                }
            }
        }
        
        return $files;
    }
}
