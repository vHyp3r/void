<?php

// Keep warnings out of HTTP responses, like a production PHP setup.
error_reporting(E_ERROR);
ini_set('display_errors', '0');

require_once __DIR__ . '/config/env.php';
voidLoadEnv(__DIR__ . '/.env');
require_once __DIR__ . '/config/proxy.php';
voidProxyBootstrap();
$proxyState = function_exists('voidProxyState') ? voidProxyState() : ['prefix' => '', 'stripped' => false];

$root = __DIR__;
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');

function voidRouterResolve($root, $candidate) {
    $resolved = realpath($candidate);
    if ($resolved !== false && strpos($resolved, $root . DIRECTORY_SEPARATOR) === 0 && is_file($resolved)) {
        return $resolved;
    }
    return false;
}

$file = voidRouterResolve($root, $root . $path);
if ($file !== false) {
    if (substr($file, -4) === '.php') {
        // The built-in server would look up the original prefixed path again, so run stripped .php files here.
        if (!empty($proxyState['stripped'])) {
            require $file;
            return;
        }
        return false;
    }
    // Apache runs these file types through PHP. The built-in server would print the source instead.
    $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    if ($extension === '' || in_array($extension, ['ashx', 'aspx', 'axd'], true)) {
        $head = file_get_contents($file, false, null, 0, 64);
        if (is_string($head) && preg_match('/^\s*<\?php/', $head)) {
            require $file;
            return;
        }
    }
    // Serve text assets through the proxy-aware output buffer when a prefix is active.
    $hasPrefix = function_exists('voidProxyPrefix') && voidProxyPrefix() !== '';
    $isTextAsset = in_array($extension, ['css', 'js', 'html', 'htm'], true);
    if (($hasPrefix && $isTextAsset) || !empty($proxyState['stripped'])) {
        if ($hasPrefix && $isTextAsset) {
            $contentTypes = [
                'css' => 'text/css; charset=UTF-8',
                'js' => 'application/javascript; charset=UTF-8',
                'html' => 'text/html; charset=UTF-8',
                'htm' => 'text/html; charset=UTF-8',
            ];
            header('Content-Type: ' . $contentTypes[$extension]);
        } else {
            $mimeTypes = [
                'png' => 'image/png',
                'jpg' => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'gif' => 'image/gif',
                'svg' => 'image/svg+xml',
                'ico' => 'image/x-icon',
                'webp' => 'image/webp',
                'woff' => 'font/woff',
                'woff2' => 'font/woff2',
                'ttf' => 'font/ttf',
                'json' => 'application/json',
                'txt' => 'text/plain; charset=UTF-8',
            ];
            $contentType = isset($mimeTypes[$extension]) ? $mimeTypes[$extension] : (function_exists('mime_content_type') ? mime_content_type($file) : 'application/octet-stream');
            header('Content-Type: ' . $contentType);
        }
        readfile($file);
        return;
    }
    return false;
}

// Profile routes such as /users/1/profile.
if (preg_match('~^/users/([0-9]+)/(?:profile|favorites)/?$~i', $path, $matches)) {
    $_GET['id'] = (int)$matches[1];
    if (stripos($path, '/favorites') !== false) {
        $_GET['tab'] = 'favorites';
    }
    require $root . '/users/profile/index.php';
    return;
}
if (preg_match('~^/users/profile/([0-9]+)/?$~i', $path, $matches)) {
    $_GET['id'] = (int)$matches[1];
    require $root . '/users/profile/index.php';
    return;
}

// These rules match the RewriteRules in the project's .htaccess files.
// The PHP built-in server does not read .htaccess files, so router.php applies them.
$rewriteRules = [
    '~^/Setting/Get/(.*)$~i' => '/Setting/QuietGet/$1',
    '~^/games/votingservice(?:/.*)?$~i' => '/games/votingdata.php',
    '~^/games/.+$~i' => '/games/process.php',
    '~^/groups/.+$~i' => '/groups/process.php',
    '~^/v1/users(?:/.*)?$~i' => '/v1/gamepass.php',
    '~^/v1/user(?:/.*)?$~i' => '/v1/devconsole.php',
    '~^/v1/games(?:/.*)?$~i' => '/v1/gamesdata.php',
    '~^/v1/universes(?:/.*)?$~i' => '/v1/unidata.php',
    '~^/v1/groups(?:/.*)?$~i' => '/v1/groupdata.php',
    '~^/v1/themes/User(?:/.*)?$~i' => '/v1/themes/theme.php',
    '~^/v2/users(?:/.*)?$~i' => '/v2/groupdata.php',
    '~^/v2/groups(?:/.*)?$~i' => '/v2/groupdata.php',
    '~^/v2/games(?:/.*)?$~i' => '/v2/gamesdata.php',
    '~^/images/(.*)$~i' => '/img/$1',
    '~^/thumbnail/resolve-hash/.+$~i' => '/thumbnail/resolve.php',
    '~^/Game/players/.+$~i' => '/Game/chatdata.php',
    '~^/navigation/userdata$~i' => '/navigation/userData.php',
    '~^/friends(?:/list)?/?$~i' => '/friends/list.php',
];

foreach ($rewriteRules as $pattern => $target) {
    if (preg_match($pattern, $path)) {
        $rewritten = preg_replace($pattern, $target, $path);
        foreach ([$rewritten, rtrim($rewritten, '/') . '.php', rtrim($rewritten, '/') . '/index.php'] as $candidate) {
            $resolved = voidRouterResolve($root, $root . $candidate);
            if ($resolved !== false) {
                require $resolved;
                return;
            }
        }
    }
}

$candidates = [
    $root . $path,
    rtrim($root . $path, '/') . '.php',
    rtrim($root . $path, '/') . '/index.php',
];

foreach ($candidates as $candidate) {
    $resolved = voidRouterResolve($root, $candidate);
    if ($resolved !== false) {
        require $resolved;
        return;
    }
}

http_response_code(404);
echo 'Not Found';
