<?php

namespace XHGui\Routing;

use Slim\Interfaces\RouteParserInterface;

final class RouterUrlGenerator implements UrlGenerator
{
    public function __construct(private RouteParserInterface $routeParser)
    {
    }

    public function urlFor(string $name, array $params = [], array $query = []): string
    {
        return $this->routeParser->urlFor($name, $params, $query);
    }
}
