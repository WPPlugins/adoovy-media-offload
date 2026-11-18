<?php

namespace SMOFVendor\Aws\ClientSideMonitoring;

use SMOFVendor\Aws\CommandInterface;
use SMOFVendor\Aws\Exception\AwsException;
use SMOFVendor\Aws\ResultInterface;
use SMOFVendor\GuzzleHttp\Psr7\Request;
use SMOFVendor\Psr\Http\Message\RequestInterface;
/**
 * @internal
 */
interface MonitoringMiddlewareInterface
{
    /**
     * Data for event properties to be sent to the monitoring agent.
     *
     * @param RequestInterface $request
     * @return array
     */
    public static function getRequestData(RequestInterface $request);
    /**
     * Data for event properties to be sent to the monitoring agent.
     *
     * @param ResultInterface|AwsException|\Exception $klass
     * @return array
     */
    public static function getResponseData($klass);
    public function __invoke(CommandInterface $cmd, RequestInterface $request);
}
