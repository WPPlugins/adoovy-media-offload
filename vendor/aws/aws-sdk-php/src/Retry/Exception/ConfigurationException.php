<?php

namespace SMOFVendor\Aws\Retry\Exception;

use SMOFVendor\Aws\HasMonitoringEventsTrait;
use SMOFVendor\Aws\MonitoringEventsInterface;
/**
 * Represents an error interacting with retry configuration
 * @internal
 */
class ConfigurationException extends \RuntimeException implements MonitoringEventsInterface
{
    use HasMonitoringEventsTrait;
}
