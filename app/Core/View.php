<?php

declare(strict_types=1);

namespace FormsPublic\Core;

use RuntimeException;

final class View
{
    public function __construct(
        private readonly string $viewPath,
        private readonly array $config,
    ) {
    }

    public function render(string $view, array $data = [], int $status = 200): void
    {
        $viewFile = $this->viewPath.'/'.$view.'.php';
        if (!is_file($viewFile)) {
            throw new RuntimeException("View [{$view}] was not found.");
        }

        http_response_code($status);
        extract($data, EXTR_SKIP);
        $config = $this->config;

        ob_start();
        require $viewFile;
        $content = (string) ob_get_clean();

        require $this->viewPath.'/layouts/app.php';
    }
}
