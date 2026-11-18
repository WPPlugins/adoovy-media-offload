<?php

namespace SMOFVendor\Aws;

use SMOFVendor\Psr\Http\Message\ResponseInterface;
/** @internal */
interface ResponseContainerInterface
{
    /**
     * Get the received HTTP response if any.
     *
     * @return ResponseInterface|null
     */
    public function getResponse();
}
