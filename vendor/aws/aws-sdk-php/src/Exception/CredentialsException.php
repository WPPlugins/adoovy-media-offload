<?php

namespace SMOFVendor\Aws\Exception;

use SMOFVendor\Aws\HasMonitoringEventsTrait;
use SMOFVendor\Aws\MonitoringEventsInterface;
/** @internal */
class CredentialsException extends \RuntimeException implements MonitoringEventsInterface
{
    use HasMonitoringEventsTrait;
}
