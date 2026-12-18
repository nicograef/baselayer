<?php

declare(strict_types=1);

namespace Baselayer;

defined('BASELAYER') || exit;

/**
 * @var App $app
 * @var string $content
 * @var string $name
 * @var string $csrf
 * @var array{text: string, error: bool}|null $flash
 */
$signedIn = !in_array($name, ['login', 'message'], true);
?>
<!doctype html>
<html lang="<?= e($app->data['site']['lang']) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="color-scheme" content="light dark">
<title><?= e($app->t('admin')) ?> – Baselayer</title>
<link rel="stylesheet" href="<?= e($app->asset('assets/admin.css')) ?>">
</head>
<body>
<?php if ($signedIn) : ?>
<header class="bar">
  <a class="brand" href="<?= e($app->url('admin')) ?>"><?= e($app->data['site']['title'] !== '' ? $app->data['site']['title'] : 'Baselayer') ?></a>
  <nav>
    <a href="<?= e($app->url('admin')) ?>"<?= $name === 'dashboard' ? ' aria-current="page"' : '' ?>><?= e($app->t('s_content')) ?></a>
    <a href="<?= e($app->url('admin/settings')) ?>"<?= $name === 'settings' ? ' aria-current="page"' : '' ?>><?= e($app->t('settings')) ?></a>
    <a href="<?= e($app->url()) ?>"><?= e($app->t('view_site')) ?></a>
  </nav>
  <form method="post" action="<?= e($app->url('admin/logout')) ?>">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <button class="quiet"><?= e($app->t('logout')) ?></button>
  </form>
</header>
<?php endif; ?>
<main class="<?= $signedIn ? 'wide' : 'narrow' ?>">
<?php if ($flash !== null) : ?>
  <p class="notice<?= $flash['error'] ? ' error' : '' ?>" role="status"><?= e($flash['text']) ?></p>
<?php endif; ?>
<?= $content ?>
</main>
</body>
</html>
