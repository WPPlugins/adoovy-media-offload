<?php

namespace SMOFVendor\Aws\Arn\S3;

use SMOFVendor\Aws\Arn\ArnInterface;
/**
 * @internal
 */
interface BucketArnInterface extends ArnInterface
{
    public function getBucketName();
}
