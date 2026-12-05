<?php

namespace XHGui\ServiceProvider;

use Pimple\Container;
use Pimple\ServiceProviderInterface;
use Psr\Container\ContainerInterface;
use Slim\App;
use Slim\Container as SlimContainer;
use Slim\Flash;
use Slim\Http\Uri;
use Slim\Views\Twig;
use XHGui\RequestProxy;
use XHGui\ResponseProxy;
use XHGui\Routing\RouterUrlGenerator;
use XHGui\Twig\TwigExtension;

class SlimProvider implements ServiceProviderInterface
{
    /**
     * Create the Slim app
     */
    public function register(Container $c): void
    {
        $c['app'] = function ($c) {
            if ($c['config']['timezone']) {
                date_default_timezone_set($c['config']['timezone']);
            }

            $app = new App($c['config']);
            $this->registerSlimContainer($app->getContainer());

            return $app;
        };
    }

    private function registerSlimContainer(ContainerInterface $container): void
    {
        $container['view.class'] = Twig::class;
        $container['view'] = static function (SlimContainer $container) {
            $view = new $container['view.class']($container['template_dir'], [
                'cache' => $container['cache_dir'],
            ]);

            $view->addExtension($container[TwigExtension::class]);

            // set global variables to templates
            $view['date_format'] = $container['date.format'];

            return $view;
        };

        // Having "null" here will make use of $_SESSION
        $container['flash.storage'] = null;
        $container['flash'] = static function ($container) {
            $storage = $container['flash.storage'];

            return new Flash\Messages($storage);
        };

        $container['url.generator'] = static fn(SlimContainer $container) => new RouterUrlGenerator($container->get('router'));
        $container['app.base_path'] = static fn(SlimContainer $container) => $container->get('request')->getUri()->getBasePath();

        $container[TwigExtension::class] = static function (SlimContainer $container) {
            $urlGenerator = $container->get('url.generator');
            $basePath = $container->get('app.base_path');
            $pathPrefix = $container->get('path.prefix');

            return new TwigExtension($urlGenerator, $basePath, $pathPrefix);
        };

        $container[Uri::class] = static function (SlimContainer $container) {
            $env = $container->get('environment');

            return Uri::createFromEnvironment($env);
        };

        $container['request.proxy'] = static fn(SlimContainer $container) => new RequestProxy($container['request']);
        $container['response.proxy'] = static fn(SlimContainer $container) => new ResponseProxy($container['response']);

        $container['response.final'] = static function (SlimContainer $container) {
            /** @var ResponseProxy $response */
            $response = $container['response.proxy'];

            return $response->getResponse();
        };
    }
}
