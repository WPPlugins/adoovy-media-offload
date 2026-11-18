<?php

namespace Smart_Media_Offload\Integrations;

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

use Smart_Media_Offload\Abstracts\S3_Provider;
use SMOFVendor\Aws\S3\S3Client;

class Wasabi extends S3_Provider
{
    public $providerName = "Wasabi";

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
            'endpoint' => $this->getEndpoint(),
            'region' => $this->getRegion(),
            'use_path_style_endpoint' => true,
            'credentials' => [
                'key' => smof_get_provider_credential('wasabi', 'key'),
                'secret' => smof_get_provider_credential('wasabi', 'secret'),
            ],
        ]);
    }

    public function getBucket()
    {
        $bucket = smof_get_provider_credential('wasabi', 'bucket');
        return !empty($bucket) ? $bucket : null;
    }

    public function getDomain()
    {
        $domain = '';
        $domain_value = smof_get_provider_credential('wasabi', 'domain');
        if (!empty($domain_value)) {
            $normalized_url = smof_normalize_url($domain_value);
            $domain = $normalized_url ? trailingslashit($normalized_url) : '';
        }
        return apply_filters('smof_wasabi_domain', $domain);
    }

    private function getRegion(): string
    {
        return smof_get_provider_credential('wasabi', 'region') ?: 'us-east-1';
    }

    private function getEndpoint(): string
    {
        return sprintf(
            'https://s3.%swasabisys.com',
            ($region = $this->getRegion()) ? "{$region}." : ''
        );
    }

    public function credentialsField()
    {
        $credentialFields = [
            [
                'name' => 'key',
                'label' => __('Access Key ID', 'adoovy-media-offload'),
                'type' => 'text',
                'placeholder' => __('Your Wasabi Access Key', 'adoovy-media-offload')
            ],
            [
                'name' => 'secret',
                'label' => __('Secret Access Key', 'adoovy-media-offload'),
                'type' => 'password',
                'placeholder' => __('Your Wasabi Secret Key', 'adoovy-media-offload')
            ],
            [
                'name' => 'bucket',
                'label' => __('Bucket Name', 'adoovy-media-offload'),
                'type' => 'text',
                'placeholder' => __('Your Wasabi Bucket Name', 'adoovy-media-offload')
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

        echo wp_kses($this->getCredentialsFieldHTML($credentialFields, 'wasabi'), smof_allowed_html());
    }
}
