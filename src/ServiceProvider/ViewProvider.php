<?php

namespace XHGui\ServiceProvider;

use Pimple\Container;
use Pimple\ServiceProviderInterface;
use Slim\Flash;
use Slim\Views\Twig;
use Twig\Loader\FilesystemLoader;
use XHGui\Twig\TwigExtension;

class ViewProvider implements ServiceProviderInterface
{
    public function register(Container $c): void
    {
        $c['view.class'] = Twig::class;
        $c['view'] = static function (Container $container) {
            $config = $container['config'];
            $loader = new FilesystemLoader($config['template_dir']);
            $view = new $container['view.class']($loader, [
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

        $c[TwigExtension::class] = static function (Container $container) {
            $urlGenerator = $container['url.generator'];
            $basePath = $container['app.base_path'];
            $pathPrefix = $container['config']['path.prefix'];

            return new TwigExtension($urlGenerator, $basePath, $pathPrefix);
        };
    }
}
