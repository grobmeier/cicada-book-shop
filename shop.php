<?php
declare(strict_types=1);

const GRANTS = __DIR__ . '/grants';
const LIFETIME = 86400;

function httpsUrl(string $url): bool
{
    return str_starts_with($url, 'https://') && !str_contains($url, '\\')
        && filter_var($url, FILTER_VALIDATE_URL) && parse_url($url, PHP_URL_USER) === null;
}

function catalogue(): array
{
    $shop = require __DIR__ . '/catalogue.php';
    $demo = $shop['demo'];
    if (!is_bool($demo) || (!$demo && (!httpsUrl($shop['origin'])
        || !preg_match('~^https://[^/?#]+$~D', $shop['origin'])))) {
        throw new RuntimeException('Check the shop mode and HTTPS origin.');
    }
    $root = __DIR__ . DIRECTORY_SEPARATOR . ($demo ? 'samples' : 'books') . DIRECTORY_SEPARATOR;
    foreach ($shop['books'] as $slug => $book) {
        $path = $root . $book['file'];
        if (!preg_match('/^[a-z][a-z0-9-]*$/D', $slug)
            || !preg_match('/^[A-Za-z0-9_-]+\.(txt|epub|pdf|zip)$/D', $book['file'])
            || realpath($path) !== $path || !is_file($path) || !is_readable($path)
            || ($demo ? $book['checkout'] !== null : !httpsUrl($book['checkout'] ?? ''))) {
            throw new RuntimeException('Check the book ID, file and checkout URL.');
        }
        $shop['books'][$slug]['path'] = $path;
    }
    return $shop;
}

function grantPath(string $token): string
{
    return GRANTS . '/' . hash('sha256', $token) . '.grant';
}

function issue(array $shop, string $slug): string
{
    if (!is_dir(GRANTS) && !@mkdir(GRANTS, 0700) && !is_dir(GRANTS)) {
        throw new RuntimeException('Cannot create the grants directory.');
    }
    foreach (glob(GRANTS . '/*.grant') ?: [] as $old) {
        if (@filemtime($old) < time() - LIFETIME) {
            @unlink($old);
        }
    }
    $token = bin2hex(random_bytes(32));
    $record = json_encode([time() + LIFETIME, $slug, $shop['demo'], $shop['books'][$slug]['file']], JSON_THROW_ON_ERROR);
    if (@file_put_contents(grantPath($token), $record, LOCK_EX) !== strlen($record)) {
        throw new RuntimeException('Cannot save the download grant.');
    }
    return $token;
}

function lookup(array $shop, string $token): ?string
{
    if (!preg_match('/^[a-f0-9]{64}$/D', $token)) {
        return null;
    }
    $record = json_decode((string) @file_get_contents(grantPath($token)), true);
    if (!is_array($record) || !array_is_list($record) || count($record) !== 4) {
        return null;
    }
    [$expires, $slug, $demo, $file] = $record;
    $book = $shop['books'][$slug] ?? null;
    if (!is_int($expires) || $expires <= time() || $demo !== $shop['demo'] || !$book || $book['file'] !== $file) {
        return null;
    }
    return $slug;
}

if (PHP_SAPI === 'cli') {
    try {
        $shop = catalogue();
        $slug = $argv[2] ?? '';
        if ($argc !== 3 || $argv[1] !== 'grant' || $shop['demo'] || !isset($shop['books'][$slug])) {
            throw new RuntimeException('In seller mode, use php shop.php grant BOOK_ID with a listed book.');
        }
        echo $shop['origin'] . '/download/' . issue($shop, $slug) . PHP_EOL;
    } catch (Throwable $error) {
        fwrite(STDERR, $error->getMessage() . PHP_EOL);
        exit(1);
    }
}
