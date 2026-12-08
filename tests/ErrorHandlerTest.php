<?php

namespace XHGui\Test;

use Psr\Log\AbstractLogger;
use RuntimeException;
use Slim\CallableResolver;
use Slim\Exception\HttpInternalServerErrorException;
use Slim\Exception\HttpNotFoundException;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Psr7\Factory\ServerRequestFactory;
use XHGui\ErrorHandler;

class ErrorHandlerTest extends TestCase
{
    public function testClientErrorsAreNotLogged(): void
    {
        $logger = $this->createLogger();
        $handler = new ErrorHandler(new CallableResolver(), new ResponseFactory(), $logger);
        $request = (new ServerRequestFactory())->createServerRequest('GET', 'http://localhost/missing');

        $response = $handler($request, new HttpNotFoundException($request), false, true, true);

        $this->assertSame(404, $response->getStatusCode());
        $this->assertCount(0, $logger->records);
    }

    public function testServerErrorsAreLogged(): void
    {
        $logger = $this->createLogger();
        $handler = new ErrorHandler(new CallableResolver(), new ResponseFactory(), $logger);
        $request = (new ServerRequestFactory())->createServerRequest('GET', 'http://localhost/boom');

        $response = $handler($request, new RuntimeException('boom'), false, true, true);

        $this->assertSame(500, $response->getStatusCode());
        $this->assertCount(1, $logger->records);
    }

    public function testHttpServerErrorsAreLogged(): void
    {
        $logger = $this->createLogger();
        $handler = new ErrorHandler(new CallableResolver(), new ResponseFactory(), $logger);
        $request = (new ServerRequestFactory())->createServerRequest('GET', 'http://localhost/boom');

        $response = $handler($request, new HttpInternalServerErrorException($request), false, true, true);

        $this->assertSame(500, $response->getStatusCode());
        $this->assertCount(1, $logger->records);
    }

    private function createLogger(): AbstractLogger
    {
        return new class extends AbstractLogger {
            public array $records = [];

            public function log($level, $message, array $context = []): void
            {
                $this->records[] = [(string)$level, (string)$message];
            }
        };
    }
}
