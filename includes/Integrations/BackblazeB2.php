<?php

namespace Smart_Media_Offload\Integrations;

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

use Smart_Media_Offload\Abstracts\S3_Provider;
use SMOFVendor\Aws\S3\S3Client;

class BackblazeB2 extends S3_Provider
{
	public $providerName = "Backblaze B2";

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
		$endpoint = smof_get_provider_credential('backblaze_b2', 'endpoint');
		if (!empty($endpoint)) {
			$endpoint = smof_normalize_url($endpoint);
		}

		return new S3Client([
			'version' => 'latest',
			'use_aws_shared_config_files' => false,
			'endpoint' => $endpoint,
			'region' => smof_get_provider_credential('backblaze_b2', 'region') ?: 'us-west-004',
			'credentials' => [
				'key' => smof_get_provider_credential('backblaze_b2', 'key'),
				'secret' => smof_get_provider_credential('backblaze_b2', 'secret'),
			],
			'retries' => 1
		]);
	}

	public function getBucket()
	{
		$bucket = smof_get_provider_credential('backblaze_b2', 'bucket');
		return !empty($bucket) ? $bucket : null;
	}

	public function getDomain()
	{
		$domain = '';
		$domain_value = smof_get_provider_credential('backblaze_b2', 'domain');
		if (!empty($domain_value)) {
			$normalized_url = smof_normalize_url($domain_value);
			$domain = $normalized_url ? trailingslashit($normalized_url) : '';
		}
		return apply_filters('smof_backblaze_b2_domain', $domain);
	}

	public function credentialsField()
	{
		$credentialFields = [
			[
				'name' => 'key',
				'label' => __('Application Key ID', 'adoovy-media-offload'),
				'type' => 'text',
				'placeholder' => __('Your Backblaze B2 Application Key ID', 'adoovy-media-offload')
			],
			[
				'name' => 'secret',
				'label' => __('Application Key', 'adoovy-media-offload'),
				'type' => 'password',
				'placeholder' => __('Your Backblaze B2 Application Key', 'adoovy-media-offload')
			],
			[
				'name' => 'endpoint',
				'label' => __('S3 Endpoint URL', 'adoovy-media-offload'),
				'type' => 'text',
				'placeholder' => __('https://s3.us-west-004.backblazeb2.com', 'adoovy-media-offload')
			],
			[
				'name' => 'region',
				'label' => __('Region', 'adoovy-media-offload'),
				'type' => 'text',
				'placeholder' => __('us-west-004', 'adoovy-media-offload')
			],
			[
				'name' => 'bucket',
				'label' => __('Bucket Name', 'adoovy-media-offload'),
				'type' => 'text',
				'placeholder' => __('Your Backblaze B2 Bucket Name', 'adoovy-media-offload')
			],
			[
				'name' => 'domain',
				'label' => __('Custom Domain (CDN URL)', 'adoovy-media-offload'),
				'type' => 'text',
				'placeholder' => __('https://media.yourdomain.com', 'adoovy-media-offload')
			],
		];

		echo wp_kses($this->getCredentialsFieldHTML($credentialFields, 'backblaze_b2'), smof_allowed_html());
	}
}

