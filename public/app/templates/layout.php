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
?>
<!doctype html>
<html lang="<?= e($site['lang']) ?>"<?= $site['bg'] !== '' ? ' class="fixed"' : '' ?>>
<head>
<?= $app->view('head', ['title' => $title, 'description' => $description, 'canonical' => $canonical, 'image' => $image, 'base' => true]) ?>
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
