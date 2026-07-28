<?php

declare(strict_types=1);

use FormsPublic\Controllers\FormController;
use FormsPublic\Core\Application;
use FormsPublic\Core\Environment;
use FormsPublic\Core\Router;
use FormsPublic\Core\Session;
use FormsPublic\Core\View;
use FormsPublic\Http\FormsApiClient;

$basePath = dirname(__DIR__);

spl_autoload_register(static function (string $class) use ($basePath): void {
    $prefix = 'FormsPublic\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relative = str_replace('\\', DIRECTORY_SEPARATOR, substr($class, strlen($prefix)));
    $file = $basePath.DIRECTORY_SEPARATOR.'app'.DIRECTORY_SEPARATOR.$relative.'.php';

    if (is_file($file)) {
        require $file;
    }
});

Environment::load($basePath.'/.env');
$config = require $basePath.'/config/app.php';
$config['forms'] = require $basePath.'/config/forms.php';

Session::start();

$view = new View($basePath.'/resources/views', $config);
$api = new FormsApiClient(
    (string) $config['hris_url'],
    (string) $config['hris_api_key'],
);
$controller = new FormController($api, $view, $config);
$router = new Router((string) $config['base_path']);

(require $basePath.'/routes/web.php')($router, $controller);

return new Application($router, $view);
