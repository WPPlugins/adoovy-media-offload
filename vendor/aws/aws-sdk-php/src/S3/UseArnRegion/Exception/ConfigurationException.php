<?php

namespace SMOFVendor\Aws\S3\UseArnRegion\Exception;

use SMOFVendor\Aws\HasMonitoringEventsTrait;
use SMOFVendor\Aws\MonitoringEventsInterface;
/**
 * Represents an error interacting with configuration for S3's UseArnRegion
 * @internal
 */
class ConfigurationException extends \RuntimeException implements MonitoringEventsInterface
{
    use HasMonitoringEventsTrait;
}
