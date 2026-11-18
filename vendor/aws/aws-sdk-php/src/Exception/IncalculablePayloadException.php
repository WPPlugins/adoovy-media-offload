<?php

namespace SMOFVendor\Aws\Exception;

use SMOFVendor\Aws\HasMonitoringEventsTrait;
use SMOFVendor\Aws\MonitoringEventsInterface;
/** @internal */
class IncalculablePayloadException extends \RuntimeException implements MonitoringEventsInterface
{
    use HasMonitoringEventsTrait;
}
