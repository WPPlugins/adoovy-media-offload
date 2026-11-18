<?php

namespace Smart_Media_Offload\Integrations;

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

use Smart_Media_Offload\Abstracts\S3_Provider;
use SMOFVendor\Aws\S3\S3Client;

class AmazonS3 extends S3_Provider
{
    public $providerName = "Amazon S3";

    public function __construct()
    {
        // Do nothing.
    }

    public function getProviderName()
    {
        return $this->providerName;
    }

    public function getClient()
    {
        return new S3Client([
            'version' => 'latest',
            'use_aws_shared_config_files' => false,
            'region' => smof_get_provider_credential('aws', 'region') ?: 'us-east-1',
            'credentials' => [
                'key' => smof_get_provider_credential('aws', 'key'),
                'secret' => smof_get_provider_credential('aws', 'secret'),
            ]
        ]);
    }

    public function getBucket()
    {
        $bucket = smof_get_provider_credential('aws', 'bucket');
        return !empty($bucket) ? $bucket : null;
    }

    public function getDomain()
    {
        $domain = '';
        $domain_value = smof_get_provider_credential('aws', 'domain');
        if (!empty($domain_value)) {
            $normalized_url = smof_normalize_url($domain_value);
            $domain = $normalized_url ? trailingslashit($normalized_url) : '';
        }
        return apply_filters('smof_aws_domain', $domain);
    }

    public function credentialsField()
    {
        $credentialFields = [
            [
                'name' => 'key',
                'label' => __('Access Key ID', 'adoovy-media-offload'),
                'type' => 'text',
                'placeholder' => __('Your AWS Access Key', 'adoovy-media-offload')
            ],
            [
                'name' => 'secret',
                'label' => __('Secret Access Key', 'adoovy-media-offload'),
                'type' => 'password',
                'placeholder' => __('Your AWS Secret Key', 'adoovy-media-offload')
            ],
            [
                'name' => 'bucket',
                'label' => __('Bucket Name', 'adoovy-media-offload'),
                'type' => 'text',
                'placeholder' => __('Your S3 Bucket Name', 'adoovy-media-offload')
            ],
            [
                'name' => 'region',
                'label' => __('Region', 'adoovy-media-offload'),
                'type' => 'text',
                'placeholder' => __('us-east-1', 'adoovy-media-offload')
            ],
            [
                'name' => 'domain',
                'label' => __('Custom Domain (CDN URL)', 'adoovy-media-offload'),
                'type' => 'text',
                'placeholder' => __('https://media.yourdomain.com', 'adoovy-media-offload')
            ],
        ];

        echo wp_kses($this->getCredentialsFieldHTML($credentialFields, 'aws'), smof_allowed_html());
    }
}
