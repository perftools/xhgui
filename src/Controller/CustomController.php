<?php

namespace XHGui\Controller;

use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use XHGui\AbstractController;
use XHGui\Exception\NotImplementedException;
use XHGui\RequestProxy as Request;
use XHGui\Searcher\SearcherInterface;

class CustomController extends AbstractController
{
    public function __construct(ContainerInterface $container, protected SearcherInterface $searcher)
    {
        parent::__construct($container);
    }

    public function get(ResponseInterface $response): ResponseInterface
    {
        return $this->render($response, 'custom/create.twig');
    }

    public function help(Request $request, ResponseInterface $response): ResponseInterface
    {
        if ($request->get('id')) {
            $res = $this->searcher->get($request->get('id'));
        } else {
            $res = $this->searcher->latest();
        }

        return $this->render($response, 'custom/help.twig', [
            'data' => print_r($res->toArray(), 1),
        ]);
    }

    public function query(Request $request, ResponseInterface $response): ResponseInterface
    {
        $query = $request->post('query');
        $retrieve = $request->post('retrieve');

        $error = [];
        $conditions = json_decode($query, true);
        if (null === $conditions) {
            $error['query'] = json_last_error();
        }

        $fields = json_decode($retrieve, true);
        if (null === $fields) {
            $error['retrieve'] = json_last_error();
        }

        if (count($error) > 0) {
            return $this->renderJson($response, ['error' => $error]);
        }

        $perPage = $this->config('page.limit');
        try {
            $results = $this->searcher->query($conditions, $perPage, $fields);
        } catch (NotImplementedException) {
            return $this->renderJson($response, ['error' => ['generic' => 'Not available for your save handler.']]);
        }

        return $this->renderJson($response, $results);
    }
}
