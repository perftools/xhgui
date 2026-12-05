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

    protected function render(string $template, array $data = []): void
    {
        /** @var ResponseInterface $response */
        $response = $this->container->get('response');
        /** @var Twig $renderer */
        $renderer = $this->container->get('view');

        if (!isset($data['flash'])) {
            /** @var Flash\Messages $flash */
            $flash = $this->container->get('flash');
            $messages = $flash->getMessages();
            $data['flash'] = $messages;
        }

        $renderer->render($response, $template, $data);
    }

    /**
     * Redirect to the URL of a named route
     *
     * @param string $name The route name
     * @param array $params Associative array of URL parameters and replacement values
     */
    protected function redirectTo(string $name, array $params = []): void
    {
        /** @var ResponseProxy $response */
        $response = $this->container->get('response.proxy');
        /** @var UrlGenerator $urlGenerator */
        $urlGenerator = $this->container->get('url.generator');

        $url = $urlGenerator->urlFor($name, $params);
        $response->redirect($url);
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
