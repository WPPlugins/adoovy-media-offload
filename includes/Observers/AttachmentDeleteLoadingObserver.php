<?php

namespace Smart_Media_Offload\Observers;

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

use Smart_Media_Offload\Interfaces\ObserverInterface;

/**
 * Adds a “Deleting…” loading indicator to Media Library list + grid views.
 */
class AttachmentDeleteLoadingObserver implements ObserverInterface
{
    public function register(): void
    {
        add_action('admin_enqueue_scripts', [$this, 'enqueueAssets']);
    }

    /**
     * @param mixed $hook Current admin page hook (may be empty in some contexts).
     */
    public function enqueueAssets($hook = ''): void
    {
        // Ensure hook is a valid string (some page builders may not pass this parameter)
        if (!is_string($hook) || $hook !== 'upload.php') {
            return;
        }

        wp_enqueue_style(
            'smof-attachment-delete-loading',
            $this->getAssetUrl('css/attachment-delete-loading.css'),
            [],
            $this->getAssetVersion('css/attachment-delete-loading.css')
        );

        wp_enqueue_script(
            'smof-attachment-delete-loading',
            $this->getAssetUrl('js/attachment-delete-loading.js'),
            ['jquery', 'media-views'],
            $this->getAssetVersion('js/attachment-delete-loading.js'),
            true
        );

        wp_localize_script('smof-attachment-delete-loading', 'smofDeleteLoading', [
            'i18n' => [
                'deleting' => __('Deleting…', 'adoovy-media-offload'),
            ],
        ]);
    }

    private function getAssetUrl(string $path): string
    {
        return plugins_url('assets/' . $path, dirname(__DIR__, 2) . '/adoovy-media-offload.php');
    }

    private function getAssetVersion(string $path): string
    {
        $file = dirname(__DIR__, 2) . '/assets/' . $path;
        if (file_exists($file)) {
            return (string) filemtime($file);
        }
        return defined('SMOF_VERSION') ? (string) constant('SMOF_VERSION') : '1.0.0';
    }
}


