<?php

namespace SMOFVendor\Aws\Handler\GuzzleV5;

use SMOFVendor\GuzzleHttp\Stream\StreamDecoratorTrait;
use SMOFVendor\GuzzleHttp\Stream\StreamInterface as GuzzleStreamInterface;
use SMOFVendor\Psr\Http\Message\StreamInterface as Psr7StreamInterface;
/**
 * Adapts a Guzzle 5 Stream to a PSR-7 Stream.
 *
 * @codeCoverageIgnore
 * @internal
 */
class PsrStream implements Psr7StreamInterface
{
    use StreamDecoratorTrait;
    /** @var GuzzleStreamInterface */
    private $stream;
    public function __construct(GuzzleStreamInterface $stream)
    {
        $this->stream = $stream;
    }
    public function rewind()
    {
        $this->stream->seek(0);
    }
    public function getContents()
    {
        return $this->stream->getContents();
    }
}
