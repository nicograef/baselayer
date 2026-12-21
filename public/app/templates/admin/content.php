<?php

declare(strict_types=1);

namespace Baselayer;

defined('BASELAYER') || exit;

/**
 * @var App $app
 * @var string $csrf
 */
$data = $app->data;
foreach (['entries', 'pages'] as $kind) :
    $entries = $kind === 'entries';
    $items = $data[$kind];
    $many = count($items) > 1;
    ?>
<section id="<?= $kind ?>">
  <div class="head">
    <div>
      <<?= $entries ? 'h1' : 'h2' ?>><?= e($app->t($kind)) ?></<?= $entries ? 'h1' : 'h2' ?>>
      <p class="lead"><?= e($app->t($kind . '_help')) ?></p>
    </div>
<?php if ($entries) : ?>
    <a class="button" href="<?= e($app->url('admin/entries/new')) ?>"><?= Admin::icon('plus') ?> <?= e($app->t('new_entry')) ?></a>
<?php else : ?>
    <a class="button plain" href="<?= e($app->url('admin/pages/new')) ?>"><?= e($app->t('new_page')) ?></a>
<?php endif; ?>
  </div>
<?php if ($items === []) : ?>
  <p class="empty"><?= e($app->t($entries ? 'no_entries' : 'no_pages')) ?></p>
<?php else : ?>
  <sort-list>
    <ul class="rows">
<?php foreach ($items as $index => $item) : ?>
      <li>
<?php if ($many) : ?>
        <span class="grip" aria-hidden="true" title="<?= e($app->t('drag')) ?>"></span>
        <input type="hidden" name="ids[]" value="<?= e($item['id']) ?>" form="order-<?= $kind ?>">
<?php endif; ?>
<?php if ($entries) : ?>
        <span class="thumb"><?= $item['image'] !== null ? '<img src="' . e($app->url($app->imagePath($item['image'], $item['image']['widths'][0]))) . '" alt="" loading="lazy">' : '' ?></span>
<?php endif; ?>
        <a class="name" href="<?= e($app->url('admin/edit/' . $item['id'])) ?>"><strong><?= e($item['title']) ?></strong><?= $entries && $item['info'] !== '' ? '<small>' . e($item['info']) . '</small>' : '' ?></a>
<?php if ($entries && !has_page($item, $kind)) : ?>
        <span class="chip host"><?= Admin::icon('out') ?> <?= e(link_host($item['link'])) ?></span>
<?php endif; ?>
<?php if (!$entries && $item['footer']) : ?>
        <span class="chip"><?= e($app->t('chip_footer')) ?></span>
<?php endif; ?>
<?php if (!$entries) : ?>
        <span class="addr"><?= e($app->url($item['slug'])) ?></span>
<?php endif; ?>
<?php if ($many) : ?>
        <form class="move" method="post" action="<?= e($app->url('admin/move')) ?>">
          <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
          <input type="hidden" name="id" value="<?= e($item['id']) ?>">
          <button class="quiet" id="up-<?= e($item['id']) ?>" name="to" value="up" aria-label="<?= e($app->t('up')) ?>" title="<?= e($app->t('up')) ?>"<?= $index === 0 ? ' disabled' : '' ?>><?= Admin::icon('up') ?></button>
          <button class="quiet" id="down-<?= e($item['id']) ?>" name="to" value="down" aria-label="<?= e($app->t('down')) ?>" title="<?= e($app->t('down')) ?>"<?= $index === count($items) - 1 ? ' disabled' : '' ?>><?= Admin::icon('down') ?></button>
        </form>
<?php endif; ?>
      </li>
<?php endforeach; ?>
    </ul>
<?php if ($many) : ?>
    <form id="order-<?= $kind ?>" method="post" action="<?= e($app->url('admin/order')) ?>" hidden>
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <input type="hidden" name="kind" value="<?= $kind ?>">
    </form>
<?php endif; ?>
  </sort-list>
<?php endif; ?>
</section>
<?php endforeach; ?>
