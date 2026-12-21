<?php

declare(strict_types=1);

namespace Baselayer;

defined('BASELAYER') || exit;

/**
 * @var App $app
 * @var string $csrf
 * @var string $alt
 * @var string $credit
 */
$site = $app->data['site'];
?>
<h1><?= e($app->t('nav_start')) ?></h1>
<form method="post" action="<?= e($app->url('admin/start')) ?>" enctype="multipart/form-data">
  <input type="hidden" name="csrf" value="<?= e($csrf) ?>">

  <div class="field">
    <label for="title"><?= e($app->t('s_title')) ?></label>
    <input id="title" name="title" maxlength="120" value="<?= e($site['title']) ?>">
  </div>

  <div class="field">
    <label for="tagline"><?= e($app->t('s_tagline')) ?></label>
    <input id="tagline" name="tagline" maxlength="200" value="<?= e($site['tagline']) ?>" aria-describedby="tagline-help">
    <p class="help" id="tagline-help"><?= e($app->t('s_tagline_help')) ?></p>
  </div>

  <div class="field">
    <label for="intro"><?= e($app->t('s_intro')) ?></label>
    <textarea id="intro" name="intro" rows="5" maxlength="5000" aria-describedby="intro-help"><?= e($site['intro']) ?></textarea>
    <p class="help" id="intro-help"><?= e($app->t('s_intro_help') . ' ' . $app->t('f_text_help')) ?></p>
  </div>

  <fieldset class="panel">
    <legend><?= e($app->t($site['image'] === null ? 's_image' : 's_image_replace')) ?></legend>
    <image-preview>
<?php if ($site['image'] !== null) : ?>
      <img class="preview" src="<?= e($app->url($app->imagePath($site['image'], $site['image']['widths'][0]))) ?>" alt="">
<?php endif; ?>
      <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" aria-label="<?= e($app->t($site['image'] === null ? 's_image' : 's_image_replace')) ?>" aria-describedby="image-help">
    </image-preview>
    <p class="help" id="image-help"><?= e($app->t('s_image_help') . ' ' . $app->t('f_image_help', (string) Images::limitMb())) ?></p>
<?php if ($site['image'] !== null) : ?>
    <label class="check"><input type="checkbox" name="removeImage" value="1"> <?= e($app->t('f_image_remove')) ?></label>
<?php endif; ?>
    <div class="field">
      <label for="alt"><?= e($app->t('f_alt')) ?></label>
      <input id="alt" name="alt" maxlength="300" value="<?= e($alt) ?>" aria-describedby="alt-help">
      <p class="help" id="alt-help"><?= e($app->t('s_alt_help')) ?></p>
    </div>
    <div class="field">
      <label for="credit"><?= e($app->t('f_credit')) ?></label>
      <input id="credit" name="credit" maxlength="120" value="<?= e($credit) ?>" aria-describedby="credit-help">
      <p class="help" id="credit-help"><?= e($app->t('f_credit_help')) ?></p>
    </div>
  </fieldset>

  <div class="field">
    <label for="footer"><?= e($app->t('s_footer')) ?></label>
    <textarea id="footer" name="footer" rows="3" maxlength="600" aria-describedby="footer-help"><?= e($site['footer']) ?></textarea>
    <p class="help" id="footer-help"><?= e($app->t('s_footer_help')) ?></p>
  </div>

  <div class="field">
    <label for="lang"><?= e($app->t('s_lang')) ?></label>
    <select id="lang" name="lang">
<?php foreach (['de' => 'Deutsch', 'en' => 'English'] as $code => $label) : ?>
      <option value="<?= $code ?>"<?= $site['lang'] === $code ? ' selected' : '' ?>><?= $label ?></option>
<?php endforeach; ?>
    </select>
  </div>

  <div class="actions">
    <button><?= e($app->t('save')) ?></button>
    <a href="<?= e($app->url('admin')) ?>"><?= e($app->t('cancel')) ?></a>
  </div>
</form>
