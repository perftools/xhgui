<?php

namespace XHGui;

use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamInterface;

/**
 * Class making it convenient to access request parameters
 */
class RequestProxy
{
    public function __construct(private ServerRequestInterface $request)
    {
    }

    public function getQueryParams(): array
    {
        return $this->request->getQueryParams();
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->request->getQueryParams()[$key] ?? $default;
    }

    public function post(string $key, mixed $default = null): mixed
    {
        $postParams = $this->request->getParsedBody();
        if (is_array($postParams) && isset($postParams[$key])) {
            return $postParams[$key];
        }
        if (is_object($postParams) && property_exists($postParams, $key)) {
            return $postParams->$key;
        }

        return $default;
    }

    public function getBody(): StreamInterface
    {
        return $this->request->getBody();
    }

    public function getContentLength(): ?int
    {
        $header = $this->request->getHeader('Content-Length');

        return $header ? (int)$header[0] : null;
    }
}
