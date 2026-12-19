<?php

declare(strict_types=1);

namespace Baselayer;

defined('BASELAYER') || exit;

/**
 * @var App $app
 * @var 'entries'|'pages' $kind
 * @var array{id: string, slug: string, title: string, summary: string, text: string, link: string, label: string, info: string, updated: int, footer: bool, image: array{id: string, w: int, h: int, widths: list<int>, alt: string}|null} $item
 * @var bool $exists
 * @var string|null $error
 * @var string $csrf
 */
$entry = $kind === 'entries';
?>
<h1><?= e($app->t($exists ? ($entry ? 'edit_entry' : 'edit_page') : ($entry ? 'new_entry' : 'new_page'))) ?></h1>
<?php if ($error !== null) : ?>
<p class="notice error" role="alert"><?= e($error) ?></p>
<?php endif; ?>
<form method="post" action="<?= e($app->url('admin/save')) ?>" enctype="multipart/form-data">
  <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
  <input type="hidden" name="kind" value="<?= e($kind) ?>">
  <input type="hidden" name="id" value="<?= $exists ? e($item['id']) : '' ?>">

  <label for="title"><?= e($app->t('f_title')) ?></label>
  <input id="title" name="title" required maxlength="200" value="<?= e($item['title']) ?>">

<?php if ($entry) : ?>
  <label for="info"><?= e($app->t('f_info')) ?></label>
  <input id="info" name="info" maxlength="120" value="<?= e($item['info']) ?>" aria-describedby="info-help">
  <p class="help" id="info-help"><?= e($app->t('f_info_help')) ?></p>

  <label for="summary"><?= e($app->t('f_summary')) ?></label>
  <textarea id="summary" name="summary" rows="2" maxlength="500" aria-describedby="summary-help"><?= e($item['summary']) ?></textarea>
  <p class="help" id="summary-help"><?= e($app->t('f_summary_help')) ?></p>
<?php endif; ?>

  <label for="image"><?= e($app->t($item['image'] === null ? 'f_image' : 'f_image_replace')) ?></label>
<?php if ($item['image'] !== null) : ?>
  <img class="preview" src="<?= e($app->url($app->imagePath($item['image'], $item['image']['widths'][0]))) ?>" alt="">
<?php endif; ?>
  <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="image-help">
  <p class="help" id="image-help"><?= e($app->t('f_image_help')) ?></p>
<?php if ($item['image'] !== null) : ?>
  <label class="check"><input type="checkbox" name="removeImage" value="1"> <?= e($app->t('f_image_remove')) ?></label>
<?php endif; ?>

  <label for="text"><?= e($app->t('f_text')) ?></label>
  <textarea id="text" name="text" rows="<?= $entry ? 8 : 16 ?>" maxlength="20000" aria-describedby="text-help"><?= e($item['text']) ?></textarea>
  <p class="help" id="text-help"><?= e($app->t('f_text_help')) ?></p>

  <label for="link"><?= e($app->t('f_link')) ?></label>
  <input id="link" name="link" inputmode="url" maxlength="2000" value="<?= e($item['link']) ?>" aria-describedby="link-help">
  <p class="help" id="link-help"><?= e($app->t('f_link_help') . ($entry ? ' ' . $app->t('f_link_only_help') : '')) ?></p>

  <label for="label"><?= e($app->t('f_label')) ?></label>
  <input id="label" name="label" maxlength="80" value="<?= e($item['label']) ?>" aria-describedby="label-help">
  <p class="help" id="label-help"><?= e($app->t('f_label_help')) ?></p>

  <details<?= ($item['image']['alt'] ?? '') !== '' || $item['footer'] ? ' open' : '' ?>>
    <summary><?= e($app->t('more')) ?></summary>
    <label for="alt"><?= e($app->t('f_alt')) ?></label>
    <input id="alt" name="alt" maxlength="300" value="<?= e($item['image']['alt'] ?? '') ?>" aria-describedby="alt-help">
    <p class="help" id="alt-help"><?= e($app->t('f_alt_help')) ?></p>

    <label for="slug"><?= e($app->t('f_slug')) ?></label>
    <input id="slug" name="slug" maxlength="80" pattern="[a-z0-9\-]*" value="<?= $exists ? e($item['slug']) : '' ?>" aria-describedby="slug-help">
    <p class="help" id="slug-help"><?= e($app->t('f_slug_help')) ?></p>
<?php if (!$entry) : ?>

    <label class="check"><input type="checkbox" name="footer" value="1"<?= $item['footer'] ? ' checked' : '' ?>> <?= e($app->t('f_footer')) ?></label>
<?php endif; ?>
  </details>

  <div class="actions">
    <button><?= e($app->t('save')) ?></button>
    <a href="<?= e($app->url('admin')) ?>"><?= e($app->t('cancel')) ?></a>
  </div>
</form>
<?php if ($exists) : ?>
<details class="danger">
  <summary><?= e($app->t('delete')) ?></summary>
  <form method="post" action="<?= e($app->url('admin/delete')) ?>">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <input type="hidden" name="id" value="<?= e($item['id']) ?>">
    <button class="delete"><?= e($app->t('delete_confirm')) ?></button>
  </form>
</details>
<?php endif; ?>
