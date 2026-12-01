<?php

namespace Watchfulli\XClonerCore;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use BackblazeB2\ErrorHandler;
use BackblazeB2\Http\Client;
use Psr\Http\Message\StreamInterface;
use RuntimeException;

class Xcloner_Backblaze_Http_Client extends Client
{
    public function guzzleRequest($method, $uri = null, array $options = [], $asJson = true)
    {
        $sink = $options['sink'] ?? null;
        if ($asJson || !$sink instanceof StreamInterface) {
            return parent::guzzleRequest($method, $uri, $options, $asJson);
        }

        // The SDK ignores the response body when SaveAs is supplied. Do not copy it into a string.
        $options['http_errors'] = false;
        $options['decode_content'] = false;
        $response = $this->request($method, $uri, $options);
        if ($response->getStatusCode() !== 200) {
            ErrorHandler::handleErrorResponse($response);
        }

        $length = $response->getHeaderLine('Content-Length');
        if (!ctype_digit($length) || $sink->getSize() !== (int) $length) {
            throw new RuntimeException('Backblaze download is incomplete or its size could not be verified.');
        }

        return null;
    }
}
