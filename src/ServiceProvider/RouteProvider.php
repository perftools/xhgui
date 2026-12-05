<?php

namespace XHGui\ServiceProvider;

use Pimple\Container;
use Pimple\ServiceProviderInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\App;
use XHGui\Controller;
use XHGui\RequestProxy as Request;

class RouteProvider implements ServiceProviderInterface
{
    public function register(Container $di): void
    {
        $this->registerRoutes($di, $di['app']);
        $this->registerControllers($di);
    }

    private function registerRoutes(Container $di, App $app): void
    {
        /**
         * Wrap PSR-7 ServerRequestInterface with RequestProxy and forward PSR-7 ResponseInterface
         */
        $wrap = static fn(callable $handler) =>
            function (ServerRequestInterface $request, ResponseInterface $response) use ($handler, $di): ResponseInterface {
                return $handler($di, new Request($request), $response);
            };

        // Profile Runs routes
        $app->get('/', $wrap(function ($di, Request $request, ResponseInterface $response): ResponseInterface {
            /** @var Controller\RunController $controller */
            $controller = $di[Controller\RunController::class];

            // The list changes whenever new profiles are recorded.
            // Generally avoid caching, but allow re-use in browser's bfcache
            // and by cache proxies for concurrent requests.
            // https://github.com/perftools/xhgui/issues/261
            $response = $response->withHeader('Cache-Control', 'public, max-age=0');

            return $controller->index($request, $response);
        }))->setName('home');

        $app->get('/run/view', $wrap(function ($di, Request $request, ResponseInterface $response): ResponseInterface {
            // Permalink views to a specific run are meant to be public and immutable.
            // But limit the cache to only a short period of time (enough to allow
            // handling of abuse or other stampedes). This way we don't have to
            // deal with any kind of purging system for when profiles are deleted,
            // or for after XHGui itself is upgraded and static assets may be
            // incompatible etc.
            // https://github.com/perftools/xhgui/issues/261
            $response = $response->withHeader('Cache-Control', 'public, max-age=0');

            /** @var Controller\RunController $controller */
            $controller = $di[Controller\RunController::class];

            return $controller->view($request, $response);
        }))->setName('run.view');

        $app->get('/run/delete', $wrap(function ($di, Request $request, ResponseInterface $response): ResponseInterface {
            /** @var Controller\RunController $controller */
            $controller = $di[Controller\RunController::class];

            return $controller->deleteForm($request, $response);
        }))->setName('run.delete.form');

        $app->post('/run/delete', $wrap(function ($di, Request $request, ResponseInterface $response): ResponseInterface {
            /** @var Controller\RunController $controller */
            $controller = $di[Controller\RunController::class];

            return $controller->deleteSubmit($request, $response);
        }))->setName('run.delete.submit');

        $app->get('/run/delete_all', $wrap(function ($di, Request $request, ResponseInterface $response): ResponseInterface {
            /** @var Controller\RunController $controller */
            $controller = $di[Controller\RunController::class];

            return $controller->deleteAllForm($response);
        }))->setName('run.deleteAll.form');

        $app->post('/run/delete_all', $wrap(function ($di, Request $request, ResponseInterface $response): ResponseInterface {
            /** @var Controller\RunController $controller */
            $controller = $di[Controller\RunController::class];

            return $controller->deleteAllSubmit($response);
        }))->setName('run.deleteAll.submit');

        $app->get('/url/view', $wrap(function ($di, Request $request, ResponseInterface $response): ResponseInterface {
            /** @var Controller\RunController $controller */
            $controller = $di[Controller\RunController::class];

            return $controller->url($request, $response);
        }))->setName('url.view');

        $app->get('/run/compare', $wrap(function ($di, Request $request, ResponseInterface $response): ResponseInterface {
            /** @var Controller\RunController $controller */
            $controller = $di[Controller\RunController::class];

            return $controller->compare($request, $response);
        }))->setName('run.compare');

        $app->get('/run/symbol', $wrap(function ($di, Request $request, ResponseInterface $response): ResponseInterface {
            /** @var Controller\RunController $controller */
            $controller = $di[Controller\RunController::class];

            return $controller->symbol($request, $response);
        }))->setName('run.symbol');

        $app->get('/run/symbol/short', $wrap(function ($di, Request $request, ResponseInterface $response): ResponseInterface {
            /** @var Controller\RunController $controller */
            $controller = $di[Controller\RunController::class];

            return $controller->symbolShort($request, $response);
        }))->setName('run.symbol-short');

        $app->get('/run/callgraph', $wrap(function ($di, Request $request, ResponseInterface $response): ResponseInterface {
            /** @var Controller\RunController $controller */
            $controller = $di[Controller\RunController::class];

            return $controller->callgraph($request, $response);
        }))->setName('run.callgraph');

        $app->get('/run/callgraph/data', $wrap(function ($di, Request $request, ResponseInterface $response): ResponseInterface {
            /** @var Controller\RunController $controller */
            $controller = $di[Controller\RunController::class];

            return $controller->callgraphData($request, $response);
        }))->setName('run.callgraph.data');

        $app->get('/run/callgraph/dot', $wrap(function ($di, Request $request, ResponseInterface $response): ResponseInterface {
            /** @var Controller\RunController $controller */
            $controller = $di[Controller\RunController::class];

            return $controller->callgraphDataDot($request, $response);
        }))->setName('run.callgraph.dot');

        // Import route
        $app->post('/run/import', $wrap(function ($di, Request $request, ResponseInterface $response): ResponseInterface {
            /** @var Controller\ImportController $controller */
            $controller = $di[Controller\ImportController::class];

            return $controller->import($request, $response);
        }))->setName('run.import');

        // Watch function routes.
        $app->get('/watch', $wrap(function ($di, Request $request, ResponseInterface $response): ResponseInterface {
            /** @var Controller\WatchController $controller */
            $controller = $di[Controller\WatchController::class];

            return $controller->get($response);
        }))->setName('watch.list');

        $app->post('/watch', $wrap(function ($di, Request $request, ResponseInterface $response): ResponseInterface {
            /** @var Controller\WatchController $controller */
            $controller = $di[Controller\WatchController::class];

            return $controller->post($request, $response);
        }))->setName('watch.save');

        // Custom report routes.
        $app->get('/custom', $wrap(function ($di, Request $request, ResponseInterface $response): ResponseInterface {
            /** @var Controller\CustomController $controller */
            $controller = $di[Controller\CustomController::class];

            return $controller->get($response);
        }))->setName('custom.view');

        $app->get('/custom/help', $wrap(function ($di, Request $request, ResponseInterface $response): ResponseInterface {
            /** @var Controller\CustomController $controller */
            $controller = $di[Controller\CustomController::class];

            return $controller->help($request, $response);
        }))->setName('custom.help');

        $app->post('/custom/query', $wrap(function ($di, Request $request, ResponseInterface $response): ResponseInterface {
            /** @var Controller\CustomController $controller */
            $controller = $di[Controller\CustomController::class];

            return $controller->query($request, $response);
        }))->setName('custom.query');

        // Waterfall routes
        $app->get('/waterfall', $wrap(function ($di, Request $request, ResponseInterface $response): ResponseInterface {
            /** @var Controller\WaterfallController $controller */
            $controller = $di[Controller\WaterfallController::class];

            return $controller->index($request, $response);
        }))->setName('waterfall.list');

        $app->get('/waterfall/data', $wrap(function ($di, Request $request, ResponseInterface $response): ResponseInterface {
            /** @var Controller\WaterfallController $controller */
            $controller = $di[Controller\WaterfallController::class];

            return $controller->query($request, $response);
        }))->setName('waterfall.data');

        // Metrics
        $app->get('/metrics', $wrap(function ($di, Request $request, ResponseInterface $response): ResponseInterface {
            /** @var Controller\MetricsController $controller */
            $controller = $di[Controller\MetricsController::class];

            return $controller->metrics($response);
        }))->setName('metrics');
    }

    private function registerControllers(Container $app): void
    {
        $app[Controller\WatchController::class] = $app->factory(static fn($app) => new Controller\WatchController($app, $app['searcher']));
        $app[Controller\RunController::class] = $app->factory(static fn($app) => new Controller\RunController($app, $app['searcher']));
        $app[Controller\CustomController::class] = $app->factory(static fn($app) => new Controller\CustomController($app, $app['searcher']));
        $app[Controller\WaterfallController::class] = $app->factory(static fn($app) => new Controller\WaterfallController($app, $app['searcher']));
        $app[Controller\ImportController::class] = $app->factory(static fn($app) => new Controller\ImportController($app, $app['saver'], $app['config']['upload.token']));
        $app[Controller\MetricsController::class] = $app->factory(static fn($app) => new Controller\MetricsController($app, $app['searcher']));
    }
}
