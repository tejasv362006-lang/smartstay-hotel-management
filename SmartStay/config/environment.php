<?php
declare(strict_types=1);

/**
 * Minimal .env loader (no Composer needed - works on shared hosting).
 * Looks for ".env" in the project root. Real server env vars win over the file.
 */
function env(string $key, ?string $default = null): ?string
{
    static $vars = null;
    if ($vars === null) {
        $vars = [];
        $file = dirname(__DIR__) . '/.env';
        if (is_readable($file)) {
            foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                $line = trim($line);
                if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
                    continue;
                }
                [$k, $v] = explode('=', $line, 2);
                $v = trim($v);
                // strip trailing inline comment (" # ...") when value is unquoted
                if ($v !== '' && $v[0] !== '"' && $v[0] !== "'") {
                    $v = trim(preg_replace('/(?:\s+)?#.*$/', '', $v));
                } elseif ($v !== '') {
                    $v = trim($v, "\"'");
                }
                $vars[trim($k)] = $v;
            }
        }
    }
    $real = getenv($key);
    if ($real !== false && $real !== '') {
        return $real;
    }
    return array_key_exists($key, $vars) && $vars[$key] !== '' ? $vars[$key] : $default;
}
