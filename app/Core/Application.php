<?php

declare(strict_types=1);

namespace FormsPublic\Core;

use Throwable;

final class Application
{
    public function __construct(
        private readonly Router $router,
        private readonly View $view,
    ) {
    }

    public function run(): void
    {
        try {
            $matched = $this->router->dispatch(
                strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'),
                $_SERVER['REQUEST_URI'] ?? '/',
            );

            if (!$matched) {
                $this->view->render('errors/404', ['pageTitle' => 'Page not found'], 404);
            }
        } catch (Throwable $exception) {
            error_log($exception->__toString());
            $this->view->render('errors/500', [
                'pageTitle' => 'Portal unavailable',
            ], 500);
        }
    }
}
