<?php

namespace XHGui\Test;

use Psr\Http\Message\ServerRequestInterface;
use Slim\Psr7\Factory\ServerRequestFactory;
use Slim\Psr7\Factory\UriFactory;
use XHGui\RequestProxy;
use XHGui\Saver\SaverInterface;

abstract class TestCase extends \PHPUnit\Framework\TestCase
{
    use LazyContainerProperties;

    public function setUp(): void
    {
        $this->setupProperties();
    }

    /**
     * Load a fixture into the database.
     */
    protected function importFixture(SaverInterface $saver, string $fileName = 'normalized.json'): void
    {
        foreach ($this->loadFixture($fileName) as $record) {
            $saver->save($record, $record['_id'] ?? null);
        }
    }

    protected function loadFixture(string $fileName): array
    {
        $file = __DIR__ . '/fixtures/' . $fileName;
        $this->assertFileExists($file);
        $data = json_decode(file_get_contents($file), true);
        $this->assertNotEmpty($data);

        return $data;
    }

    private function createServerRequest(): ServerRequestInterface
    {
        $env = $this->env;
        $method = $env['REQUEST_METHOD'] ?? 'GET';
        $uri = (new UriFactory())->createFromGlobals($env);

        return (new ServerRequestFactory())->createServerRequest($method, $uri, $env);
    }

    protected function createRequest(array $query): RequestProxy
    {
        $request = $this->createServerRequest();
        $request = $request->withQueryParams($query);

        return new RequestProxy($request);
    }

    protected function createPostRequest(array $post): RequestProxy
    {
        $request = $this->createServerRequest();
        $request = $request->withParsedBody($post);

        return new RequestProxy($request);
    }

    protected function createJsonPostRequest(array $data): RequestProxy
    {
        $request = $this->createServerRequest();
        $json = json_encode($data);
        $stream = $request->getBody();
        $stream->write($json);
        $stream->rewind();
        $request = $request->withHeader('Content-Length', (string)strlen($json));

        return new RequestProxy($request);
    }

    protected function skipIfPdo($details = null): void
    {
        $saveHandler = $this->config['save.handler'];

        if ($saveHandler !== 'pdo') {
            return;
        }

        $message = 'PDO support is not complete';
        if ($details) {
            $message .= ': ' . $details;
        }
        $this->markTestIncomplete($message);
    }
}
