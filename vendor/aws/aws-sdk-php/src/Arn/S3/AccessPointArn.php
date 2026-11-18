<?php

namespace SMOFVendor\Aws\Arn\S3;

use SMOFVendor\Aws\Arn\AccessPointArn as BaseAccessPointArn;
use SMOFVendor\Aws\Arn\AccessPointArnInterface;
use SMOFVendor\Aws\Arn\ArnInterface;
use SMOFVendor\Aws\Arn\Exception\InvalidArnException;
/**
 * @internal
 */
class AccessPointArn extends BaseAccessPointArn implements AccessPointArnInterface
{
    /**
     * Validation specific to AccessPointArn
     *
     * @param array $data
     */
    public static function validate(array $data)
    {
        parent::validate($data);
        if ($data['service'] !== 's3') {
            throw new InvalidArnException("The 3rd component of an S3 access" . " point ARN represents the region and must be 's3'.");
        }
    }
}
