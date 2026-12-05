<?php

namespace XHGui\ServiceProvider;

use Pimple\Container;
use Pimple\ServiceProviderInterface;
use Slim\App;
use Slim\Container as SlimContainer;
use Slim\Http\Uri;
use XHGui\Routing\RouterUrlGenerator;
use XHGui\Util;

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

        $c['environment'] = static fn() => $_SERVER;
        $c['url.generator'] = static fn(Container $container) => new RouterUrlGenerator(
            $container['app']->getContainer()->get('router')
        );
        $c['app.base_path'] = static fn(Container $container) => Util::getBasePath($container['environment']);
    }

    private function registerSlimContainer(SlimContainer $container): void
    {
        $container[Uri::class] = static function (SlimContainer $container) {
            $env = $container->get('environment');

            return Uri::createFromEnvironment($env);
        };
    }
}
