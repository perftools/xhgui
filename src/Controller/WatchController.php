<?php

namespace XHGui\Controller;

use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use XHGui\AbstractController;
use XHGui\RequestProxy as Request;
use XHGui\Searcher\SearcherInterface;

class WatchController extends AbstractController
{
    public function __construct(ContainerInterface $container, protected SearcherInterface $searcher)
    {
        parent::__construct($container);
    }

    public function get(ResponseInterface $response): ResponseInterface
    {
        $watched = $this->searcher->getAllWatches();

        return $this->render($response, 'watch/list.twig', ['watched' => $watched]);
    }

    public function post(Request $request, ResponseInterface $response): ResponseInterface
    {
        $saved = false;
        foreach ((array)$request->post('watch') as $data) {
            $saved = true;
            $this->searcher->saveWatch($data);
        }
        if ($saved) {
            $this->flashSuccess('Watch functions updated.');
        }

        return $this->redirectTo($response, 'watch.list');
    }
}
