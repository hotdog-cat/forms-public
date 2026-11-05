<?php

declare(strict_types=1);

use FormsPublic\Controllers\FormController;
use FormsPublic\Core\Router;

return static function (Router $router, FormController $forms): void {
    $router->get('/', [$forms, 'index']);
    $router->get('/index.php', [$forms, 'redirectHome']);
    $router->get('/access.php', [$forms, 'redirectLegacyAccess']);
    $router->get('/inquiry/employees', [$forms, 'searchInquiryEmployees']);
    $router->get('/inquiry/requests', [$forms, 'recentInquiryRequests']);
    $router->get('/forms/{code}', [$forms, 'show']);
    $router->get('/forms/{code}/employees', [$forms, 'searchEmployees']);
    $router->get('/forms/{code}/requests', [$forms, 'inquiryRequests']);
    $router->post('/forms/{code}', [$forms, 'verifyEmployee']);
    $router->get('/forms/{code}/fill', [$forms, 'fill']);
    $router->post('/forms/{code}/fill', [$forms, 'submit']);
};
