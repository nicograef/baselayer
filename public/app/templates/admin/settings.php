<?php

declare(strict_types=1);

namespace Baselayer;

defined('BASELAYER') || exit;

/**
 * @var App $app
 * @var string|null $error
 * @var string $csrf
 */
$site = $app->data['site'];
$current = $app->theme();
$colors = $site['bg'] !== '' ? $site : $app->themeColors();
?>
<h1><?= e($app->t('settings')) ?></h1>
<form method="post" action="<?= e($app->url('admin/settings')) ?>" enctype="multipart/form-data">
  <input type="hidden" name="csrf" value="<?= e($csrf) ?>">

  <label for="title"><?= e($app->t('s_title')) ?></label>
  <input id="title" name="title" maxlength="120" value="<?= e($site['title']) ?>">

  <label for="tagline"><?= e($app->t('s_tagline')) ?></label>
  <input id="tagline" name="tagline" maxlength="200" value="<?= e($site['tagline']) ?>" aria-describedby="tagline-help">
  <p class="help" id="tagline-help"><?= e($app->t('s_tagline_help')) ?></p>

  <label for="intro"><?= e($app->t('s_intro')) ?></label>
  <textarea id="intro" name="intro" rows="5" maxlength="5000" aria-describedby="intro-help"><?= e($site['intro']) ?></textarea>
  <p class="help" id="intro-help"><?= e($app->t('f_text_help')) ?></p>

  <label for="image"><?= e($app->t($site['image'] === null ? 's_image' : 's_image_replace')) ?></label>
<?php if ($site['image'] !== null) : ?>
  <img class="preview" src="<?= e($app->url($app->imagePath($site['image'], $site['image']['widths'][0]))) ?>" alt="">
<?php endif; ?>
  <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="image-help">
  <p class="help" id="image-help"><?= e($app->t('s_image_help')) ?></p>
<?php if ($site['image'] !== null) : ?>
  <label class="check"><input type="checkbox" name="removeImage" value="1"> <?= e($app->t('f_image_remove')) ?></label>
<?php endif; ?>
  <label for="alt"><?= e($app->t('f_alt')) ?></label>
  <input id="alt" name="alt" maxlength="300" value="<?= e($site['image']['alt'] ?? '') ?>" aria-describedby="alt-help">
  <p class="help" id="alt-help"><?= e($app->t('s_alt_help')) ?></p>

  <label for="footer"><?= e($app->t('s_footer')) ?></label>
  <input id="footer" name="footer" maxlength="300" value="<?= e($site['footer']) ?>" aria-describedby="footer-help">
  <p class="help" id="footer-help"><?= e($app->t('s_footer_help')) ?></p>

  <fieldset>
    <legend><?= e($app->t('s_theme')) ?></legend>
<?php foreach ($app->themes() as $theme) : ?>
    <label class="check"><input type="radio" name="theme" value="<?= e($theme) ?>"<?= $theme === $current ? ' checked' : '' ?>> <?= e(ucfirst($theme)) ?></label>
<?php endforeach; ?>
  </fieldset>

  <label for="font"><?= e($app->t('s_font')) ?></label>
  <select id="font" name="font">
    <option value=""><?= e($app->t('font_theme')) ?></option>
<?php foreach (array_keys(FONTS) as $font) : ?>
    <option value="<?= e($font) ?>"<?= $site['font'] === $font ? ' selected' : '' ?>><?= e($app->t('font_' . $font)) ?></option>
<?php endforeach; ?>
  </select>

  <fieldset>
    <legend><?= e($app->t('s_colors')) ?></legend>
    <label class="check"><input type="checkbox" name="colors" value="1"<?= $site['bg'] !== '' ? ' checked' : '' ?> aria-describedby="colors-help"> <?= e($app->t('s_colors_own')) ?></label>
    <p class="help" id="colors-help"><?= e($app->t('s_colors_help')) ?></p>
    <div class="colors">
<?php foreach (['bg', 'fg', 'accent'] as $name) : ?>
      <label><input type="color" name="<?= $name ?>" value="<?= e($colors[$name]) ?>"> <?= e($app->t('s_color_' . $name)) ?></label>
<?php endforeach; ?>
    </div>
  </fieldset>

  <label for="lang"><?= e($app->t('s_lang')) ?></label>
  <select id="lang" name="lang">
<?php foreach (['de' => 'Deutsch', 'en' => 'English'] as $code => $name) : ?>
    <option value="<?= $code ?>"<?= $site['lang'] === $code ? ' selected' : '' ?>><?= $name ?></option>
<?php endforeach; ?>
  </select>

  <div class="actions">
    <button><?= e($app->t('save')) ?></button>
  </div>
</form>

<h2><?= e($app->t('s_password')) ?></h2>
<?php if ($error !== null) : ?>
<p class="notice error" role="alert"><?= e($error) ?></p>
<?php endif; ?>
<form method="post" action="<?= e($app->url('admin/password')) ?>">
  <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
  <label for="current"><?= e($app->t('s_current')) ?></label>
  <input id="current" name="current" type="password" required autocomplete="current-password">
  <label for="password"><?= e($app->t('s_new')) ?></label>
  <input id="password" name="password" type="password" required minlength="<?= Auth::MIN_LENGTH ?>" autocomplete="new-password">
  <label for="repeat"><?= e($app->t('repeat')) ?></label>
  <input id="repeat" name="repeat" type="password" required autocomplete="new-password">
  <div class="actions">
    <button><?= e($app->t('s_password')) ?></button>
  </div>
</form>
