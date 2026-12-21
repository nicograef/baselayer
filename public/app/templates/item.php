<?php

declare(strict_types=1);

namespace Baselayer;

defined('BASELAYER') || exit;

/**
 * @var App $app
 * @var array{id: string, slug: string, title: string, summary: string, text: string, link: string, label: string, info: string, updated: int, footer: bool, image: array{id: string, w: int, h: int, widths: list<int>, alt: string, credit: string}|null} $item
 * @var 'entries'|'pages' $kind
 * @var array{slug: string, title: string}|null $previous
 * @var array{slug: string, title: string}|null $next
 */
?>
<article class="item<?= $kind === 'pages' ? ' item-page' : '' ?>">
  <header class="item-header">
<?php if ($item['info'] !== '') : ?>
    <p class="item-info"><?= e($item['info']) ?></p>
<?php endif; ?>
    <h1><?= e($item['title']) ?></h1>
<?php if ($item['summary'] !== '') : ?>
    <p class="item-summary"><?= nl2br(e($item['summary']), false) ?></p>
<?php endif; ?>
  </header>
<?php if ($item['image'] !== null) : ?>
  <?= $app->figure($item['image'], 'item-image', '(min-width: 70em) 64em, 100vw', true) ?>

<?php endif; ?>
<?php if ($item['text'] !== '') : ?>
  <div class="item-text">
<?= render_text($item['text']) ?>
  </div>
<?php endif; ?>
<?php if ($item['link'] !== '') : ?>
  <p class="item-link"><a href="<?= e($item['link']) ?>"><?= e($item['label'] !== '' ? $item['label'] : link_host($item['link'])) ?></a></p>
<?php endif; ?>
</article>
<?php if ($previous !== null || $next !== null) : ?>
<nav class="pager" aria-label="<?= e($app->t('entries')) ?>">
<?php if ($previous !== null) : ?>
  <a rel="prev" href="<?= e($app->url($previous['slug'])) ?>"><span><?= e($app->t('previous')) ?></span> <?= e($previous['title']) ?></a>
<?php endif; ?>
<?php if ($next !== null) : ?>
  <a rel="next" href="<?= e($app->url($next['slug'])) ?>"><span><?= e($app->t('next')) ?></span> <?= e($next['title']) ?></a>
<?php endif; ?>
</nav>
<?php endif; ?>
