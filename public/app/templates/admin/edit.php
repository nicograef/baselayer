<?php

declare(strict_types=1);

namespace Baselayer;

defined('BASELAYER') || exit;

/**
 * @var App $app
 * @var 'entries'|'pages' $kind
 * @var array{id: string, slug: string, title: string, summary: string, text: string, link: string, label: string, info: string, updated: int, footer: bool, image: array{id: string, w: int, h: int, widths: list<int>, alt: string, credit: string}|null} $item
 * @var bool $exists
 * @var string|null $error
 * @var ''|'title'|'link'|'image' $invalid
 * @var 'link'|'page' $click
 * @var string $alt
 * @var string $credit
 * @var bool $remove
 * @var string $csrf
 */
$entry = $kind === 'entries';
?>
<a class="back" href="<?= e($app->url('admin')) ?>"><?= Admin::icon('back') ?> <?= e($app->t('nav_content')) ?></a>
<h1><?= e($app->t($exists ? ($entry ? 'edit_entry' : 'edit_page') : ($entry ? 'new_entry' : 'new_page'))) ?></h1>
<?php if ($error !== null) : ?>
<p class="notice error" role="alert" id="error"><?= $invalid !== '' ? '<a href="#' . e($invalid) . '">' . e($error) . '</a>' : e($error) ?></p>
<?php endif; ?>
<form method="post" action="<?= e($app->url('admin/save')) ?>" enctype="multipart/form-data">
  <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
  <input type="hidden" name="kind" value="<?= e($kind) ?>">
  <input type="hidden" name="id" value="<?= $exists ? e($item['id']) : '' ?>">
  <div class="cols">
    <div class="main-col">

      <fieldset class="panel">
        <legend><?= e($app->t($item['image'] === null ? 'f_image' : 'f_image_replace')) ?></legend>
        <image-preview>
<?php if ($item['image'] !== null) : ?>
          <img class="preview" src="<?= e($app->url($app->imagePath($item['image'], $item['image']['widths'][0]))) ?>" alt="">
<?php endif; ?>
          <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" aria-label="<?= e($app->t($item['image'] === null ? 'f_image' : 'f_image_replace')) ?>"<?= $invalid === 'image' ? ' aria-invalid="true"' : '' ?> aria-describedby="image-help<?= $invalid === 'image' ? ' error' : '' ?>">
        </image-preview>
        <p class="help" id="image-help"><?= e($app->t('f_image_help', (string) Images::limitMb())) ?></p>
<?php if ($item['image'] !== null) : ?>
        <label class="check"><input type="checkbox" name="removeImage" value="1"<?= $remove ? ' checked' : '' ?>> <?= e($app->t('f_image_remove')) ?></label>
<?php endif; ?>
        <div class="field">
          <label for="alt"><?= e($app->t('f_alt')) ?></label>
          <input id="alt" name="alt" maxlength="300" value="<?= e($alt) ?>" aria-describedby="alt-help">
          <p class="help" id="alt-help"><?= e($app->t('f_alt_help')) ?></p>
        </div>
        <div class="field">
          <label for="credit"><?= e($app->t('f_credit')) ?></label>
          <input id="credit" name="credit" maxlength="120" value="<?= e($credit) ?>" aria-describedby="credit-help">
          <p class="help" id="credit-help"><?= e($app->t('f_credit_help')) ?></p>
        </div>
      </fieldset>

      <div class="field">
        <label for="title"><?= e($app->t('f_title')) ?></label>
        <input id="title" name="title" required maxlength="200" value="<?= e($item['title']) ?>"<?= $invalid === 'title' ? ' aria-invalid="true" aria-describedby="error"' : '' ?>>
      </div>

