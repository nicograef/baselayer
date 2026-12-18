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
?>
<h1><?= e($app->t('settings')) ?></h1>
<form method="post" action="<?= e($app->url('admin/settings')) ?>">
  <input type="hidden" name="csrf" value="<?= e($csrf) ?>">

  <label for="title"><?= e($app->t('s_title')) ?></label>
  <input id="title" name="title" maxlength="120" value="<?= e($site['title']) ?>">

  <label for="intro"><?= e($app->t('s_intro')) ?></label>
  <textarea id="intro" name="intro" rows="5" maxlength="5000" aria-describedby="intro-help"><?= e($site['intro']) ?></textarea>
  <p class="help" id="intro-help"><?= e($app->t('f_text_help')) ?></p>

  <fieldset>
    <legend><?= e($app->t('s_theme')) ?></legend>
<?php foreach ($app->themes() as $theme) : ?>
    <label class="check"><input type="radio" name="theme" value="<?= e($theme) ?>"<?= $theme === $current ? ' checked' : '' ?>> <?= e(ucfirst($theme)) ?></label>
<?php endforeach; ?>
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
