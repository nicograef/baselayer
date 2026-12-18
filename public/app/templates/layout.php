<?php

declare(strict_types=1);

namespace Baselayer;

defined('BASELAYER') || exit;

/**
 * @var App $app
 * @var string $title
 * @var string $description
 * @var string $canonical
 * @var array{id: string, w: int, h: int, widths: list<int>, alt: string}|null $image
 * @var string $content
 */
$site = $app->data['site'];
$siteTitle = $site['title'] !== '' ? $site['title'] : 'Portfolio';
$menu = array_filter($app->data['pages'], static fn (array $p): bool => !$p['footer']);
$footerPages = array_filter($app->data['pages'], static fn (array $p): bool => $p['footer']);
?>
<!doctype html>
<html lang="<?= e($site['lang']) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light dark">
<title><?= e($title === $siteTitle ? $title : $title . ' – ' . $siteTitle) ?></title>
<?php if ($description !== '') : ?>
<meta name="description" content="<?= e($description) ?>">
<meta property="og:description" content="<?= e($description) ?>">
<?php endif; ?>
<meta property="og:title" content="<?= e($title) ?>">
<meta property="og:site_name" content="<?= e($siteTitle) ?>">
<meta property="og:type" content="website">
<?php if ($canonical !== '') : ?>
<link rel="canonical" href="<?= e($canonical) ?>">
<meta property="og:url" content="<?= e($canonical) ?>">
<?php endif; ?>
<?php if ($image !== null) : ?>
<meta property="og:image" content="<?= e($app->absolute('media/' . $image['id'] . '-' . $image['widths'][min(1, count($image['widths']) - 1)] . '.webp')) ?>">
<meta name="twitter:card" content="summary_large_image">
<?php endif; ?>
<link rel="stylesheet" href="<?= e($app->asset('assets/base.css')) ?>">
<link rel="stylesheet" href="<?= e($app->asset('themes/' . $app->theme() . '.css')) ?>">
</head>
<body>
<a class="skip" href="#content"><?= e($app->t('skip')) ?></a>
<header class="site-header">
  <div class="site-name">
    <a class="site-title" href="<?= e($app->url()) ?>"><?= e($siteTitle) ?></a>
  </div>
<?php if ($menu !== []) : ?>
  <nav class="site-nav" aria-label="<?= e($app->t('menu')) ?>">
<?php foreach ($menu as $page) : ?>
    <a href="<?= e($app->url($page['slug'])) ?>"<?= $canonical === $app->absolute($page['slug']) ? ' aria-current="page"' : '' ?>><?= e($page['title']) ?></a>
<?php endforeach; ?>
  </nav>
<?php endif; ?>
</header>
<main id="content">
<?= $content ?>
</main>
<?php if ($footerPages !== []) : ?>
<footer class="site-footer">
  <nav>
<?php foreach ($footerPages as $page) : ?>
    <a href="<?= e($app->url($page['slug'])) ?>"><?= e($page['title']) ?></a>
<?php endforeach; ?>
  </nav>
</footer>
<?php endif; ?>
</body>
</html>
