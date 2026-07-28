<?php

declare(strict_types=1);

namespace FormsPublic\Core;

final class Session
{
    public static function start(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_name('forms_public_session');
            session_start([
                'cookie_httponly' => true,
                'cookie_samesite' => 'Lax',
                'use_strict_mode' => true,
            ]);
        }

        $_SESSION['_token'] ??= bin2hex(random_bytes(32));
    }

    public static function token(): string
    {
        return (string) ($_SESSION['_token'] ?? '');
    }

    public static function validateToken(?string $token): bool
    {
        return is_string($token)
            && $token !== ''
            && hash_equals(self::token(), $token);
    }
}
