<?php

namespace XHGui;

use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Slim\Flash;
use Slim\Views\Twig;
use XHGui\Routing\UrlGenerator;

abstract class AbstractController
{
    public function __construct(protected ContainerInterface $container)
    {
    }

    protected function render(ResponseInterface $response, string $template, array $data = []): ResponseInterface
    {
        /** @var Twig $renderer */
        $renderer = $this->container->get('view');

        if (!isset($data['flash'])) {
            /** @var Flash\Messages $flash */
            $flash = $this->container->get('flash');
            $messages = $flash->getMessages();
            $data['flash'] = $messages;
        }

        return $renderer->render($response, $template, $data);
    }

    protected function renderJson(ResponseInterface $response, mixed $data, int $status = 200): ResponseInterface
    {
        $response->getBody()->write(json_encode($data));

        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withStatus($status);
    }

    /**
     * Redirect to the URL of a named route
     *
     * @param string $name The route name
     * @param array $params Associative array of URL parameters and replacement values
     */
    protected function redirectTo(ResponseInterface $response, string $name, array $params = []): ResponseInterface
    {
        /** @var UrlGenerator $urlGenerator */
        $urlGenerator = $this->container->get('url.generator');

        $url = $urlGenerator->urlFor($name, $params);

        return $response
            ->withHeader('Location', $url)
            ->withStatus(302);
    }

    protected function flashSuccess(string $message): void
    {
        /** @var Flash\Messages $flash */
        $flash = $this->container->get('flash');
        $flash->addMessage('success', $message);
    }

    protected function config(string $key)
    {
        return $this->container->get('config')[$key];
    }
}
