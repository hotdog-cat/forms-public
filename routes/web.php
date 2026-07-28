<?php

declare(strict_types=1);

use FormsPublic\Controllers\FormController;
use FormsPublic\Core\Router;

return static function (Router $router, FormController $forms): void {
    $router->get('/', [$forms, 'index']);
    $router->get('/forms/{code}', [$forms, 'show']);
    $router->post('/forms/{code}', [$forms, 'enter']);
    $router->get('/history', [$forms, 'history']);
    $router->post('/history', [$forms, 'openHistory']);
    $router->get('/index.php', [$forms, 'redirectHome']);
    $router->get('/access.php', [$forms, 'redirectLegacyAccess']);
    $router->get('/history.php', [$forms, 'redirectLegacyHistory']);
};
