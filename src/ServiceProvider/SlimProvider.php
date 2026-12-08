<?php

namespace XHGui\ServiceProvider;

use Pimple\Container;
use Pimple\ServiceProviderInterface;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\CallableResolver;
use Slim\Factory\AppFactory;
use Slim\Psr7\Factory\ResponseFactory;
use XHGui\ErrorHandler;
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
            $errorMiddleware = $app->addErrorMiddleware($displayErrorDetails, true, true);
            $errorMiddleware->setDefaultErrorHandler(
                new ErrorHandler(new CallableResolver($c), new ResponseFactory())
            );

            return $app;
        };

        $c['environment'] = static fn() => $_SERVER;
        $c['url.generator'] = static fn(Container $container) => new RouterUrlGenerator(
            $container['app']->getRouteCollector()->getRouteParser()
        );
        $c['app.base_path'] = static fn(Container $container) => Util::getBasePath($container['environment']);
    }
}
