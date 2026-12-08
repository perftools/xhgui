<?php

namespace XHGui\Routing;

interface UrlGenerator
{
    public function urlFor(string $name, array $params = [], array $query = []): string;
}
