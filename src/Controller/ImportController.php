<?php

namespace XHGui\Controller;

use Exception;
use InvalidArgumentException;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use XHGui\AbstractController;
use XHGui\RequestProxy as Request;
use XHGui\Saver\SaverInterface;

class ImportController extends AbstractController
{
    public function __construct(ContainerInterface $container, private SaverInterface $saver, private string $token)
    {
        parent::__construct($container);
    }

    public function import(Request $request, ResponseInterface $response): ResponseInterface
    {
        $status = 200;
        try {
            $id = $this->runImport($request);
            $result = ['ok' => true, 'id' => $id, 'size' => $request->getContentLength()];
        } catch (InvalidArgumentException $e) {
            $result = ['error' => true, 'message' => $e->getMessage()];
            $status = 401;
        } catch (Exception $e) {
            $result = ['error' => true, 'message' => $e->getMessage()];
            $status = 500;
        }

        return $this->renderJson($response, $result, $status);
    }

    private function runImport(Request $request): string
    {
        if ($this->token) {
            if ($this->token !== $request->get('token')) {
                throw new InvalidArgumentException('Token validation failed');
            }
        }

        $data = json_decode($request->getBody(), true);
        if (!is_array($data)) {
            throw new InvalidArgumentException('Failed to decode payload');
        }

        return $this->saver->save($data);
    }
}
