<?php

namespace XHGui\ServiceProvider;

use Pimple\Container;
use Pimple\ServiceProviderInterface;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Factory\AppFactory;
use XHGui\Routing\RouterUrlGenerator;
use XHGui\Util;

class SlimProvider implements ServiceProviderInterface
{
    /**
     * Create the Slim app
     */
    public function register(Container $c): void
    {
        $c['app'] = static function (Container $c) {
            if ($c['config']['timezone']) {
                date_default_timezone_set($c['config']['timezone']);
            }

            $container = $c instanceof ContainerInterface ? $c : null;
            $app = $container ? AppFactory::createFromContainer($container) : AppFactory::create();

            $app->addBodyParsingMiddleware();
            $app->addRoutingMiddleware();
            $app->add(function (ServerRequestInterface $request, RequestHandlerInterface $handler) use ($app, $c): ResponseInterface {
                $app->setBasePath($c['app.base_path']);

                return $handler->handle($request);
            });

            $displayErrorDetails = (bool)($c['config']['displayErrorDetails'] ?? false);
            $app->addErrorMiddleware($displayErrorDetails, true, true);

            return $app;
        };

        $c['environment'] = static fn() => $_SERVER;
        $c['url.generator'] = static fn(Container $container) => new RouterUrlGenerator(
            $container['app']->getRouteCollector()->getRouteParser()
        );
        $c['app.base_path'] = static fn(Container $container) => Util::getBasePath($container['environment']);
    }
}
