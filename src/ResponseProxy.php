<?php

namespace XHGui;

use Psr\Http\Message\ResponseInterface;

/**
 * Class dealing with Response being immutable
 */
class ResponseProxy
{
    public function __construct(private ResponseInterface $response)
    {
    }

    public function setHeader(string $name, string|array $value): self
    {
        $this->response = $this->response->withHeader($name, $value);

        return $this;
    }

    public function setStatus(int $code): self
    {
        $this->response = $this->response->withStatus($code);

        return $this;
    }

    public function redirect(string $url, int $status = 302): self
    {
        $this->response = $this->response
            ->withHeader('Location', $url)
            ->withStatus($status);

        return $this;
    }

    public function getResponse(): ResponseInterface
    {
        return $this->response;
    }

    public function write(string $data): self
    {
        $this->response->getBody()->write($data);

        return $this;
    }

    public function writeJson(mixed $data): self
    {
        $this->response->getBody()->write(json_encode($data));

        return $this;
    }
}
