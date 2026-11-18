<?php

namespace Smart_Media_Offload\Integrations;

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

use Smart_Media_Offload\Abstracts\S3_Provider;
use SMOFVendor\Aws\S3\S3Client;

class Cloudflare_R2 extends S3_Provider
{
	public $providerName = "Cloudflare R2";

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
		$endpoint = smof_get_provider_credential('cloudflare_r2', 'endpoint');
		if (!empty($endpoint)) {
			$endpoint = smof_normalize_url($endpoint);
		}

		return new S3Client([
			'version' => 'latest',
			'use_aws_shared_config_files' => false,
			'endpoint' => $endpoint,
			'region' => smof_get_provider_credential('cloudflare_r2', 'region') ?: 'us-east-1',
			'credentials' => [
				'key' => smof_get_provider_credential('cloudflare_r2', 'key'),
				'secret' => smof_get_provider_credential('cloudflare_r2', 'secret'),
			]
		]);
	}

	public function getBucket()
	{
		$bucket = smof_get_provider_credential('cloudflare_r2', 'bucket');
		return !empty($bucket) ? $bucket : null;
	}

	public function getDomain()
	{
		$domain = '';
		$domain_value = smof_get_provider_credential('cloudflare_r2', 'domain');
		if (!empty($domain_value)) {
			$normalized_url = smof_normalize_url($domain_value);
			$domain = $normalized_url ? trailingslashit($normalized_url) : '';
		}
		return apply_filters('smof_cloudflare_r2_domain', $domain);
	}

	public function credentialsField()
	{
		$credentialFields = [
			[
				'name' => 'key',
				'label' => __('Access Key ID', 'adoovy-media-offload'),
				'type' => 'text',
				'placeholder' => __('Your Cloudflare R2 Access Key', 'adoovy-media-offload')
			],
			[
				'name' => 'secret',
				'label' => __('Secret Access Key', 'adoovy-media-offload'),
				'type' => 'password',
				'placeholder' => __('Your Cloudflare R2 Secret Key', 'adoovy-media-offload')
			],
			[
				'name' => 'endpoint',
				'label' => __('Endpoint URL', 'adoovy-media-offload'),
				'type' => 'text',
				'placeholder' => __('https://your-account-id.r2.cloudflarestorage.com', 'adoovy-media-offload')
			],
			[
				'name' => 'bucket',
				'label' => __('Bucket Name', 'adoovy-media-offload'),
				'type' => 'text',
				'placeholder' => __('Your Cloudflare R2 Bucket Name', 'adoovy-media-offload')
			],
			[
				'name' => 'domain',
				'label' => __('Custom Domain (CDN URL)', 'adoovy-media-offload'),
				'type' => 'text',
				'placeholder' => __('https://media.yourdomain.com', 'adoovy-media-offload')
			],
		];

		echo wp_kses($this->getCredentialsFieldHTML($credentialFields, 'cloudflare_r2'), smof_allowed_html());
	}
}
