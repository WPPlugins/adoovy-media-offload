<?php

namespace SMOFVendor\Aws\Api\Parser;

use SMOFVendor\Aws\Api\Service;
use SMOFVendor\Aws\Api\StructureShape;
use SMOFVendor\Aws\CommandInterface;
use SMOFVendor\Aws\ResultInterface;
use SMOFVendor\Psr\Http\Message\ResponseInterface;
use SMOFVendor\Psr\Http\Message\StreamInterface;
/**
 * @internal
 */
abstract class AbstractParser
{
    /** @var \Aws\Api\Service Representation of the service API*/
    protected $api;
    /** @var callable */
    protected $parser;
    /**
     * @param Service $api Service description.
     */
    public function __construct(Service $api)
    {
        $this->api = $api;
    }
    /**
     * @param CommandInterface  $command  Command that was executed.
     * @param ResponseInterface $response Response that was received.
     *
     * @return ResultInterface
     */
    public abstract function __invoke(CommandInterface $command, ResponseInterface $response);
    public abstract function parseMemberFromStream(StreamInterface $stream, StructureShape $member, $response);
}
