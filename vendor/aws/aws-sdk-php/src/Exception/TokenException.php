<?php

namespace SMOFVendor\Aws\Exception;

use SMOFVendor\Aws\HasMonitoringEventsTrait;
use SMOFVendor\Aws\MonitoringEventsInterface;
/** @internal */
class TokenException extends \RuntimeException implements MonitoringEventsInterface
{
    use HasMonitoringEventsTrait;
}
