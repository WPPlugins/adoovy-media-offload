<?php

namespace Smart_Media_Offload\Integrations;

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

use Smart_Media_Offload\Abstracts\S3_Provider;
use SMOFVendor\Aws\S3\S3Client;

class MinIO extends S3_Provider
{
    public $providerName = "Any S3‑Compatible Storage (MinIO, OVHcloud, ...)";

    public function __construct()
    {
        // Do nothing.
    }

    public function getProviderName()
    {
        // Get custom name from credentials, default to "MinIO" for backward compatibility
        $custom_name = smof_get_provider_credential('minio', 'name');
        if (!empty($custom_name)) {
            return $custom_name;
        }
        return $this->providerName;
    }

    public function getClient()
    {
        $endpoint = smof_get_provider_credential('minio', 'endpoint');
        if (!empty($endpoint)) {
            $endpoint = smof_normalize_url($endpoint);
        }

        $path_style = smof_get_provider_credential('minio', 'path_style_endpoint');
        $use_path_style = !empty($path_style) ? (bool) $path_style : false;

        return new S3Client([
            'version' => 'latest',
            'use_aws_shared_config_files' => false,
            'endpoint' => $endpoint,
            'region' => smof_get_provider_credential('minio', 'region') ?: 'us-east-1',
            'credentials' => [
                'key' => smof_get_provider_credential('minio', 'key'),
                'secret' => smof_get_provider_credential('minio', 'secret'),
            ],
            'use_path_style_endpoint' => $use_path_style,
            'retries' => 1
        ]);
    }

    public function getBucket()
    {
        $bucket = smof_get_provider_credential('minio', 'bucket');
        return !empty($bucket) ? $bucket : null;
    }

    public function getDomain()
    {
        $domain = '';
        $domain_value = smof_get_provider_credential('minio', 'domain');
        $bucket = $this->getBucket();
        
        // Check if user wants to append bucket to domain
        // Default to true for backward compatibility (when value is null/not set)
        $append_bucket = smof_get_provider_credential('minio', 'append_bucket_to_domain');
        $should_append_bucket = ($append_bucket === null || $append_bucket === '' || $append_bucket === 1 || $append_bucket === '1');
        
        if (!empty($domain_value)) {
            $normalized_url = smof_normalize_url($domain_value);
            if ($normalized_url) {
                if ($should_append_bucket && $bucket) {
                    $domain = trailingslashit($normalized_url) . trailingslashit($bucket);
                } else {
                    $domain = trailingslashit($normalized_url);
                }
            }
        }
        return apply_filters('smof_minio_domain', $domain);
    }

    public function getProviderDescription()
    {
        return __('Use this for any storage that supports the S3 API via a custom endpoint (e.g., MinIO, OVHcloud Object Storage, Scaleway, Linode, Vultr, IBM COS). Select this if your provider isn\'t listed separately.', 'adoovy-media-offload');
    }

    public function credentialsField()
    {
        $credentialFields = [
            [
                'name' => 'name',
                'label' => __('Provider Name', 'adoovy-media-offload'),
                'type' => 'text',
                'placeholder' => __('MinIO', 'adoovy-media-offload'),
                'default' => 'MinIO',
                'description' => __('A custom name to identify this cloud provider (e.g., MinIO, OVHcloud, Scaleway).', 'adoovy-media-offload')
            ],
            [
                'name' => 'key',
                'label' => __('Access Key ID', 'adoovy-media-offload'),
                'type' => 'text',
                'placeholder' => __('Your MinIO Access Key', 'adoovy-media-offload')
            ],
            [
                'name' => 'secret',
                'label' => __('Secret Access Key', 'adoovy-media-offload'),
                'type' => 'password',
                'placeholder' => __('Your MinIO Secret Key', 'adoovy-media-offload')
            ],
            [
                'name' => 'endpoint',
                'label' => __('S3 Endpoint URL', 'adoovy-media-offload'),
                'type' => 'text',
                'placeholder' => __('https://your-minio-server.com', 'adoovy-media-offload')
            ],
            [
                'name' => 'region',
                'label' => __('Region', 'adoovy-media-offload'),
                'type' => 'text',
                'placeholder' => __('us-east-1', 'adoovy-media-offload')
            ],
            [
                'name' => 'path_style_endpoint',
                'label' => __('Use Path-Style Endpoint', 'adoovy-media-offload'),
                'type' => 'checkbox',
                'description' => __('Enable this if your MinIO server requires path-style URLs (most self-hosted MinIO setups).', 'adoovy-media-offload')
            ],
            [
                'name' => 'bucket',
                'label' => __('Bucket Name', 'adoovy-media-offload'),
                'type' => 'text',
                'placeholder' => __('Your MinIO Bucket Name', 'adoovy-media-offload')
            ],
            [
                'name' => 'domain',
                'label' => __('Custom Domain (CDN URL)', 'adoovy-media-offload'),
                'type' => 'text',
                'placeholder' => __('https://media.yourdomain.com', 'adoovy-media-offload')
            ],
            [
                'name' => 'append_bucket_to_domain',
                'label' => __('Append Bucket Name to Domain', 'adoovy-media-offload'),
                'type' => 'checkbox',
                'default' => '1',
                'description' => __('Enable this to automatically append the bucket name to your custom domain URL (e.g., https://cdn.example.com/my-bucket/). Disable if your domain already points to the bucket or you\'re using a CDN with custom bucket routing.', 'adoovy-media-offload')
            ],
        ];

        echo wp_kses($this->getCredentialsFieldHTML($credentialFields, 'minio', $this->getProviderDescription()), smof_allowed_html());
    }
}
