<?php
declare(strict_types=1);

use Cicada\Application;
use Cicada\PhpTemplates;
use Cicada\Response;

ini_set('display_errors', '0');
require dirname(__DIR__) . '/lib/Cicada.php';
require dirname(__DIR__) . '/lib/CicadaTemplate.php';
require dirname(__DIR__) . '/shop.php';

header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
header('X-Content-Type-Options: nosniff');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '') === 'cross-site') {
    http_response_code(403);
    exit('Use the form in this shop.');
}

try {
    $shop = catalogue();
    if ($shop['demo'] && PHP_SAPI !== 'cli-server') {
        throw new RuntimeException('Use the PHP development server for the demo.');
    }
} catch (Throwable $error) {
    error_log($error->getMessage());
    http_response_code(503);
    exit('The shop is unavailable. Check the shop configuration.');
}

$views = new PhpTemplates(dirname(__DIR__) . '/views');
$page = fn(array $data) => $views->render('shop', $data + ['shop' => $shop]);
$missing = new Response('Book not found.', 404);
$gone = new Response('This link is invalid, expired or already used. Request a new link from the seller.', 410);

$app = new Application();
$app->get('/', fn() => $page([]));
$app->get('/books/{slug}', fn(string $slug) => isset($shop['books'][$slug])
    ? $page(['slug' => $slug]) : $missing);

if ($shop['demo']) {
    $app->post('/demo/{slug}', function (string $slug) use ($shop, $page, $missing) {
        return isset($shop['books'][$slug])
            ? $page(['slug' => $slug, 'token' => issue($shop, $slug)]) : $missing;
    });
}

// A preview or an email scanner can open the link without consuming it.
$app->get('/download/{token}', function (string $token) use ($shop, $page, $gone) {
    $slug = lookup($shop, $token);
    return $slug ? $page(compact('slug', 'token')) : $gone;
});
$app->post('/download/{token}', function (string $token) use ($shop, $gone) {
    $slug = lookup($shop, $token);
    if ($slug === null) {
        return $gone;
    }
    $book = $shop['books'][$slug];
    $stream = fopen($book['path'], 'rb');
    if (!$stream) {
        return new Response('Download unavailable. Try again later.', 503);
    }
    // Only the request that removes the grant may send the file.
    if (!@unlink(grantPath($token))) {
        return $gone;
    }
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $book['file'] . '"');
    header('Content-Length: ' . fstat($stream)['size']);
    fpassthru($stream);
    exit;
});

$app->run();
