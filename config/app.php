<?php

declare(strict_types=1);

use FormsPublic\Core\Environment;

$configuredBasePath = '/'.trim(Environment::get('APP_BASE_PATH', '/forms-public'), '/');
$isPhpDevelopmentServer = PHP_SAPI === 'cli-server';
$documentRoot = rtrim(str_replace('\\', '/', (string) ($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
$publicRoot = str_replace('\\', '/', dirname(__DIR__).'/public');
$developmentAssetPath = strcasecmp($documentRoot, $publicRoot) === 0 ? '' : '/public';
$requestPath = '/'.trim((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH), '/');
$isBasePathRequest = $configuredBasePath === '/'
    || $requestPath === $configuredBasePath
    || str_starts_with($requestPath, $configuredBasePath.'/');

return [
    'name' => Environment::get('APP_NAME', 'HR Loop Employee Forms'),
    'url' => rtrim(Environment::get('APP_URL', 'http://localhost/forms-public'), '/'),
    'base_path' => $isPhpDevelopmentServer ? '/' : ($isBasePathRequest ? $configuredBasePath : ''),
    'asset_path' => $isPhpDevelopmentServer ? $developmentAssetPath : $configuredBasePath,
    'timezone' => Environment::get('APP_TIMEZONE', 'Asia/Manila'),
    'hris_url' => rtrim(Environment::get('HRIS_URL', 'http://127.0.0.1:8000'), '/'),
    'hris_api_key' => Environment::get('HRIS_API_KEY'),
    'public_company_codes' => array_values(array_filter(array_map(
        static fn (string $code): string => strtolower(trim($code)),
        explode(',', Environment::get('PUBLIC_COMPANY_CODES', 'blwtc,fgoc')),
    ), static fn (string $code): bool => $code !== '')),
];
