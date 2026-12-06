<?php

namespace XHGui\Test;

use LazyProperty\LazyPropertiesTrait;
use MongoDB;
use Pimple\Container;
use Pimple\ServiceProviderInterface;
use Psr\Http\Message\ResponseInterface;
use Slim\App;
use Slim\Psr7\Environment;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Psr7\Factory\ServerRequestFactory;
use Slim\Psr7\Factory\UriFactory;
use Slim\Views\Twig;
use XHGui\AppContainer;
use XHGui\Application;
use XHGui\Controller;
use XHGui\RequestProxy;
use XHGui\Saver\SaverInterface;
use XHGui\Searcher\MongoSearcher;
use XHGui\Searcher\SearcherInterface;
use XHGui\Twig\TwigExtension;

trait LazyContainerProperties
{
    use LazyPropertiesTrait;

    /** @var AppContainer */
    protected $di;
    /** @var Controller\ImportController */
    protected $import;
    /** @var MongoSearcher */
    protected $mongo;
    /** @var MongoDB */
    protected $mongodb;
    /** @var RequestProxy */
    protected $request;
    /** @var ResponseInterface */
    protected $response;
    /** @var Controller\RunController */
    protected $runs;
    /** @var App */
    protected $app;
    /** @var array */
    protected $config;
    /** @var array */
    protected $env;
    /** @var TwigExtension */
    protected $ext;
    /** @var SearcherInterface */
    protected $searcher;
    /** @var SaverInterface */
    protected $saver;
    /** @var TwigView */
    protected $view;
    /** @var Controller\WatchController */
    protected $watches;

    protected function setupProperties(): void
    {
        $this->initLazyProperties([
            'di',
            'app',
            'config',
            'env',
            'ext',
            'import',
            'mongo',
            'mongodb',
            'request',
            'response',
            'runs',
            'saver',
            'searcher',
            'view',
            'watches',
        ]);
    }

    protected function getDi(): AppContainer
    {
        $app = new Application();
        $di = $app->getContainer();

        // Use a test databases
        // TODO: do the same for PDO. currently PDO uses DSN syntax and has too many variations
        $di['mongodb.database'] = 'test_xhgui';

        $di->register(new class($this) implements ServiceProviderInterface {
            public function __construct(private $ctx)
            {
            }

            public function register(Container $container): void
            {
                $container['view.class'] = TwigView::class;
                $container['flash.storage'] = [];
                $container['environment'] = (fn() => $this->ctx->getEnv());
            }
        });

        $app->boot();

        return $di;
    }

    protected function getApp()
    {
        return $this->di['app'];
    }

    protected function getConfig()
    {
        return $this->di['config'];
    }

    public function getEnv()
    {
        return $this->env ?? $this->env = Environment::mock();
    }

    protected function getExt()
    {
        return $this->di[TwigExtension::class];
    }

    protected function getImport()
    {
        return $this->di[Controller\ImportController::class];
    }

    protected function getMongo()
    {
        return $this->di['searcher.mongodb'];
    }

    protected function getMongoDb()
    {
        return $this->di[MongoDB::class];
    }

    protected function getRequest(): RequestProxy
    {
        $env = $this->env;
        $method = $env['REQUEST_METHOD'] ?? 'GET';
        $uri = (new UriFactory())->createFromGlobals($env);
        $request = (new ServerRequestFactory())->createServerRequest($method, $uri, $env);

        return new RequestProxy($request);
    }

    protected function getResponse(): ResponseInterface
    {
        return (new ResponseFactory())->createResponse();
    }

    protected function getSearcher()
    {
        return $this->di['searcher'];
    }

    protected function getRuns()
    {
        return $this->di[Controller\RunController::class];
    }

    protected function getSaver()
    {
        return $this->di['saver'];
    }

    protected function getView(): Twig
    {
        return $this->di['view'];
    }

    protected function getWatches()
    {
        return $this->di[Controller\WatchController::class];
    }
}
