<?php

declare(strict_types=1);

namespace Baselayer;

defined('BASELAYER') || exit;

/**
 * @var App $app
 * @var string $content
 * @var string $name
 * @var bool $signedIn
 * @var bool $failed
 * @var string $csrf
 * @var array{key: string, arg: string, link: string, error: bool}|null $flash
 */
$nav = ['content' => 'admin', 'start' => 'admin/start', 'design' => 'admin/design', 'account' => 'admin/account'];
$current = $name === 'edit' ? 'content' : $name;
?>
<!doctype html>
<html lang="<?= e($app->data['site']['lang']) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="color-scheme" content="light dark">
<title><?= e(($failed ? $app->t('err_prefix') : '') . $app->t('admin')) ?> – Baselayer</title>
<?= $app->iconLinks() ?>
<link rel="stylesheet" href="<?= e($app->asset('assets/admin.css')) ?>">
<script type="module" src="<?= e($app->asset('assets/admin.js')) ?>"></script>
</head>
<body>
<?php if ($signedIn) : ?>
<header class="top">
  <a class="brand" href="<?= e($app->url('admin')) ?>"><?= e($app->data['site']['title'] !== '' ? $app->data['site']['title'] : 'Baselayer') ?></a>
  <nav>
<?php foreach ($nav as $key => $path) : ?>
    <a href="<?= e($app->url($path)) ?>"<?= $key === $current ? ' aria-current="page"' : '' ?>><?= e($app->t('nav_' . $key)) ?></a>
<?php endforeach; ?>
  </nav>
  <a class="site" href="<?= e($app->url()) ?>"><?= e($app->t('view_site')) ?> <?= Admin::icon('out') ?></a>
  <form class="logout" method="post" action="<?= e($app->url('admin/logout')) ?>">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <button class="quiet"><?= e($app->t('logout')) ?></button>
  </form>
</header>
<?php endif; ?>
<main<?= $signedIn ? (in_array($name, ['edit', 'design'], true) ? ' class="wide"' : '') : ' class="narrow"' ?>>
<?php if ($flash !== null) : ?>
  <p class="notice<?= $flash['error'] ? ' error' : '' ?>" role="<?= $flash['error'] ? 'alert' : 'status' ?>">
    <?= $flash['error'] ? '' : Admin::icon('check') ?>
    <span><?= e($app->t($flash['key'], $flash['arg'])) ?></span>
<?php if ($flash['link'] !== '') : ?>
    <a href="<?= e($flash['link']) ?>"><?= e($app->t('view')) ?></a>
<?php endif; ?>
  </p>
<?php endif; ?>
<?= $content ?>
</main>
</body>
</html>