<?php if ($entry) : ?>
      <div class="field">
        <label for="info"><?= e($app->t('f_info')) ?></label>
        <input id="info" name="info" maxlength="120" value="<?= e($item['info']) ?>" aria-describedby="info-help">
        <p class="help" id="info-help"><?= e($app->t('f_info_help')) ?></p>
      </div>

      <div class="field">
        <label for="summary"><?= e($app->t('f_summary')) ?></label>
        <textarea id="summary" name="summary" rows="3" maxlength="500" aria-describedby="summary-help"><?= e($item['summary']) ?></textarea>
        <p class="help" id="summary-help"><?= e($app->t('f_summary_help')) ?></p>
      </div>

      <fieldset class="click">
        <legend><?= e($app->t('click')) ?></legend>
        <div class="choices">
          <label class="choice"><input type="radio" name="click" value="link"<?= $click === 'link' ? ' checked' : '' ?>>
            <strong><?= e($app->t('click_link')) ?></strong><small><?= e($app->t('click_link_hint')) ?></small></label>
          <label class="choice"><input type="radio" name="click" value="page"<?= $click === 'page' ? ' checked' : '' ?>>
            <strong><?= e($app->t('click_page')) ?></strong><small><?= e($app->t('click_page_hint')) ?></small></label>
        </div>
        <p class="help when-link"><?= e($app->t('click_link_help')) ?></p>
        <div class="field when-page">
          <label for="text"><?= e($app->t('f_text')) ?></label>
          <textarea id="text" name="text" rows="8" maxlength="20000" aria-describedby="text-help"><?= e($item['text']) ?></textarea>
          <p class="help" id="text-help"><?= e($app->t('f_text_help')) ?></p>
        </div>
        <div class="pair">
          <div class="field">
            <label for="link"><?= e($app->t('f_link')) ?></label>
            <input id="link" name="link" inputmode="url" maxlength="2000" value="<?= e($item['link']) ?>"<?= $invalid === 'link' ? ' aria-invalid="true"' : '' ?> aria-describedby="link-help<?= $invalid === 'link' ? ' error' : '' ?>">
            <div id="link-help">
              <p class="help when-link"><?= e($app->t('f_link_help')) ?></p>
              <p class="help when-page"><?= e($app->t('f_link_page_help')) ?></p>
            </div>
          </div>
          <div class="field">
            <label for="label"><?= e($app->t('f_label')) ?></label>
            <input id="label" name="label" maxlength="80" value="<?= e($item['label']) ?>" aria-describedby="label-help">
            <p class="help" id="label-help"><?= e($app->t('f_label_help')) ?></p>
          </div>
        </div>
      </fieldset>
<?php else : ?>
      <div class="field">
        <label for="text"><?= e($app->t('f_text')) ?></label>
        <textarea id="text" name="text" rows="16" maxlength="20000" aria-describedby="text-help"><?= e($item['text']) ?></textarea>
        <p class="help" id="text-help"><?= e($app->t('f_text_help')) ?></p>
      </div>
      <div class="pair">
        <div class="field">
          <label for="link"><?= e($app->t('f_link')) ?></label>
          <input id="link" name="link" inputmode="url" maxlength="2000" value="<?= e($item['link']) ?>"<?= $invalid === 'link' ? ' aria-invalid="true"' : '' ?> aria-describedby="link-help<?= $invalid === 'link' ? ' error' : '' ?>">
          <p class="help" id="link-help"><?= e($app->t('f_link_help')) ?></p>
        </div>
        <div class="field">
          <label for="label"><?= e($app->t('f_label')) ?></label>
          <input id="label" name="label" maxlength="80" value="<?= e($item['label']) ?>" aria-describedby="label-help">
          <p class="help" id="label-help"><?= e($app->t('f_label_help')) ?></p>
        </div>
      </div>
      <label class="check"><input type="checkbox" name="footer" value="1"<?= $item['footer'] ? ' checked' : '' ?>> <?= e($app->t('f_footer')) ?></label>
<?php endif; ?>

    </div>
    <aside class="side">
<?php if ($entry) : ?>
      <entry-preview>
        <h2><?= e($app->t('preview')) ?></h2>
        <div class="card">
          <div class="card-body">
            <p class="card-info" data-show="info"></p>
            <p class="card-title" data-show="title"></p>
            <p class="card-summary" data-show="summary"></p>
            <p class="card-link" data-link hidden></p>
          </div>
        </div>
      </entry-preview>
<?php endif; ?>
      <details class="panel slug"<?= !$exists && $item['slug'] !== '' ? ' open' : '' ?>>
        <summary><?= e($app->t('f_slug')) ?></summary>
        <label for="slug"><?= e((string) preg_replace('~^https?://~', '', $app->absolute())) ?></label>
        <input id="slug" name="slug" maxlength="80" pattern="[a-z0-9\-]*" value="<?= e($item['slug']) ?>" aria-describedby="slug-help">
        <p class="help" id="slug-help"><?= e($app->t('f_slug_help')) ?></p>
      </details>
<?php if ($exists && $item['updated'] > 0) : ?>
      <p class="help"><?= e($app->t('updated', date($app->t('date_format'), $item['updated']))) ?></p>
<?php endif; ?>
    </aside>
  </div>
  <div class="actions">
    <button><?= e($app->t('save')) ?></button>
    <a href="<?= e($app->url('admin')) ?>"><?= e($app->t('cancel')) ?></a>
<?php if ($exists) : ?>
    <details class="delete">
      <summary><?= e($app->t($entry ? 'delete_entry' : 'delete_page')) ?></summary>
      <button class="danger" form="delete"><?= e($app->t('delete_confirm')) ?></button>
    </details>
<?php endif; ?>
  </div>
</form>
<?php if ($exists) : ?>
<form id="delete" method="post" action="<?= e($app->url('admin/delete')) ?>">
  <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
  <input type="hidden" name="id" value="<?= e($item['id']) ?>">
</form>
<?php endif; ?>
