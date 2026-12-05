<?php

namespace XHGui\ServiceProvider;

use Pimple\Container;
use Pimple\ServiceProviderInterface;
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

        $c['view.class'] = Twig::class;
        $c['view'] = static function (Container $container) {
            $config = $container['config'];
            $view = new $container['view.class']($config['template_dir'], [
                'cache' => $config['cache_dir'],
            ]);

            $view->addExtension($container[TwigExtension::class]);

            // set global variables to templates
            $view['date_format'] = $config['date.format'];

            return $view;
        };

        // Having "null" here will make use of $_SESSION
        $c['flash.storage'] = null;
        $c['flash'] = static function (Container $container) {
            $storage = $container['flash.storage'];

            return new Flash\Messages($storage);
        };

        $c['url.generator'] = static fn(Container $container) => new RouterUrlGenerator(
            $container['app']->getContainer()->get('router')
        );
        $c['app.base_path'] = static fn(Container $container) => $container['app']->getContainer()
            ->get('request')
            ->getUri()
            ->getBasePath();

        $c[TwigExtension::class] = static function (Container $container) {
            $urlGenerator = $container['url.generator'];
            $basePath = $container['app.base_path'];
            $pathPrefix = $container['config']['path.prefix'];

            return new TwigExtension($urlGenerator, $basePath, $pathPrefix);
        };

        $c['response'] = static fn(Container $container) => $container['app']->getContainer()->get('response');
        $c['response.proxy'] = static fn(Container $container) => $container['app']->getContainer()->get('response.proxy');
    }

    private function registerSlimContainer(SlimContainer $container): void
    {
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
