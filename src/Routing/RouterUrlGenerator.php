<?php

namespace XHGui\Routing;

use Slim\Interfaces\RouterInterface;

final class RouterUrlGenerator implements UrlGenerator
{
    public function __construct(private RouterInterface $router)
    {
    }

    public function urlFor(string $name, array $params = [], array $query = []): string
    {
        return $this->router->urlFor($name, $params, $query);
    }
}
