<?php
/**
 * Minimal .env loader (no external dependency needed).
 * Loads KEY=VALUE pairs from the project's .env file into getenv()/$_ENV,
 * so the same codebase works unchanged on localhost (XAMPP) or a real host —
 * only the .env file changes between environments.
 */

function mindpulse_load_env(): void
{
    static $loaded = false;
    if ($loaded) {
        return;
    }
    $loaded = true;

    // Preferred: .env one level ABOVE the web root (safest). Fallback for hosts that only
    // give access to the web root (e.g. htdocs): .env inside the web root, protected by .htaccess.
    $envPath = null;
    foreach ([dirname(__DIR__, 2) . '/.env', dirname(__DIR__) . '/.env',
              dirname(__DIR__, 2) . '/.env.example'] as $candidate) {
        if (file_exists($candidate)) {
            $envPath = $candidate;
            break;
        }
    }
    if ($envPath === null) {
        return;
    }

    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }
        if (!str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        // Strip surrounding quotes if present.
        if (strlen($value) >= 2 && (
            ($value[0] === '"' && $value[-1] === '"') ||
            ($value[0] === "'" && $value[-1] === "'")
        )) {
            $value = substr($value, 1, -1);
        }
        if (!getenv($key)) {
            putenv("$key=$value");
            $_ENV[$key] = $value;
        }
    }
}

function env(string $key, $default = null)
{
    mindpulse_load_env();
    $value = getenv($key);
    if ($value === false || $value === '') {
        return $default;
    }
    return $value;
}
