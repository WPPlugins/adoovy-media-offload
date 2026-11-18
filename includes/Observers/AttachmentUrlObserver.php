<?php

namespace Smart_Media_Offload\Observers;

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

use Smart_Media_Offload\Abstracts\S3_Provider;
use Smart_Media_Offload\Interfaces\ObserverInterface;
use Smart_Media_Offload\Traits\OffloaderTrait;

class AttachmentUrlObserver implements ObserverInterface
{
    use OffloaderTrait;

    /**
     * @var S3_Provider
     */
    private S3_Provider $cloudProvider;

    /**
     * Constructor.
     *
     * @param S3_Provider $cloudProvider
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
        add_filter('wp_get_attachment_url', [$this, 'run'], 10, 2);
    }

    /**
     * Modify the attachment URL if the media is offloaded.
     *
     * @param string $url      The original URL.
     * @param int    $post_id  The attachment ID.
     * @return string          The modified URL.
     */
    public function run(string $url, int $post_id): string
    {
        if (! $this->is_offloaded($post_id)) {
            return $url;
        }

        $domain = $this->cloudProvider->getDomain();
        if (empty($domain)) {
            // No custom domain provided, keep the original URL untouched.
            return $url;
        }

        $subDir = $this->get_attachment_subdir($post_id);
        return rtrim($domain, '/') . '/' . ltrim($subDir, '/') . basename($url);
    }
}
