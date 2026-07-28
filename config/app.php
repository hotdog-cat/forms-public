<?php

declare(strict_types=1);

use FormsPublic\Core\Environment;

return [
    'name' => Environment::get('APP_NAME', 'HR Loop Employee Forms'),
    'url' => rtrim(Environment::get('APP_URL', 'http://localhost/forms-public'), '/'),
    'base_path' => '/'.trim(Environment::get('APP_BASE_PATH', '/forms-public'), '/'),
    'hris_url' => rtrim(Environment::get('HRIS_URL', 'http://127.0.0.1:8000'), '/'),
    'hris_public_url' => rtrim(Environment::get('HRIS_PUBLIC_URL', ''), '/'),
    'hris_api_key' => Environment::get('HRIS_API_KEY'),
];
