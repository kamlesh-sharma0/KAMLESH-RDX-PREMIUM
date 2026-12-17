<?php
/**
 * KAMLESH VIP PANEL — SPA shell + API proxy for the kamlesh-site deployment.
 *
 * The VIP loader UI (index.html / style.css / app.js) is served for every
 * normal route, including /dashboard.  All of its /api/* calls and the
 * native mod's /connect call are forwarded to the loader backend so the
 * key system, users and device rules are exactly the same as the loader.
 *
 * Nothing in the CodeIgniter app, the bot or the mod is modified.
 */
declare(strict_types=1);

const LOADER_UPSTREAM_DEFAULT = 'https://kamlesh-vip-loader.onrender.com';

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path = rtrim($path, '/');
if ($path === '') {
    $path = '/';
}

if ($path === '/connect' || str_starts_with($path, '/api/')) {
    $upstream = getenv('LOADER_UPSTREAM') ?: LOADER_UPSTREAM_DEFAULT;
    kvl_proxy(rtrim($upstream, '/') . $path);
}

// Static files (style.css, app.js, assets/*) are served directly by Apache.
// Every other route is handled client-side by the single-page app.
$index = __DIR__ . '/index.html';
if (is_file($index)) {
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store, max-age=0');
    header('X-Content-Type-Options: nosniff');
    readfile($index);
    exit;
}

http_response_code(404);
header('Content-Type: text/plain; charset=utf-8');
echo "Not found\n";

function kvl_proxy(string $url): void
{
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

    $skip = [
        'host', 'connection', 'content-length', 'accept-encoding',
        'transfer-encoding', 'upgrade', 'proxy-authorization', 'expect',
    ];
    $headers = [];
    $incoming = function_exists('getallheaders') ? getallheaders() : [];
    if (is_array($incoming)) {
        foreach ($incoming as $name => $value) {
            if (in_array(strtolower((string) $name), $skip, true)) {
                continue;
            }
            $headers[] = (string) $name . ': ' . $value;
        }
    }

    $body = file_get_contents('php://input');
    $options = [
        CURLOPT_CUSTOMREQUEST    => $method,
        CURLOPT_HTTPHEADER       => $headers,
        CURLOPT_RETURNTRANSFER   => true,
        CURLOPT_FOLLOWLOCATION   => true,
        CURLOPT_TIMEOUT          => 90,
        CURLOPT_CONNECTTIMEOUT   => 15,
        CURLOPT_SSL_VERIFYPEER   => false,
        CURLOPT_SSL_VERIFYHOST   => 0,
    ];
    if (is_string($body) && $body !== '') {
        $options[CURLOPT_POSTFIELDS] = $body;
    }

    $ch = curl_init($url);
    if ($ch === false) {
        kvl_proxy_fail('Upstream error');
    }
    curl_setopt_array($ch, $options);
    $raw   = curl_exec($ch);
    $code  = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, max-age=0');

    // Forward every upstream response verbatim, including 4xx/5xx JSON errors
    // (the UI relies on those messages for login/validation failures).
    if ($raw === false || $code === 0) {
        http_response_code(502);
        echo json_encode(
            ['error' => 'Upstream unavailable', 'detail' => $error],
            JSON_UNESCAPED_UNICODE
        );
        exit;
    }

    http_response_code($code);
    echo $raw;
    exit;
}

function kvl_proxy_fail(string $message): void
{
    http_response_code(502);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}
