<?php

namespace Smart_Media_Offload\Factories;

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

use Smart_Media_Offload\Integrations\AmazonS3;
use Smart_Media_Offload\Integrations\BackblazeB2;
use Smart_Media_Offload\Integrations\Cloudflare_R2;
use Smart_Media_Offload\Integrations\DigitalOceanSpaces;
use Smart_Media_Offload\Integrations\MinIO;
use Smart_Media_Offload\Integrations\Wasabi;
use Smart_Media_Offload\Abstracts\S3_Provider;
use Exception;

class CloudProviderFactory
{
    /**
     * List of available cloud providers.
     *
     * @var array
     */
    private static array $cloud_providers = [
        'aws_s3'        => [
            'name'  => 'Amazon S3',
            'class' => AmazonS3::class,
        ],
        'cloudflare_r2' => [
            'name'  => 'Cloudflare R2',
            'class' => Cloudflare_R2::class,
        ],
        'backblaze_b2'  => [
            'name'  => 'Backblaze B2',
            'class' => BackblazeB2::class,
        ],
        'digitalocean'  => [
            'name'  => 'DigitalOcean Spaces',
            'class' => DigitalOceanSpaces::class,
        ],
        'wasabi'        => [
            'name'  => 'Wasabi',
            'class' => Wasabi::class,
        ],
        'minio'         => [
            'name'  => 'Any S3‑Compatible Storage (MinIO, OVHcloud, ...)',
            'class' => MinIO::class,
        ],
    ];

    /**
     * Create an instance of the selected cloud provider.
     *
     * @param string $provider_key The key representing the cloud provider.
     * @return S3_Provider An instance of the cloud provider class.
     * @throws Exception If the provider key is unsupported.
     */
    public static function create(string $provider_key): S3_Provider
    {
        if (!isset(self::$cloud_providers[$provider_key])) {
            throw new Exception(esc_html("Unsupported cloud provider: {$provider_key}"));
        }

        $provider_class = self::$cloud_providers[$provider_key]['class'];

        if (!class_exists($provider_class)) {
            throw new Exception(esc_html("Cloud provider class does not exist: {$provider_class}"));
        }

        return new $provider_class();
    }

    /**
     * Get the list of available cloud providers.
     *
     * @return array The list of cloud providers with keys and names.
     */
    public static function getAvailableProviders(): array
    {
        /**
         * Filters the list of available cloud providers.
         *
         * This filter allows other plugins or themes to add, remove, or modify
         * the cloud providers supported by Adoovy Media Offload.
         *
         * @param array $cloud_providers The array of cloud provider configurations.
         * @return array The filtered array of cloud providers.
         */
        return apply_filters('smof_cloud_providers', self::$cloud_providers);
    }
}
