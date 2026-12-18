<?php

declare(strict_types=1);

namespace Baselayer;

defined('BASELAYER') || exit;

/**
 * @var App $app
 * @var string $csrf
 */
$kinds = ['entries' => ['new_entry', 'no_entries'], 'pages' => ['new_page', 'no_pages']];
foreach ($kinds as $kind => [$new, $none]) :
    $items = $app->data[$kind];
    ?>
<section>
  <div class="head">
    <h1><?= e($app->t($kind)) ?></h1>
    <a class="button" href="<?= e($app->url('admin/' . $kind . '/new')) ?>"><?= e($app->t($new)) ?></a>
  </div>
<?php if ($items === []) : ?>
  <p class="empty"><?= e($app->t($none)) ?></p>
<?php else : ?>
  <ul class="rows">
<?php foreach ($items as $index => $item) : ?>
    <li>
<?php if ($kind === 'entries') : ?>
      <span class="thumb"><?= $item['image'] !== null ? '<img src="' . e($app->url($app->imagePath($item['image'], $item['image']['widths'][0]))) . '" alt="" loading="lazy">' : '' ?></span>
<?php endif; ?>
      <a class="name" href="<?= e($app->url('admin/edit/' . $item['id'])) ?>"><?= e($item['title']) ?></a>
<?php if ($item['footer']) : ?>
      <span class="tag"><?= e($app->t('in_footer')) ?></span>
<?php endif; ?>
      <form method="post" action="<?= e($app->url('admin/move')) ?>">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="id" value="<?= e($item['id']) ?>">
        <button class="quiet" name="to" value="up" title="<?= e($app->t('up')) ?>" aria-label="<?= e($app->t('up')) ?>"<?= $index === 0 ? ' disabled' : '' ?>>↑</button>
        <button class="quiet" name="to" value="down" title="<?= e($app->t('down')) ?>" aria-label="<?= e($app->t('down')) ?>"<?= $index === count($items) - 1 ? ' disabled' : '' ?>>↓</button>
      </form>
    </li>
<?php endforeach; ?>
  </ul>
<?php endif; ?>
</section>
<?php endforeach; ?>
