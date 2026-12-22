<?php
$shop = $data['shop'];
$demo = $shop['demo'];
$slug = $data['slug'] ?? null;
$selected = $shop['books'][$slug] ?? null;
$token = $data['token'] ?? null;
$ids = array_keys($shop['books']);
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $selected ? $e($selected['title']) . ' · ' : '' ?><?= $e($shop['name']) ?></title>
<style><?php require __DIR__ . '/shop.css' ?></style>
</head>
<body>
<header>
<a href="/" class="brand">
<svg width="37" height="32" viewBox="0 0 37 32" fill="currentColor" aria-hidden="true">
<circle cx="18.5" cy="8" r="6"/>
<path d="M1 9Q12 10 17 17V30Q10 24 1 24M36 9Q25 10 20 17V30Q27 24 36 24"/>
</svg><?= $e($shop['name']) ?></a>
<span class="mode"><?= $demo ? 'Demo shop · No payments' : 'Digital bookshop' ?></span>
</header>
<main>
<?php if (!$selected): ?>
<h1><?= $e($shop['tagline']) ?></h1>
<div class="rule">Catalogue <span><?= count($ids) ?> digital <?= count($ids) === 1 ? 'book' : 'books' ?></span></div>
<section aria-label="Books">
<?php foreach ($ids as $number => $slug): ?>
<?php $book = $shop['books'][$slug] ?>
<a class="item" href="/books/<?= $e($slug) ?>">
<?php require __DIR__ . '/cover.php' ?>
<div class="meta"><h2><?= $e($book['title']) ?></h2><strong><?= $e($book['price']) ?></strong></div>
<div class="by"><?= $e($book['author']) ?> <span>View book ↗</span></div>
</a>
<?php endforeach ?>
</section>
<?php else: ?>
<a class="back" href="/">← All books</a>
<article>
<?php
$book = $selected;
$number = array_search($slug, $ids, true);
require __DIR__ . '/cover.php';
?>
<div>
<div class="label"><?= $token ? ($demo ? 'Demo complete' : 'Your download') : $e(strtoupper(pathinfo($book['file'], PATHINFO_EXTENSION))) . ' · Digital edition' ?></div>
<h1><?= $e($book['title']) ?></h1>
<div class="author">By <?= $e($book['author']) ?></div>
<?php if ($token): ?>
<p>Your book is ready. This link works once and expires 24 hours after issue.</p>
<form method="post" action="/download/<?= $e($token) ?>">
<button>Download <?= $e(strtoupper(pathinfo($book['file'], PATHINFO_EXTENSION))) ?> ↓</button>
</form>
<?php else: ?>
<p><?= $e($book['description']) ?></p>
<?php if ($demo): ?>
<form method="post" action="/demo/<?= $e($slug) ?>">
<button>Try demo checkout · <?= $e($book['price']) ?></button>
</form>
<small>This sample is free. No payment details required.</small>
<?php else: ?>
<a class="buy" href="<?= $e($book['checkout']) ?>" rel="noreferrer">Buy for <?= $e($book['price']) ?> ↗</a>
<small>Pay on the checkout site. The seller will send your download link after confirming payment.</small>
<?php endif ?>
<?php endif ?>
</div>
</article>
<?php endif ?>
</main>
<footer><span><?= $e($shop['name']) ?></span><span>Built with Cicada</span></footer>
</body>
</html>
