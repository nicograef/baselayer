<?php

declare(strict_types=1);

namespace Baselayer;

defined('BASELAYER') || exit;

/**
 * @var App $app
 * @var bool $fresh
 */
$site = $app->data['site'];
// The lead image is the start image; without one, the first entry image the page prints.
$lead = $site['image'] === null;
?>
<?php if ($site['intro'] !== '' || $site['image'] !== null) : ?>
<section class="intro">
<?php if ($site['image'] !== null) : ?>
  <?= $app->figure($site['image'], 'intro-image', '(min-width: 60em) 50vw, 100vw', true) ?>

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
<?php foreach ($app->data['entries'] as $entry) : ?>
  <li class="entry<?= $entry['image'] === null ? ' entry-plain' : '' ?>">
    <div class="entry-card">
<?php if ($entry['image'] !== null) : ?>
      <?= $app->figure($entry['image'], 'entry-image', '(min-width: 40em) 40rem, 100vw', $lead) ?>

<?php $lead = false; ?>
<?php endif; ?>
      <div class="entry-body">
<?php if ($entry['info'] !== '') : ?>
        <p class="entry-info"><?= e($entry['info']) ?></p>
<?php endif; ?>
        <h2><a href="<?= e(has_page($entry, 'entries') ? $app->url($entry['slug']) : $entry['link']) ?>"><?= e($entry['title']) ?></a></h2>
<?php if ($entry['summary'] !== '') : ?>
        <p class="entry-summary"><?= nl2br(e($entry['summary']), false) ?></p>
<?php endif; ?>
<?php if (!has_page($entry, 'entries')) : ?>
        <p class="entry-link"><?= e($entry['label'] !== '' ? $entry['label'] : link_host($entry['link'])) ?> <span aria-hidden="true">→</span></p>
<?php endif; ?>
      </div>
    </div>
  </li>
<?php endforeach; ?>
</ul>
<?php endif; ?>
