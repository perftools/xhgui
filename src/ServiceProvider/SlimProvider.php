<?php

namespace XHGui\ServiceProvider;

use Pimple\Container;
use Pimple\ServiceProviderInterface;
use Slim\App;
use XHGui\Routing\RouterUrlGenerator;
use XHGui\Util;

class SlimProvider implements ServiceProviderInterface
{
    /**
     * Create the Slim app
     */
    public function register(Container $c): void
    {
        $c['app'] = static function ($c) {
            if ($c['config']['timezone']) {
                date_default_timezone_set($c['config']['timezone']);
            }

            return new App($c['config']);
        };

        $c['environment'] = static fn() => $_SERVER;
        $c['url.generator'] = static fn(Container $container) => new RouterUrlGenerator(
            $container['app']->getContainer()->get('router')
        );
        $c['app.base_path'] = static fn(Container $container) => Util::getBasePath($container['environment']);
    }
}
