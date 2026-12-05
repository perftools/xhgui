<?php

namespace XHGui\Controller;

use Psr\Container\ContainerInterface;
use XHGui\AbstractController;
use XHGui\RequestProxy as Request;
use XHGui\Searcher\SearcherInterface;

class WatchController extends AbstractController
{
    public function __construct(ContainerInterface $container, protected SearcherInterface $searcher)
    {
        parent::__construct($container);
    }

    public function get(): void
    {
        $watched = $this->searcher->getAllWatches();

        $this->render('watch/list.twig', ['watched' => $watched]);
    }

    public function post(Request $request): void
    {
        $saved = false;
        foreach ((array)$request->post('watch') as $data) {
            $saved = true;
            $this->searcher->saveWatch($data);
        }
        if ($saved) {
            $this->flashSuccess('Watch functions updated.');
        }

        $this->redirectTo('watch.list');
    }
}
