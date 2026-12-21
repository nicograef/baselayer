<?php

declare(strict_types=1);

namespace Baselayer;

defined('BASELAYER') || exit;

/**
 * @var App $app
 * @var string|null $slug
 * @var string $title
 * @var string $description
 * @var string $canonical
 * @var array{id: string, w: int, h: int, widths: list<int>, alt: string, credit: string}|null $image
 * @var string $content
 */
$site = $app->data['site'];
$siteTitle = $site['title'] !== '' ? $site['title'] : 'Portfolio';
$menu = array_filter($app->data['pages'], static fn (array $p): bool => !$p['footer']);
$footerPages = array_filter($app->data['pages'], static fn (array $p): bool => $p['footer']);
$home = $slug === '';
$custom = $app->customCssUrl();
$script = $app->themeScript();
?>
<!doctype html>
<html lang="<?= e($site['lang']) ?>"<?= $site['bg'] !== '' ? ' class="fixed"' : '' ?>>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php if ($site['bg'] === '') : ?>
<meta name="color-scheme" content="light dark">
<?php endif; ?>
<title><?= e($title === '' ? $siteTitle . ($site['tagline'] !== '' ? ' – ' . $site['tagline'] : '') : $title . ' – ' . $siteTitle) ?></title>
<?php if ($description !== '') : ?>
<meta name="description" content="<?= e($description) ?>">
<meta property="og:description" content="<?= e($description) ?>">
<?php endif; ?>
<meta property="og:title" content="<?= e($title !== '' ? $title : $siteTitle) ?>">
<meta property="og:site_name" content="<?= e($siteTitle) ?>">
<meta property="og:type" content="website">
<?php if ($canonical !== '') : ?>
<link rel="canonical" href="<?= e($canonical) ?>">
<meta property="og:url" content="<?= e($canonical) ?>">
<?php endif; ?>
<?php if ($image !== null) : ?>
<meta property="og:image" content="<?= e($app->absolute($app->imagePath($image))) ?>">
<meta name="twitter:card" content="summary_large_image">
<?php endif; ?>
<link rel="stylesheet" href="<?= e($app->asset('assets/base.css')) ?>">
<link rel="stylesheet" href="<?= e($app->asset('themes/' . $app->theme() . '.css')) ?>">
<?php if ($custom !== '') : ?>
<link rel="stylesheet" href="<?= e($custom) ?>">
<?php endif; ?>
<?php if ($script !== '') : ?>
<script defer src="<?= e($script) ?>"></script>
<?php endif; ?>
</head>
<body>
<a class="skip" href="#content"><?= e($app->t('skip')) ?></a>
<header class="site-header">
  <div class="site-brand">
    <?= $home ? '<h1>' : '' ?><a class="site-title" href="<?= e($app->url()) ?>"><?= e($siteTitle) ?></a><?= $home ? '</h1>' : '' ?>

<?php if ($site['tagline'] !== '') : ?>
    <p class="site-tagline"><?= e($site['tagline']) ?></p>
<?php endif; ?>
  </div>

<?php if ($menu !== []) : ?>
  <nav class="site-nav" aria-label="<?= e($app->t('pages')) ?>">
<?php foreach ($menu as $page) : ?>
    <a href="<?= e($app->url($page['slug'])) ?>"<?= $page['slug'] === $slug ? ' aria-current="page"' : '' ?>><?= e($page['title']) ?></a>
<?php endforeach; ?>
  </nav>
<?php endif; ?>
</header>
<main id="content">
<?= $content ?>
</main>
<?php if ($footerPages !== [] || $site['footer'] !== '') : ?>
<footer class="site-footer">
<?php if ($site['footer'] !== '') : ?>
  <div class="site-footer-text"><?= render_text($site['footer']) ?></div>
<?php endif; ?>
<?php if ($footerPages !== []) : ?>
  <nav aria-label="<?= e($app->t('in_footer')) ?>">
<?php foreach ($footerPages as $page) : ?>
    <a href="<?= e($app->url($page['slug'])) ?>"<?= $page['slug'] === $slug ? ' aria-current="page"' : '' ?>><?= e($page['title']) ?></a>
<?php endforeach; ?>
  </nav>
<?php endif; ?>
</footer>
<?php endif; ?>
</body>
</html>
