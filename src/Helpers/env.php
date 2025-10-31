<?php

namespace ORM\Helpers;

function env($key, $default = null)
{
    static $vars = null;

    if ($vars === null) {
        $vars = [];

        $envFile = __DIR__ . '/../../.env';
        
        if (file_exists($envFile)) {
            foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                if (str_starts_with(trim($line), '#')) continue;

                [$name, $value] = explode('=', $line, 2);
                $vars[$name] = $value;
            }
        }
    }

    return $vars[$key] ?? $default;
}
