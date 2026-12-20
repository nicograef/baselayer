<?php

declare(strict_types=1);

namespace Baselayer;

defined('BASELAYER') || exit;

/**
 * @var App $app
 * @var string|null $error
 * @var string $csrf
 */
?>
<h1><?= e($app->t('nav_account')) ?></h1>
<h2><?= e($app->t('s_password')) ?></h2>
<?php if ($error !== null) : ?>
<p class="notice error" role="alert"><?= e($error) ?></p>
<?php endif; ?>
<form class="short" method="post" action="<?= e($app->url('admin/password')) ?>">
  <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
  <div class="field">
    <label for="current"><?= e($app->t('s_current')) ?></label>
    <input id="current" name="current" type="password" required autocomplete="current-password">
  </div>
  <div class="field">
    <label for="password"><?= e($app->t('s_new')) ?></label>
    <input id="password" name="password" type="password" required minlength="<?= Auth::MIN_LENGTH ?>" autocomplete="new-password">
  </div>
  <div class="field">
    <label for="repeat"><?= e($app->t('repeat')) ?></label>
    <input id="repeat" name="repeat" type="password" required autocomplete="new-password">
  </div>
  <div><button><?= e($app->t('s_password')) ?></button></div>
</form>
<h2><?= e($app->t('logout')) ?></h2>
<form class="short" method="post" action="<?= e($app->url('admin/logout')) ?>">
  <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
  <div><button class="plain"><?= e($app->t('logout')) ?></button></div>
</form>
