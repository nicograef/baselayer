<?php

declare(strict_types=1);

namespace Baselayer;

defined('BASELAYER') || exit;

/** @var App $app */
?>
<article class="item item-page">
  <header class="item-header">
    <h1><?= e($app->t('not_found')) ?></h1>
  </header>
  <div class="item-text">
    <p><?= e($app->t('not_found_text')) ?> <a href="<?= e($app->url()) ?>"><?= e($app->t('home')) ?></a></p>
  </div>
</article>
