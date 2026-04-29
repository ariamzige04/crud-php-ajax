<?php

declare(strict_types=1);

final class RateLimiter
{
    /**
     * Límite ligero por sesión para proteger operaciones de escritura.
     * Permite uso normal del formulario, pero frena abuso automatizado.
     */
    public static function tooManyAttempts(string $key, int $maxAttempts = 30, int $windowSeconds = 60): bool
    {
        $now = time();
        $sessionKey = 'rate_limit_' . $key;

        if (!isset($_SESSION[$sessionKey]) || !is_array($_SESSION[$sessionKey])) {
            $_SESSION[$sessionKey] = [];
        }

        $_SESSION[$sessionKey] = array_values(array_filter(
            $_SESSION[$sessionKey],
            static fn (int $timestamp): bool => ($now - $timestamp) < $windowSeconds
        ));

        if (count($_SESSION[$sessionKey]) >= $maxAttempts) {
            return true;
        }

        $_SESSION[$sessionKey][] = $now;
        return false;
    }
}
