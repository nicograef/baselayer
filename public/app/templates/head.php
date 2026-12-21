<?php

declare(strict_types=1);

namespace Baselayer;

defined('BASELAYER') || exit;

/**
 * The content of <head>, for the shared layout and for a theme folder's own; a theme folder never replaces it.
 *
 * @var App $app
 * @var string $title '' on the start page
 * @var string $description
 * @var string $canonical
 * @var array{id: string, w: int, h: int, widths: list<int>, alt: string, credit: string}|null $image
 * @var bool $base false for an own layout: no base.css, colour-scheme meta, custom stylesheet or font preload
 */
$site = $app->data['site'];
$siteTitle = $site['title'] !== '' ? $site['title'] : 'Portfolio';
$font = $base ? $app->fontFile() : '';
$custom = $base ? $app->customCssUrl() : '';
$script = $app->themeScript();
?>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php if ($base && $site['bg'] === '') : ?>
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
<?= $app->iconLinks() ?>
<?php if ($font !== '') : ?>
<link rel="preload" as="font" type="font/woff2" crossorigin href="<?= e($font) ?>">
<?php endif; ?>
<?php if ($base) : ?>
<link rel="stylesheet" href="<?= e($app->asset('assets/base.css')) ?>">
<?php endif; ?>
<link rel="stylesheet" href="<?= e($app->asset('themes/' . $app->theme() . '.css')) ?>">
<?php if ($custom !== '') : ?>
<link rel="stylesheet" href="<?= e($custom) ?>">
<?php endif; ?>
<?php if ($script !== '') : ?>
<script defer src="<?= e($script) ?>"></script>
<?php endif; ?>
