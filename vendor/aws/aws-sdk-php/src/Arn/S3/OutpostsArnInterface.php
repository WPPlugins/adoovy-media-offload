<?php

namespace SMOFVendor\Aws\Arn\S3;

use SMOFVendor\Aws\Arn\ArnInterface;
/**
 * @internal
 */
interface OutpostsArnInterface extends ArnInterface
{
    public function getOutpostId();
}
