<?php

declare(strict_types=1);

namespace Baselayer;

defined('BASELAYER') || exit;

/**
 * @var App $app
 * @var bool $fresh
 */
$site = $app->data['site'];
?>
<?php if ($site['intro'] !== '' || $site['image'] !== null) : ?>
<section class="intro">
<?php if ($site['image'] !== null) : ?>
  <figure class="intro-image">
    <?= $app->img($site['image'], $site['title'], '(min-width: 60em) 50vw, 100vw', false) ?>

  </figure>
<?php endif; ?>
  <div class="intro-text">
<?= render_text($site['intro']) ?>
  </div>
</section>
<?php endif; ?>
<?php if ($fresh) : ?>
<section class="intro">
  <p><?= e($app->t('fresh')) ?> <a href="<?= e($app->url('admin')) ?>"><?= e($app->t('fresh_link')) ?></a></p>
</section>
<?php endif; ?>
<?php if ($app->data['entries'] !== []) : ?>
<ul class="entries">
<?php foreach ($app->data['entries'] as $index => $entry) : ?>
  <li class="entry<?= $entry['image'] === null ? ' entry-plain' : '' ?>">
    <a class="entry-card" href="<?= e(has_page($entry, 'entries') ? $app->url($entry['slug']) : $entry['link']) ?>">
<?php if ($entry['image'] !== null) : ?>
      <?= $app->img($entry['image'], $entry['title'], '(min-width: 40em) 30rem, 100vw', $index > 1) ?>

<?php endif; ?>
      <div class="entry-body">
<?php if ($entry['info'] !== '') : ?>
        <p class="entry-info"><?= e($entry['info']) ?></p>
<?php endif; ?>
        <h2><?= e($entry['title']) ?></h2>
<?php if ($entry['summary'] !== '') : ?>
        <p><?= nl2br(e($entry['summary']), false) ?></p>
<?php endif; ?>
      </div>
    </a>
  </li>
<?php endforeach; ?>
</ul>
<?php endif; ?>
